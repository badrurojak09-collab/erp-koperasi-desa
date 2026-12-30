<?php

namespace App\Http\Controllers;

use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\UmkmProduct;
use App\Services\UmkmService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmGoodsReceiptController extends Controller
{
    public function __construct(protected UmkmService $layanan) {}

    public function index(Request $request): View
    {
        $umkmId = (int) $request->query('umkm', 0);
        $status = (string) $request->query('status', '');
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');
        $q = trim((string) $request->query('q', ''));

        $data = UmkmGoodsReceipt::query()
            ->with(['umkm', 'payments'])
            ->withCount('items')
            ->when($umkmId > 0, fn ($x) => $x->where('umkm_id', $umkmId))
            ->when($dari !== '', fn ($x) => $x->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($x) => $x->whereDate('tanggal', '<=', $sampai))
            ->when($q !== '', fn ($x) => $x->where(function ($w) use ($q) {
                $w->where('nomor', 'like', '%'.$q.'%')
                    ->orWhereHas('umkm', fn ($u) => $u->where('nama_umkm', 'like', '%'.$q.'%'));
            }))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        if (array_key_exists($status, UmkmGoodsReceipt::daftarStatus())) {
            $data = $data->filter(fn (UmkmGoodsReceipt $r) => $r->status() === $status)->values();
        }

        return view('umkm.receipts.index', [
            'receipts' => $data,
            'mitra' => UmkmPartner::orderBy('nama_umkm')->get(),
            'umkmId' => $umkmId,
            'status' => $status,
            'dari' => $dari,
            'sampai' => $sampai,
            'q' => $q,
            'totalNilai' => round((float) $data->sum('total'), 2),
            'totalSisa' => round((float) $data->sum(fn (UmkmGoodsReceipt $r) => $r->sisa()), 2),
        ]);
    }

    public function create(Request $request): View
    {
        $produk = UmkmProduct::query()->orderBy('nama')->get();
        $umkmAwal = (int) $request->query('umkm', 0);

        return view('umkm.receipts.create', [
            'mitra' => UmkmPartner::aktif()->orderBy('nama_umkm')->get(),
            'produk' => $produk,
            'umkmAwal' => $umkmAwal,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'umkm_id' => ['required', 'exists:umkm_partners,id'],
            'tanggal' => ['required', 'date'],
            'bayar_langsung' => ['nullable', 'numeric', 'min:0'],
            'metode_bayar' => ['nullable', 'in:tunai,transfer'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_barang' => ['nullable', 'string', 'max:150'],
            'items.*.kategori' => ['nullable', 'string', 'max:80'],
            'items.*.satuan' => ['nullable', 'string', 'max:20'],
            'items.*.qty' => ['nullable', 'numeric'],
            'items.*.harga_modal' => ['nullable', 'numeric'],
            'items.*.harga_jual' => ['nullable', 'numeric'],
        ], [
            'umkm_id.required' => 'Pilih UMKM pemasok.',
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.min' => 'Tambahkan minimal satu barang.',
            'bayar_langsung.min' => 'Bayar langsung tidak boleh negatif.',
        ], [
            'umkm_id' => 'UMKM pemasok', 'tanggal' => 'tanggal', 'bayar_langsung' => 'bayar langsung',
            'metode_bayar' => 'metode pembayaran', 'catatan' => 'catatan', 'items' => 'daftar barang',
        ]);

        $receipt = $this->layanan->buatBarangMasuk($data, $request->user()->id);
        ActivityLogger::catat('barang_masuk_umkm', 'Barang masuk '.$receipt->nomor.' dari '.($receipt->umkm?->nama_umkm ?? '-').' senilai '.rupiah($receipt->total), $receipt);

        return redirect()->route('umkm.receipts.show', $receipt)->with('status', 'Barang masuk '.$receipt->nomor.' berhasil disimpan. Stok barang UMKM bertambah dan jurnal dibuat otomatis.');
    }

    public function show(UmkmGoodsReceipt $receipt): View
    {
        $receipt->load(['umkm', 'items.product', 'payments.creator', 'creator']);

        return view('umkm.receipts.show', [
            'receipt' => $receipt,
            'sisa' => $receipt->sisa(),
            'dibayar' => $receipt->paidTotal(),
        ]);
    }

    public function tandaTerima(UmkmGoodsReceipt $receipt): View
    {
        $receipt->load(['umkm', 'items', 'creator']);

        return view('umkm.receipts.tanda-terima', ['receipt' => $receipt]);
    }
}
