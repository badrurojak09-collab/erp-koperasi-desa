<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\RatPreparation;
use App\Models\ShuDistribution;
use App\Services\AccountingService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RatController extends Controller
{
    public function __construct(protected AccountingService $akuntansi) {}

    public function index(Request $request): View
    {
        $tahun = (int) $request->query('tahun', (int) Pengaturan::get('tahun_buku', now()->year));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now()->year;
        }
        $tahunIni = (int) now()->year;

        return view('reports.rat.index', [
            'tahun' => $tahun,
            'tahunOptions' => range(min(2022, $tahun), max($tahunIni + 1, $tahun)),
            'ringkasan' => $this->ringkasan($tahun),
            'rat' => RatPreparation::query()->with('creator')->orderByDesc('tahun')->get(),
            'ratTahunIni' => RatPreparation::query()->where('tahun', $tahun)->first() ?? new RatPreparation(['tahun' => $tahun, 'status' => 'draf']),
            'statusOptions' => ['draf' => 'Draf', 'siap' => 'Siap', 'terlaksana' => 'Terlaksana'],
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'judul' => ['nullable', 'string', 'max:180'],
            'tanggal_rat' => ['nullable', 'date'],
            'tempat' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'in:draf,siap,terlaksana'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'tahun.required' => 'Tahun buku RAT wajib diisi.',
            'status.in' => 'Status RAT tidak dikenal.',
        ], [
            'tahun' => 'tahun buku', 'judul' => 'judul RAT', 'tanggal_rat' => 'tanggal RAT', 'tempat' => 'tempat', 'status' => 'status', 'catatan' => 'catatan',
        ]);

        $rat = RatPreparation::updateOrCreate(
            ['tahun' => (int) $data['tahun']],
            [
                'judul' => $data['judul'] ?: 'Rapat Anggota Tahunan Tahun Buku '.$data['tahun'],
                'tanggal_rat' => $data['tanggal_rat'] ?? null,
                'tempat' => $data['tempat'] ?? null,
                'status' => $data['status'],
                'catatan' => $data['catatan'] ?? null,
                'created_by' => $request->user()->id,
            ]
        );

        ActivityLogger::catat('siapkan_rat', 'Menyiapkan RAT tahun buku '.$rat->tahun.' (status '.$rat->status.')', $rat);

        return redirect()->route('reports.rat.index', ['tahun' => $rat->tahun])->with('status', 'Persiapan RAT tahun buku '.$rat->tahun.' berhasil disimpan.');
    }

    public function cetak(Request $request): View
    {
        $tahun = (int) $request->query('tahun', (int) Pengaturan::get('tahun_buku', now()->year));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now()->year;
        }

        return view('reports.rat.print', [
            'tahun' => $tahun,
            'ringkasan' => $this->ringkasan($tahun),
            'rat' => RatPreparation::query()->where('tahun', $tahun)->first(),
            'shu' => ShuDistribution::query()->with('allocations')->where('tahun', $tahun)->first(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function ringkasan(int $tahun): array
    {
        $dari = $tahun.'-01-01';
        $sampai = $tahun.'-12-31';
        $laba = $this->akuntansi->labaRugi($dari, $sampai);

        $simpanan = DB::table('savings_transactions')
            ->where('status', 'sah')
            ->whereDate('tanggal', '<=', $sampai)
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis IN ('penarikan','penutupan') THEN -jumlah ELSE jumlah END), 0) AS total")
            ->value('total');

        $anggotaAktif = Member::query()->whereDate('tanggal_masuk', '<=', $sampai)->where('status', 'aktif')->count();
        $anggotaBaru = Member::query()->whereYear('tanggal_masuk', $tahun)->count();
        $pinjamanDicairkan = (float) Loan::query()
            ->whereIn('status', ['berjalan', 'lunas'])
            ->whereDate('tanggal_akad', '>=', $dari)->whereDate('tanggal_akad', '<=', $sampai)
            ->sum('pokok');
        $sisaPinjaman = (float) Loan::query()
            ->whereDate('tanggal_akad', '<=', $sampai)
            ->whereIn('status', ['berjalan'])
            ->sum('sisa_pokok');
        $tunggakan = (float) LoanInstallment::query()
            ->where('status', 'terlambat')
            ->whereDate('tanggal_jatuh_tempo', '<=', $sampai)
            ->selectRaw('COALESCE(SUM((pokok - pokok_dibayar) + (bunga - bunga_dibayar) + (denda - denda_dibayar)), 0) AS total')
            ->value('total');

        $dist = ShuDistribution::query()->with('allocations')->where('tahun', $tahun)->first();

        return [
            'tahun' => $tahun,
            'total_anggota' => Member::count(),
            'anggota_aktif' => $anggotaAktif,
            'anggota_baru' => $anggotaBaru,
            'total_simpanan' => round((float) $simpanan, 2),
            'pinjaman_dicairkan' => round($pinjamanDicairkan, 2),
            'sisa_pinjaman' => round($sisaPinjaman, 2),
            'tunggakan' => round($tunggakan, 2),
            'total_pendapatan' => (float) $laba['pendapatan']['total'],
            'total_beban' => (float) $laba['beban']['total'],
            'shu' => (float) $laba['laba'],
            'shu_distribusi' => $dist,
            'shu_final' => $dist?->isFinal() ?? false,
            'laba_rugi' => $laba,
        ];
    }
}
