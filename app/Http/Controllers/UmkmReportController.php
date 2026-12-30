<?php

namespace App\Http\Controllers;

use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\UmkmPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('umkm.report', $this->siapkan($request));
    }

    public function cetak(Request $request): View
    {
        return view('umkm.report-print', $this->siapkan($request));
    }

    /**
     * @return array<string, mixed>
     */
    protected function siapkan(Request $request): array
    {
        $dari = (string) $request->query('dari', now()->startOfYear()->toDateString());
        $sampai = (string) $request->query('sampai', now()->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
            $dari = now()->startOfYear()->toDateString();
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
            $sampai = now()->toDateString();
        }
        $umkmId = (int) $request->query('umkm', 0);

        // Daftar UMKM beserta utang berjalan per tanggal sampai.
        $mitra = UmkmPartner::query()
            ->with([
                'products',
                'receipts' => fn ($q) => $q->whereDate('tanggal', '<=', $sampai)
                    ->with(['payments' => fn ($p) => $p->whereDate('tanggal', '<=', $sampai)]),
                'payments' => fn ($q) => $q->whereDate('tanggal', '<=', $sampai),
            ])
            ->when($umkmId > 0, fn ($x) => $x->whereKey($umkmId))
            ->orderBy('nama_umkm')
            ->get();

        $receipts = UmkmGoodsReceipt::query()
            ->with(['umkm', 'payments', 'items'])
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->when($umkmId > 0, fn ($x) => $x->where('umkm_id', $umkmId))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $pembayaran = UmkmPayment::query()
            ->with(['umkm', 'receipt'])
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->when($umkmId > 0, fn ($x) => $x->where('umkm_id', $umkmId))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'umkmId' => $umkmId,
            'mitra' => $mitra,
            'receipts' => $receipts,
            'pembayaran' => $pembayaran,
            'semuaMitra' => UmkmPartner::orderBy('nama_umkm')->get(),
            'totalBarangMasuk' => round((float) $receipts->sum('total'), 2),
            'totalBarangMasukDibayar' => round((float) $receipts->sum(fn (UmkmGoodsReceipt $r) => $r->paidTotal()), 2),
            'totalBarangMasukSisa' => round((float) $receipts->sum(fn (UmkmGoodsReceipt $r) => $r->sisa()), 2),
            'totalPembayaran' => round((float) $pembayaran->sum('jumlah'), 2),
            'totalUtang' => round((float) $mitra->sum(fn (UmkmPartner $u) => $u->totalUtang()), 2),
        ];
    }
}
