<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Product;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $unitId = (int) $request->query('unit', 0);
        $q = trim((string) $request->query('q', ''));

        $produk = Product::query()
            ->with('unit')
            ->when($unitId > 0, fn ($x) => $x->where('business_unit_id', $unitId))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('nama', 'like', '%'.$q.'%')->orWhere('kode', 'like', '%'.$q.'%')))
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return view('business.products.index', [
            'produk' => $produk,
            'unit' => BusinessUnit::orderBy('kode')->get(),
            'unitId' => $unitId,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('business.products.form', [
            'produk' => new Product(['aktif' => true, 'satuan' => 'pcs', 'harga_beli' => 0, 'harga_jual' => 0, 'stok' => 0, 'stok_minimum' => 0]),
            'unit' => BusinessUnit::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $produk = Product::create($this->validasi($request));
        ActivityLogger::catat('tambah_produk', 'Menambah produk '.$produk->nama.' ('.$produk->kode.')', $produk);

        return redirect()->route('business.products.index')->with('status', 'Produk '.$produk->nama.' berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('business.products.form', [
            'produk' => $product,
            'unit' => BusinessUnit::orderBy('kode')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validasi($request, $product);
        if ($product->umkm_product_id) {
            $umkm = $product->umkmProduct;
            if ($umkm) {
                $data['stok'] = $umkm->stok;
                $data['harga_modal'] = $umkm->harga_modal_rata;
            }
        }
        $product->update($data);
        ActivityLogger::catat('ubah_produk', 'Mengubah produk '.$product->nama.' ('.$product->kode.')', $product);

        return redirect()->route('business.products.index')->with('status', 'Produk '.$product->nama.' berhasil diperbarui.');
    }

    protected function validasi(Request $request, ?Product $produk = null): array
    {
        $data = $request->validate([
            'business_unit_id' => ['required', 'exists:business_units,id'],
            'kode' => ['required', 'string', 'max:30', 'unique:products,kode'.($produk ? ','.$produk->id : '')],
            'nama' => ['required', 'string', 'max:150'],
            'satuan' => ['required', 'string', 'max:20'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_modal' => ['nullable', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['nullable', 'numeric', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'business_unit_id.required' => 'Pilih unit usaha.',
            'kode.unique' => 'Kode produk sudah dipakai.',
        ], [
            'business_unit_id' => 'unit usaha', 'kode' => 'kode produk', 'nama' => 'nama produk',
            'satuan' => 'satuan', 'harga_beli' => 'harga beli', 'harga_modal' => 'harga modal', 'harga_jual' => 'harga jual',
            'stok' => 'stok', 'stok_minimum' => 'stok minimum',
        ]);
        $data['kode'] = strtoupper(trim($data['kode']));
        $data['harga_modal'] = filled($data['harga_modal'] ?? null) ? round((float) $data['harga_modal'], 2) : round((float) $data['harga_beli'], 2);
        $data['stok_minimum'] = $data['stok_minimum'] ?? 0;
        $data['aktif'] = $request->boolean('aktif', true);

        return $data;
    }
}
