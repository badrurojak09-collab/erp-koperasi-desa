<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\Member;
use App\Models\SavingsTransaction;
use App\Services\AccountingService;
use App\Services\LoanService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected LoanService $pinjaman, protected AccountingService $akuntansi) {}

    public function index(): View
    {
        $totalAnggota = Member::count();
        $anggotaAktif = Member::where('status', 'aktif')->count();
        $anggotaBaruBulanIni = Member::whereBetween('tanggal_masuk', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ])->count();

        $totalSimpanan = (float) DB::table('savings_transactions')
            ->where('status', 'sah')
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis IN ('penarikan','penutupan') THEN -jumlah ELSE jumlah END), 0) AS total")
            ->value('total');

        $pinjamanBerjalan = Loan::berjalan()->count();
        $sisaPinjaman = (float) Loan::berjalan()->sum('sisa_pokok');
        $totalPinjaman = (float) Loan::query()->whereIn('status', ['berjalan', 'lunas'])->sum('pokok');
        $ringkasanPinjaman = $this->pinjaman->ringkasan();

        // Grafik 6 bulan terakhir: simpanan bersih vs pinjaman dicairkan.
        $bulanLabel = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $grafik = [];
        $nilaiMaks = 1;

        for ($i = 5; $i >= 0; $i--) {
            $awal = now()->startOfMonth()->subMonths($i);
            $akhir = (clone $awal)->endOfMonth();

            $simpanan = (float) DB::table('savings_transactions')
                ->where('status', 'sah')
                ->whereDate('tanggal', '>=', $awal->toDateString())
                ->whereDate('tanggal', '<=', $akhir->toDateString())
                ->selectRaw("COALESCE(SUM(CASE WHEN jenis IN ('penarikan','penutupan') THEN -jumlah ELSE jumlah END), 0) AS total")
                ->value('total');

            $pinjaman = (float) Loan::query()
                ->whereIn('status', ['berjalan', 'lunas'])
                ->whereDate('tanggal_akad', '>=', $awal->toDateString())
                ->whereDate('tanggal_akad', '<=', $akhir->toDateString())
                ->sum('pokok');

            $nilaiMaks = max($nilaiMaks, $simpanan, $pinjaman);

            $grafik[] = [
                'label' => $bulanLabel[$awal->month - 1],
                'tahun' => $awal->year,
                'simpanan' => $simpanan,
                'pinjaman' => $pinjaman,
            ];
        }

        foreach ($grafik as &$g) {
            $g['tinggi_simpanan'] = round(($g['simpanan'] / $nilaiMaks) * 100, 1);
            $g['tinggi_pinjaman'] = round(($g['pinjaman'] / $nilaiMaks) * 100, 1);
        }
        unset($g);

        $aktivitas = ActivityLog::with('user')->latest()->limit(8)->get();
        $anggotaTerbaru = Member::orderByDesc('tanggal_masuk')->orderByDesc('id')->limit(5)->get();
        $transaksiTerbaru = SavingsTransaction::with('member')
            ->where('status', 'sah')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(6)
            ->get();
        $simpananBulanIni = (float) SavingsTransaction::where('status', 'sah')
            ->whereDate('tanggal', '>=', now()->startOfMonth()->toDateString())
            ->whereDate('tanggal', '<=', now()->endOfMonth()->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis IN ('penarikan','penutupan') THEN -jumlah ELSE jumlah END), 0) AS total")->value('total');

        $ringkasanAkuntansi = $this->akuntansi->ringkasan();
        $ringkasanPenjualan = $this->akuntansi->ringkasanPenjualan(now()->startOfYear()->toDateString(), now()->toDateString());

        return view('dashboard', [
            'ringkasanAkuntansi' => $ringkasanAkuntansi,
            'ringkasanPenjualan' => $ringkasanPenjualan,
            'totalAnggota' => $totalAnggota,
            'anggotaAktif' => $anggotaAktif,
            'anggotaBaruBulanIni' => $anggotaBaruBulanIni,
            'totalSimpanan' => $totalSimpanan,
            'simpananBulanIni' => $simpananBulanIni,
            'pinjamanBerjalan' => $pinjamanBerjalan,
            'sisaPinjaman' => $sisaPinjaman,
            'totalPinjaman' => $totalPinjaman,
            'tunggakanPinjaman' => $ringkasanPinjaman['tunggakan'],
            'jatuhTempoPinjaman' => $ringkasanPinjaman['jatuh_tempo_bulan_ini'],
            'pengajuanPinjaman' => $ringkasanPinjaman['pengajuan_menunggu'],
            'grafik' => $grafik,
            'nilaiMaks' => $nilaiMaks,
            'aktivitas' => $aktivitas,
            'anggotaTerbaru' => $anggotaTerbaru,
            'transaksiTerbaru' => $transaksiTerbaru,
            'bulanIni' => Carbon::now()->translatedFormat('F Y'),
        ]);
    }
}
