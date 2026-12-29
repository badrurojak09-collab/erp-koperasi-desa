<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Product;
use App\Models\Purchase;
use App\Services\BusinessService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(protected BusinessService $layanan) {}

    public function index(): View
    {
        $pembelian = Purchase::query()->with('unit')->withCount('items')->orderByDesc('tanggal')->orderByDesc('id')->paginate(20);
        $total = (float) Purchase::where('status', 'sah')->sum('total');

        return view('business.purchases.index', compact('pembelian', 'total'));
    }

    public function create(): View
    {
        return view('business.purchases.create', [
            'unit' => BusinessUnit::where('aktif', true)->orderBy('kode')->get(),
            'produk' => Product::with('unit')->where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_unit_id' => ['required', 'exists:business_units,id'],
            'tanggal' => ['required', 'date'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.harga' => ['nullable', 'numeric', 'min:0'],
        ], [
            'items.required' => 'Tambahkan minimal satu produk yang dibeli.',
        ], [
            'business_unit_id' => 'unit usaha', 'tanggal' => 'tanggal', 'supplier' => 'supplier', 'items' => 'daftar produk',
        ]);

        $purchase = $this->layanan->buatPembelian($data, $request->user()->id);

        ActivityLogger::catat('pembelian_unit_usaha', 'Pembelian '.$purchase->nomor.' sebesar '.rupiah($purchase->total), $purchase);

        return redirect()->route('business.purchases.index')->with('status', 'Pembelian '.$purchase->nomor.' berhasil disimpan. Stok bertambah dan jurnal persediaan dibuat.');
    }
}
