<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Services\BusinessService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(protected BusinessService $layanan) {}

    public function index(Request $request): View
    {
        $unitId = (int) $request->query('unit', 0);
        $status = (string) $request->query('status', '');
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');

        $penjualan = Sale::query()
            ->with('unit')
            ->when($unitId > 0, fn ($q) => $q->where('business_unit_id', $unitId))
            ->when(in_array($status, ['sah', 'void'], true), fn ($q) => $q->where('status', $status))
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('business.sales.index', [
            'penjualan' => $penjualan,
            'unit' => BusinessUnit::orderBy('kode')->get(),
            'unitId' => $unitId,
            'status' => $status,
            'dari' => $dari,
            'sampai' => $sampai,
            'totalSah' => (float) Sale::where('status', 'sah')
                ->when($unitId > 0, fn ($q) => $q->where('business_unit_id', $unitId))
                ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->sum('total'),
            'totalHpp' => (float) Sale::where('status', 'sah')
                ->when($unitId > 0, fn ($q) => $q->where('business_unit_id', $unitId))
                ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->sum('total_hpp'),
            'labaKotor' => round((float) Sale::where('status', 'sah')
                ->when($unitId > 0, fn ($q) => $q->where('business_unit_id', $unitId))
                ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->sum('total') - (float) Sale::where('status', 'sah')
                ->when($unitId > 0, fn ($q) => $q->where('business_unit_id', $unitId))
                ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
                ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
                ->sum('total_hpp'), 2),
        ]);
    }

    public function create(): View
    {
        return view('business.sales.create', [
            'unit' => BusinessUnit::where('aktif', true)->orderBy('kode')->get(),
            'produk' => Product::with('unit')->where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_unit_id' => ['required', 'exists:business_units,id'],
            'tanggal' => ['required', 'date'],
            'nama_pembeli' => ['nullable', 'string', 'max:100'],
            'bayar' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0'],
        ], [
            'items.required' => 'Tambahkan minimal satu produk yang dijual.',
            'bayar.required' => 'Uang bayar wajib diisi.',
        ], [
            'business_unit_id' => 'unit usaha', 'tanggal' => 'tanggal', 'bayar' => 'uang bayar', 'items' => 'daftar produk',
        ]);

        $sale = $this->layanan->buatPenjualan($data, $request->user()->id);

        ActivityLogger::catat(
            'penjualan_unit_usaha',
            'Penjualan '.$sale->nomor.' sebesar '.rupiah($sale->total).' (kembalian '.rupiah($sale->kembalian).')',
            $sale,
        );

        return redirect()->route('business.sales.show', $sale)->with('status', 'Penjualan '.$sale->nomor.' berhasil disimpan.');
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items', 'unit', 'creator', 'pembatal']);

        return view('business.sales.show', compact('sale'));
    }

    public function struk(Sale $sale)
    {
        $sale->load(['items', 'unit', 'creator', 'pembatal']);
        $teks = view('business.sales.struk', compact('sale'))->render();

        return response($teks, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function nota(Sale $sale): View
    {
        $sale->load(['items', 'unit', 'creator', 'pembatal']);

        return view('business.sales.nota', compact('sale'));
    }

    public function voidPenjualan(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'alasan.required' => 'Alasan void wajib diisi.',
            'alasan.min' => 'Alasan void minimal 3 karakter.',
        ], ['alasan' => 'alasan void']);

        $this->layanan->voidPenjualan($sale, $data['alasan'], $request->user()->id);

        ActivityLogger::catat('void_penjualan', 'Membatalkan (void) penjualan '.$sale->nomor.' sebesar '.rupiah($sale->total).': '.$data['alasan'], $sale);

        return redirect()->route('business.sales.show', $sale)->with('status', 'Penjualan '.$sale->nomor.' telah di-void. Stok dikembalikan dan jurnal dibalik.');
    }
}
