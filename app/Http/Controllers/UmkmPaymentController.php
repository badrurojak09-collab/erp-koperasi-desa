<?php

namespace App\Http\Controllers;

use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\UmkmPayment;
use App\Services\UmkmService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmPaymentController extends Controller
{
    public function __construct(protected UmkmService $layanan) {}

    public function index(Request $request): View
    {
        $umkmId = (int) $request->query('umkm', 0);
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');

        $mitra = UmkmPartner::query()
            ->with('receipts.payments')
            ->when($umkmId > 0, fn ($x) => $x->whereKey($umkmId))
            ->orderBy('nama_umkm')
            ->get();

        $pembayaran = UmkmPayment::query()
            ->with(['umkm', 'receipt', 'creator'])
            ->when($umkmId > 0, fn ($x) => $x->where('umkm_id', $umkmId))
            ->when($dari !== '', fn ($x) => $x->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($x) => $x->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $receipts = UmkmGoodsReceipt::query()
            ->with(['umkm', 'payments'])
            ->when($umkmId > 0, fn ($x) => $x->where('umkm_id', $umkmId))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->filter(fn (UmkmGoodsReceipt $r) => $r->sisa() > 0.005)
            ->values();

        return view('umkm.payments.index', [
            'mitra' => $mitra,
            'pembayaran' => $pembayaran,
            'receipts' => $receipts,
            'semuaMitra' => UmkmPartner::orderBy('nama_umkm')->get(),
            'umkmId' => $umkmId,
            'dari' => $dari,
            'sampai' => $sampai,
            'totalUtang' => round((float) $mitra->sum(fn (UmkmPartner $u) => $u->totalUtang()), 2),
            'totalDibayar' => round((float) $pembayaran->sum('jumlah'), 2),
        ]);
    }

    public function store(Request $request, UmkmGoodsReceipt $receipt): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'metode' => ['required', 'in:tunai,transfer'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'jumlah.required' => 'Jumlah bayar wajib diisi.',
            'jumlah.gt' => 'Jumlah bayar harus lebih dari Rp 0.',
            'metode.required' => 'Pilih metode pembayaran.',
            'metode.in' => 'Metode pembayaran harus tunai atau transfer.',
        ], [
            'tanggal' => 'tanggal pembayaran', 'jumlah' => 'jumlah bayar',
            'metode' => 'metode pembayaran', 'catatan' => 'catatan',
        ]);

        $payment = $this->layanan->catatPembayaran($receipt, $data, $request->user()->id);
        ActivityLogger::catat('bayar_umkm', 'Pembayaran '.$payment->nomor_kwitansi.' ke '.($payment->umkm?->nama_umkm ?? 'UMKM').' sebesar '.rupiah($payment->jumlah).' untuk '.$receipt->nomor, $payment);

        return redirect()->route('umkm.receipts.show', $receipt)->with('status', 'Pembayaran '.$payment->nomor_kwitansi.' sebesar '.rupiah($payment->jumlah).' berhasil dicatat. Sisa utang transaksi ini '.rupiah($receipt->fresh()->sisa()).'.');
    }

    public function kwitansi(UmkmPayment $payment): View
    {
        $payment->load(['umkm', 'receipt.items', 'receipt.umkm', 'creator']);

        return view('umkm.payments.kwitansi', ['pembayaran' => $payment]);
    }
}
