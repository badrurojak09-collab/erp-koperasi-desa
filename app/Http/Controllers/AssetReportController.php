<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDepreciation;
use App\Models\AssetMutation;
use App\Models\AssetTrip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('assets.report', $this->siapkan($request));
    }

    public function cetak(Request $request): View
    {
        return view('assets.report-print', $this->siapkan($request));
    }

    /**
     * @return array<string, mixed>
     */
    protected function siapkan(Request $request): array
    {
        $sampai = (string) $request->query('sampai', now()->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
            $sampai = now()->toDateString();
        }

        $kategori = AssetCategory::query()->orderBy('kode')->get();

        $ringkasan = DB::table('assets as a')
            ->join('asset_categories as c', 'c.id', '=', 'a.asset_category_id')
            ->leftJoinSub(
                DB::table('asset_depreciations')->selectRaw('asset_id, COALESCE(SUM(beban), 0) AS akumulasi')->whereDate('tanggal', '<=', $sampai)->groupBy('asset_id'),
                'd',
                'd.asset_id',
                '=',
                'a.id'
            )
            ->whereDate('a.tanggal_perolehan', '<=', $sampai)
            ->selectRaw('c.id AS kategori_id, c.kode AS kategori_kode, c.nama AS kategori_nama, COUNT(a.id) AS jumlah,
                COALESCE(SUM(a.harga_perolehan), 0) AS harga,
                COALESCE(SUM(COALESCE(d.akumulasi, 0)), 0) AS akumulasi')
            ->groupBy('c.id', 'c.kode', 'c.nama')
            ->orderBy('c.kode')
            ->get();

        $aset = Asset::query()
            ->with('category')
            ->withSum(['depreciations as akumulasi' => fn ($q) => $q->whereDate('tanggal', '<=', $sampai)], 'beban')
            ->whereDate('tanggal_perolehan', '<=', $sampai)
            ->orderBy('kode')
            ->get();

        $totalHarga = round((float) $aset->sum('harga_perolehan'), 2);
        $totalAkumulasi = round((float) $aset->sum('akumulasi'), 2);

        return [
            'sampai' => $sampai,
            'kategori' => $kategori,
            'ringkasan' => $ringkasan,
            'aset' => $aset,
            'totalHarga' => $totalHarga,
            'totalAkumulasi' => $totalAkumulasi,
            'totalNilaiBuku' => round($totalHarga - $totalAkumulasi, 2),
            'penyusutanTerakhir' => AssetDepreciation::query()->whereDate('tanggal', '<=', $sampai)->selectRaw('periode, COALESCE(SUM(beban), 0) AS total')->groupBy('periode')->orderByDesc('periode')->limit(6)->get(),
            'mutasiTerakhir' => AssetMutation::query()->with('asset')->whereDate('tanggal', '<=', $sampai)->orderByDesc('tanggal')->limit(10)->get(),
            'totalPerjalanan' => AssetTrip::query()->whereDate('tanggal_keluar', '<=', $sampai)->count(),
            'totalJarakPerjalanan' => round((float) AssetTrip::query()->whereDate('tanggal_keluar', '<=', $sampai)->sum('jarak_tempuh'), 2),
            'totalBiayaPerjalanan' => round((float) AssetTrip::query()->whereDate('tanggal_keluar', '<=', $sampai)->sum('biaya'), 2),
        ];
    }
}
