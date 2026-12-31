<?php

namespace App\Services;

use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\WaMessage;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Layanan notifikasi WhatsApp berbasis tautan wa.me (tanpa pengiriman otomatis).
 * Template, nomor koperasi, dan status aktif per kejadian diatur di Pengaturan > WhatsApp.
 */
class NotifikasiService
{
    public const JENIS = [
        'simpanan_masuk' => 'Simpanan Masuk',
        'penarikan' => 'Penarikan Simpanan',
        'angsuran_jatuh_tempo' => 'Pengingat Angsuran Jatuh Tempo',
        'angsuran_diterima' => 'Angsuran Diterima',
        'pinjaman_disetujui' => 'Pinjaman Disetujui',
        'penutupan_simpanan' => 'Penutupan Simpanan',
    ];

    public static function daftarJenis(): array
    {
        return self::JENIS;
    }

    public static function daftarPlaceholder(): array
    {
        return [
            '{nama}' => 'Nama anggota',
            '{nomor}' => 'Nomor anggota',
            '{jumlah}' => 'Nominal/jumlah',
            '{tanggal}' => 'Tanggal transaksi/kejadian',
            '{sisa}' => 'Sisa simpanan/pinjaman/kewajiban',
            '{nama_koperasi}' => 'Nama koperasi',
        ];
    }

