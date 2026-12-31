<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\UmkmPartner;
use App\Models\UmkmProduct;
use App\Services\BusinessService;
use App\Services\UmkmService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmProductController extends Controller
{
    public function __construct(protected UmkmService $layanan, protected BusinessService $usaha) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $umkmId = (int) $request->query('umkm', 0);

        $produk = UmkmProduct::query()
            ->with(['umkm', 'produkUnitUsaha.unit'])
            ->when($umkmId > 0, fn ($x) => $x->where('umkm_id', $umkmId))
            ->when($q !== '', fn ($x) => $x->where(function ($w) use ($q) {
                $w->where('nama', 'like', '%'.$q.'%')
                    ->orWhere('kategori', 'like', '%'.$q.'%')
                    ->orWhere('satuan', 'like', '%'.$q.'%');
            }))
            ->orderBy('nama')
            ->get();

        return view('umkm.products.index', [
            'produk' => $produk,
            'mitra' => UmkmPartner::orderBy('nama_umkm')->get(),
            'q' => $q,
            'umkmId' => $umkmId,
            'totalStok' => round((float) $produk->sum('stok'), 2),
            'totalNilaiStok' => round((float) $produk->sum(fn (UmkmProduct $p) => $p->nilaiStok()), 2),
            'unit' => BusinessUnit::query()->where('aktif', true)->orderBy('kode')->get(),
        ]);
    }

    public function edit(UmkmProduct $product): View
    {
        $product->load(['umkm', 'opnames.creator', 'produkUnitUsaha.unit']);

        return view('umkm.products.form', [
            'produk' => $product,
            'unit' => BusinessUnit::query()->where('aktif', true)->orderBy('kode')->get(),
        ]);
    }

    public function update(Request $request, UmkmProduct $product): RedirectResponse
    {
        $data = $request->validate([
            'harga_jual' => ['required', 'numeric', 'gt:0'],
        ], [
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.gt' => 'Harga jual harus lebih dari Rp 0.',
        ], ['harga_jual' => 'harga jual']);

        $product->update(['harga_jual' => round((float) $data['harga_jual'], 2)]);
        $this->layanan->sinkronKeProdukUnit($product->fresh());
        ActivityLogger::catat('ubah_harga_umkm', 'Mengubah harga jual '.$product->nama.' menjadi '.rupiah($product->harga_jual), $product);

        return redirect()->route('umkm.products.index')->with('status', 'Harga jual '.$product->nama.' berhasil diperbarui.');
    }

    public function opname(Request $request, UmkmProduct $product): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'stok_fisik' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'stok_fisik.min' => 'Stok fisik tidak boleh negatif.',
            'stok_fisik.required' => 'Stok fisik wajib diisi.',
        ], ['tanggal' => 'tanggal opname', 'stok_fisik' => 'stok fisik', 'catatan' => 'catatan']);

        $opname = $this->layanan->opname($product, $data, $request->user()->id);
        ActivityLogger::catat('opname_stok_umkm', 'Stok opname '.$product->nama.': '.angka($opname->stok_sebelum, 2).' menjadi '.angka($opname->stok_fisik, 2), $opname);

        return redirect()->route('umkm.products.edit', $product)->with('status', 'Stok opname '.$product->nama.' berhasil dicatat. Stok kini '.angka($opname->stok_fisik, 2).' '.$product->satuan.'.');
    }

    /**
     * Salin barang UMKM menjadi produk Unit Usaha agar bisa dijual lewat kasir.
     */
    public function jadikanProdukUnit(Request $request, UmkmProduct $product): RedirectResponse
    {
        $data = $request->validate([
            'business_unit_id' => ['required', 'exists:business_units,id'],
        ], [
            'business_unit_id.required' => 'Pilih unit usaha tujuan.',
            'business_unit_id.exists' => 'Unit usaha tidak ditemukan.',
        ], ['business_unit_id' => 'unit usaha']);

        $produk = $this->usaha->jadikanProdukDariUmkm($product, (int) $data['business_unit_id']);

        ActivityLogger::catat(
            'produk_umkm_ke_unit',
            'Menjadikan barang UMKM '.$product->nama.' sebagai produk Unit Usaha '.$produk->kode.' ('.$produk->unit?->nama.')',
            $product,
        );

        return redirect()->route('umkm.products.index')->with('status', 'Barang '.$product->nama.' berhasil dijadikan produk Unit Usaha dengan kode '.$produk->kode.'. Stok kini ikut modul UMKM.');
    }
}
