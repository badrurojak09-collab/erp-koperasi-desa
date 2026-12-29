<?php

namespace App\Services;

use App\Support\MemberRules;
use App\Support\SpreadsheetReader;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Throwable;

/**
 * Impor data anggota dari XLSX/CSV.
 * Kolom yang dikenali: NIK, Nama, Tempat Lahir, Tanggal Lahir, Jenis Kelamin,
 * Alamat, RT, RW, Desa, Kecamatan, Pekerjaan, No HP, Tanggal Masuk, Status.
 */
class MemberImportService
{
    public const KOLOM_TEMPLATE = [
        'NIK', 'Nama', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Alamat',
        'RT', 'RW', 'Desa', 'Kecamatan', 'Pekerjaan', 'No HP', 'Tanggal Masuk', 'Status',
    ];

    public function __construct(protected MemberNumberGenerator $generator) {}

    /**
     * @return array{berhasil: int, dilewati: int, galat: array<int, string>}
     */
    public function impor(string $path, string $namaAsli, ?int $userId = null): array
    {
        $baris = SpreadsheetReader::baca($path, $namaAsli);

        if ($baris === []) {
            return ['berhasil' => 0, 'dilewati' => 0, 'galat' => ['Berkas kosong atau tidak berisi data.']];
        }

        $header = $this->petakanHeader(array_shift($baris));

        $wajib = ['nik', 'nama'];
        $kurang = array_diff($wajib, array_values($header));
        if ($kurang !== []) {
            return [
                'berhasil' => 0,
                'dilewati' => count($baris),
                'galat' => ['Kolom wajib tidak ditemukan: '.implode(', ', array_map('strtoupper', $kurang)).'. Gunakan template impor.'],
            ];
        }

        $berhasil = 0;
        $dilewati = 0;
        $galat = [];

        foreach ($baris as $i => $row) {
            $nomorBaris = $i + 2; // baris 1 = header
            $data = [];
            foreach ($header as $idx => $field) {
                $data[$field] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            if (implode('', $data) === '') {
                continue;
            }

            $data = $this->normalisasi($data);

            // Kolom opsional yang kosong dijadikan null agar lolos validasi nullable.
            foreach (['tempat_lahir', 'tanggal_lahir', 'alamat', 'rt', 'rw', 'desa', 'kecamatan', 'pekerjaan', 'no_hp', 'catatan'] as $opsional) {
                if (($data[$opsional] ?? '') === '') {
                    $data[$opsional] = null;
                }
            }

            $validator = Validator::make($data, MemberRules::rules(), MemberRules::pesan(), MemberRules::atribut());

            if ($validator->fails()) {
                $dilewati++;
                $galat[] = 'Baris '.$nomorBaris.': '.$this->ringkasGalat($validator->errors());

                continue;
            }

            try {
                $this->generator->buat(array_merge($data, [
                    'status' => $data['status'] ?? 'aktif',
                    'created_by' => $userId,
                ]));
                $berhasil++;
            } catch (Throwable $e) {
                $dilewati++;
                $galat[] = 'Baris '.$nomorBaris.': gagal disimpan ('.$e->getMessage().').';
            }
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati, 'galat' => $galat];
    }

    /**
     * @param  array<int, string>  $kolom
     * @return array<int, string> indeks kolom => nama field
     */
    protected function petakanHeader(array $kolom): array
    {
        $alias = [
            'nik' => 'nik',
            'nama' => 'nama',
            'nama lengkap' => 'nama',
            'tempat lahir' => 'tempat_lahir',
            'tanggal lahir' => 'tanggal_lahir',
            'tgl lahir' => 'tanggal_lahir',
            'jenis kelamin' => 'jenis_kelamin',
            'jk' => 'jenis_kelamin',
            'alamat' => 'alamat',
            'rt' => 'rt',
            'rw' => 'rw',
            'desa' => 'desa',
            'kelurahan' => 'desa',
            'kecamatan' => 'kecamatan',
            'pekerjaan' => 'pekerjaan',
            'no hp' => 'no_hp',
            'nomor hp' => 'no_hp',
            'hp' => 'no_hp',
            'tanggal masuk' => 'tanggal_masuk',
            'tgl masuk' => 'tanggal_masuk',
            'status' => 'status',
            'catatan' => 'catatan',
            'keterangan' => 'catatan',
        ];

        $peta = [];
        foreach ($kolom as $idx => $nama) {
            $kunci = strtolower(trim((string) $nama));
            $kunci = str_replace(['_', '.', '-'], ' ', $kunci);
            $kunci = preg_replace('/\s+/', ' ', $kunci) ?? $kunci;

            if (isset($alias[$kunci])) {
                $peta[$idx] = $alias[$kunci];
            }
        }

        return $peta;
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, string|null>
     */
    protected function normalisasi(array $data): array
    {
        $data['nama'] = preg_replace('/\s+/', ' ', $data['nama'] ?? '') ?? '';
        $data['nik'] = preg_replace('/\s+/', '', $data['nik'] ?? '') ?? '';

        if (! empty($data['tanggal_lahir'])) {
            $data['tanggal_lahir'] = $this->tanggal($data['tanggal_lahir']);
        }
        if (! empty($data['tanggal_masuk'])) {
            $data['tanggal_masuk'] = $this->tanggal($data['tanggal_masuk']);
        } else {
            $data['tanggal_masuk'] = now()->toDateString();
        }

        $jk = strtolower(trim($data['jenis_kelamin'] ?? ''));
        $data['jenis_kelamin'] = match (true) {
            in_array($jk, ['l', 'laki-laki', 'laki laki', 'pria'], true) => 'L',
            in_array($jk, ['p', 'perempuan', 'wanita'], true) => 'P',
            default => strtoupper($jk),
        };

        $status = strtolower(trim($data['status'] ?? ''));
        $data['status'] = $status === '' ? 'aktif' : $status;

        return $data;
    }

    protected function tanggal(string $nilai): string
    {
        $nilai = trim($nilai);
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $nilai, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $nilai;
    }

    protected function ringkasGalat(MessageBag $errors): string
    {
        $pesan = [];
        foreach ($errors->all() as $p) {
            $pesan[] = $p;
        }

        return implode(' ', array_slice($pesan, 0, 3));
    }
}
