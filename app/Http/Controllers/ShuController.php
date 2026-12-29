<?php

namespace App\Http\Controllers;

use App\Models\ShuDistribution;
use App\Services\AccountingService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShuController extends Controller
{
    public function __construct(protected AccountingService $akuntansi) {}

    public function index(Request $request): View
    {
        return view('accounting.shu', $this->siapkan($request));
    }

    public function print(Request $request): View
    {
        return view('accounting.print.shu', $this->siapkan($request));
    }

    public function draft(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ], [
            'tahun.required' => 'Tahun buku wajib diisi.',
            'tahun.between' => 'Tahun buku harus antara 2000 dan 2100.',
        ], ['tahun' => 'tahun buku']);

        $tahun = (int) $data['tahun'];
        $hasil = $this->akuntansi->hitungShu($tahun, true, $request->user()->id);

        ActivityLogger::catat(
            'hitung_shu',
            'Menghitung dan menyimpan draf SHU tahun '.$tahun.' sebesar '.rupiah($hasil['total_shu']).' ('.count($hasil['anggota']).' anggota)',
            $hasil['distribusi'],
        );

        return redirect()->route('accounting.shu.index', ['tahun' => $tahun])->with('status', 'Draf perhitungan SHU tahun '.$tahun.' berhasil disimpan.');
    }

    public function finalize(Request $request, ShuDistribution $distribution): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ], ['catatan' => 'catatan']);

        $dist = $this->akuntansi->finalisasiShu($distribution, $request->user()->id, $data['catatan'] ?? null);

        ActivityLogger::catat(
            'finalisasi_shu',
            'Memfinalisasi pembagian SHU tahun '.$dist->tahun.' sebesar '.rupiah($dist->total_shu),
            $dist,
        );

        return redirect()->route('accounting.shu.index', ['tahun' => $dist->tahun])->with('status', 'SHU tahun '.$dist->tahun.' berhasil difinalisasi.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function siapkan(Request $request): array
    {
        $tahun = (int) $request->query('tahun', (int) Pengaturan::get('tahun_buku', now()->year));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now()->year;
        }

        $dist = ShuDistribution::query()
            ->with(['allocations', 'penghitung', 'pemfinalisasi'])
            ->where('tahun', $tahun)
            ->first();

        $final = $dist && $dist->isFinal();

        if ($final) {
            $anggota = $dist->allocations->map(fn ($a) => [
                'member_id' => $a->member_id,
                'nama' => $a->nama,
                'nomor_anggota' => $a->nomor_anggota,
                'simpanan_pokok' => (float) $a->simpanan_pokok,
                'simpanan_wajib' => (float) $a->simpanan_wajib,
                'simpanan_sukarela' => (float) $a->simpanan_sukarela,
                'total_simpanan' => (float) $a->total_simpanan,
                'partisipasi' => (float) $a->partisipasi,
                'jasa_modal' => (float) $a->jasa_modal,
                'jasa_anggota' => (float) $a->jasa_anggota,
                'total' => (float) $a->total,
            ])->all();

            $data = [
                'tahun' => $tahun,
                'dari' => $tahun.'-01-01',
                'sampai' => $tahun.'-12-31',
                'total_pendapatan' => (float) $dist->total_pendapatan,
                'total_beban' => (float) $dist->total_beban,
                'total_shu' => (float) $dist->total_shu,
                'persen' => $dist->persen ?? [],
                'pool' => $dist->hasil ?? [],
                'anggota' => $anggota,
                'total_simpanan' => round(array_sum(array_column($anggota, 'total_simpanan')), 2),
                'total_partisipasi' => round(array_sum(array_column($anggota, 'partisipasi')), 2),
                'total_dibagikan' => round(array_sum(array_column($anggota, 'total')), 2),
                'distribusi' => $dist,
                'final' => true,
            ];
        } else {
            $data = $this->akuntansi->hitungShu($tahun, false);
            $data['distribusi'] = $dist;
            $data['final'] = false;
        }

        $q = trim((string) $request->query('q', ''));
        $hanyaDapat = $request->boolean('hanya');

        if ($q !== '' || $hanyaDapat) {
            $data['anggota'] = array_values(array_filter($data['anggota'], function ($row) use ($q, $hanyaDapat) {
                if ($hanyaDapat && $row['total'] <= 0.005) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                $cari = mb_strtolower($q);

                return str_contains(mb_strtolower($row['nama']), $cari) || str_contains(mb_strtolower((string) $row['nomor_anggota']), $cari);
            }));
        }

        $data['tahunOptions'] = range(max(2000, $tahun - 3), $tahun + 1);
        $data['q'] = $q;
        $data['hanya'] = $hanyaDapat;
        $data['daftarPersenLabel'] = [
            'jasa_anggota' => 'Jasa Anggota (partisipasi transaksi)',
            'jasa_modal' => 'Jasa Modal (simpanan anggota)',
            'cadangan' => 'Cadangan',
            'pengurus' => 'Pengurus',
            'pegawai' => 'Pegawai',
            'pembangunan' => 'Pembangunan Daerah Kerja',
            'sosial' => 'Sosial & Pendidikan',
        ];

        return $data;
    }
}
