<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\BusinessService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function __construct(protected BusinessService $layanan) {}

    public function index(): View
    {
        $penyesuaian = StockAdjustment::query()->with(['product', 'unit', 'creator'])->orderByDesc('tanggal')->orderByDesc('id')->paginate(20);

        return view('business.adjustments.index', [
            'penyesuaian' => $penyesuaian,
            'unit' => BusinessUnit::orderBy('kode')->get(),
            'produk' => Product::with('unit')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_unit_id' => ['required', 'exists:business_units,id'],
            'product_id' => ['required', 'exists:products,id'],
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:masuk,keluar'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ], [
            'qty.min' => 'Jumlah penyesuaian harus lebih dari 0.',
        ], [
            'business_unit_id' => 'unit usaha', 'product_id' => 'produk', 'tanggal' => 'tanggal', 'jenis' => 'jenis', 'qty' => 'jumlah', 'alasan' => 'alasan',
        ]);

        $adj = $this->layanan->penyesuaianStok($data, $request->user()->id);
        ActivityLogger::catat('penyesuaian_stok', 'Penyesuaian stok '.$adj->product?->nama.' '.$adj->jenis.' '.angka($adj->qty, 2).' menjadi '.angka($adj->stok_sesudah, 2), $adj);

        return redirect()->route('business.adjustments.index')->with('status', 'Penyesuaian stok berhasil dicatat.');
    }
}