    public static function normalisasiNomor(?string $nomor): string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor) ?? '';
        if ($angka === '') {
            return '';
        }

        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        return $angka;
    }

    public function nomorKoperasi(): string
    {
        return (string) Pengaturan::get('wa_nomor_koperasi', '');
    }

    public function aktifUntuk(string $jenis): bool
    {
        return (string) Pengaturan::get('wa_aktif_'.$jenis, '1') === '1';
    }

    public function templateUntuk(string $jenis): string
    {
        $default = (string) config('koperasi.default.wa_template_'.$jenis, '');

        return (string) Pengaturan::get('wa_template_'.$jenis, $default);
    }

    /**
     * Ganti placeholder dengan nilai aman memakai strtr (tanpa backreference regex).
     *
     * @param  array<string, mixed>  $data
     */
    public function renderTemplate(string $template, array $data): string
    {
        $bawaan = [
            '{nama}' => '-',
            '{nomor}' => '-',
            '{jumlah}' => '-',
            '{tanggal}' => tanggal_indo(now()),
            '{sisa}' => '-',
            '{nama_koperasi}' => (string) Pengaturan::get('nama_koperasi', 'Koperasi Desa'),
        ];

        $nilai = [];
        foreach (array_merge($bawaan, $data) as $kunci => $isi) {
            $kunciPlaceholder = str_starts_with((string) $kunci, '{') ? (string) $kunci : '{'.$kunci.'}';
            $teks = trim(strip_tags((string) ($isi ?? '')));
            $nilai[$kunciPlaceholder] = $teks === '' ? '-' : $teks;
        }

        return strtr($template, $nilai);
    }

    public function tautanWhatsApp(?string $nomor, string $pesan): string
    {
        $tujuan = self::normalisasiNomor($nomor);

        return 'https://wa.me/'.$tujuan.'?text='.rawurlencode($pesan);
    }

    /**
     * Buat pesan antrean dari sebuah kejadian. Mengembalikan null bila kejadian nonaktif,
     * anggota tidak punya nomor HP, atau pesan untuk referensi yang sama sudah pernah dibuat.
     *
     * @param  array<string, mixed>  $data  nilai placeholder (sudah diformat, mis. rupiah/tanggal)
     */
    public function buatPesan(string $jenis, ?Member $member, array $data = [], ?string $referensi = null, ?int $loanId = null, ?int $installmentId = null): ?WaMessage
    {
        if (! array_key_exists($jenis, self::JENIS)) {
            throw ValidationException::withMessages(['jenis' => 'Jenis notifikasi tidak dikenal.']);
        }

        if (! $this->aktifUntuk($jenis)) {
            return null;
        }

        if (! $member) {
            return null;
        }

        $nomor = self::normalisasiNomor($member->no_hp);
        if ($nomor === '') {
            return null;
        }

        if ($referensi !== null) {
            $sudahAda = WaMessage::query()
                ->where('jenis', $jenis)
                ->where('referensi', $referensi)
                ->exists();
            if ($sudahAda) {
                return null;
            }
        }

        $nilai = array_merge([
            'nama' => $member->nama,
            'nomor' => $member->nomor_anggota,
            'nama_koperasi' => (string) Pengaturan::get('nama_koperasi', 'Koperasi Desa'),
        ], $data);

        $pesan = $this->renderTemplate($this->templateUntuk($jenis), $nilai);

        return WaMessage::create([
            'jenis' => $jenis,
            'tanggal' => now()->toDateString(),
            'member_id' => $member->id,
            'loan_id' => $loanId,
            'loan_installment_id' => $installmentId,
            'nomor_tujuan' => $nomor,
            'nama_penerima' => $member->nama,
            'pesan' => $pesan,
            'referensi' => $referensi,
            'status' => 'antre',
        ]);
    }

    /**
     * Buat pengingat untuk angsuran belum lunas yang jatuh tempo H-3 sampai lewat jatuh tempo.
     *
     * @return array{dibuat: int, dilewati: int, nonaktif: bool, pesan: string}
     */
    public function buatPengingatMassal(?CarbonInterface $tanggal = null): array
    {
        $acuan = $tanggal ? Carbon::parse($tanggal)->startOfDay() : Carbon::today();
        $batas = $acuan->copy()->addDays(3);

        if (! $this->aktifUntuk('angsuran_jatuh_tempo')) {
            return ['dibuat' => 0, 'dilewati' => 0, 'nonaktif' => true, 'pesan' => 'Notifikasi pengingat angsuran sedang nonaktif di Pengaturan > WhatsApp.'];
        }

        $daftar = LoanInstallment::query()
            ->with(['loan.member'])
            ->whereHas('loan', fn ($q) => $q->where('status', 'berjalan'))
            ->whereDate('tanggal_jatuh_tempo', '<=', $batas->toDateString())
            ->orderBy('tanggal_jatuh_tempo')
            ->orderBy('id')
            ->get();

        $dibuat = 0;
        $dilewati = 0;

        foreach ($daftar as $ins) {
            if ($ins->lunasPokokBunga() || $ins->sisaPokokBunga() <= 0.01) {
                continue;
            }

            $loan = $ins->loan;
            $member = $loan?->member;
            if (! $loan || ! $member) {
                $dilewati++;

                continue;
            }

            $layanan = app(LoanService::class);
            $sisa = round($ins->sisaPokokBunga() + $layanan->dendaOutstanding($ins, $acuan), 2);

            $pesan = $this->buatPesan('angsuran_jatuh_tempo', $member, [
                'jumlah' => rupiah($ins->sisaPokokBunga()),
                'tanggal' => tanggal_indo($ins->tanggal_jatuh_tempo),
                'sisa' => rupiah($sisa),
            ], 'ANS-'.$ins->id, $loan->id, $ins->id);

            if ($pesan) {
                $dibuat++;
            } else {
                $dilewati++;
            }
        }

        return [
            'dibuat' => $dibuat,
            'dilewati' => $dilewati,
            'nonaktif' => false,
            'pesan' => $dibuat > 0
                ? $dibuat.' pengingat WhatsApp berhasil dibuat'.($dilewati > 0 ? ', '.$dilewati.' dilewati (sudah ada atau tanpa nomor HP).' : '.')
                : 'Tidak ada pengingat baru yang dibuat'.($dilewati > 0 ? ' ('.$dilewati.' dilewati karena sudah ada atau tanpa nomor HP).' : '.'),
        ];
    }

    public function tandaiTerkirim(WaMessage $pesan, int $userId): WaMessage
    {
        if ($pesan->status === 'terkirim') {
            throw ValidationException::withMessages(['umum' => 'Pesan ini sudah ditandai terkirim.']);
        }

        $pesan->update([
            'status' => 'terkirim',
            'dikirim_at' => now(),
            'ditandai_oleh' => $userId,
        ]);

        return $pesan->fresh();
    }

    public function jumlahAntre(): int
    {
        return WaMessage::query()->where('status', 'antre')->count();
    }
}
