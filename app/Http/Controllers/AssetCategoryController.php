<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetCategoryController extends Controller
{
    public function index(): View
    {
        return view('assets.categories.index', [
            'kategori' => AssetCategory::withCount('assets')->orderBy('kode')->get(),
            'metode' => AssetCategory::daftarMetode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $kategori = AssetCategory::create($this->validasi($request));
        ActivityLogger::catat('tambah_kategori_aset', 'Menambah kategori aset '.$kategori->nama, $kategori);

        return redirect()->route('assets.categories.index')->with('status', 'Kategori aset '.$kategori->nama.' berhasil ditambahkan.');
    }

    public function edit(AssetCategory $category): View
    {
        return view('assets.categories.form', [
            'kategori' => $category,
            'metode' => AssetCategory::daftarMetode(),
        ]);
    }

    public function update(Request $request, AssetCategory $category): RedirectResponse
    {
        $category->update($this->validasi($request, $category));
        ActivityLogger::catat('ubah_kategori_aset', 'Mengubah kategori aset '.$category->nama, $category);

        return redirect()->route('assets.categories.index')->with('status', 'Kategori aset '.$category->nama.' berhasil diperbarui.');
    }

    protected function validasi(Request $request, ?AssetCategory $kategori = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:asset_categories,kode'.($kategori ? ','.$kategori->id : '')],
            'nama' => ['required', 'string', 'max:120'],
            'umur_ekonomis' => ['required', 'integer', 'min:1', 'max:50'],
            'metode' => ['required', 'in:garis_lurus,saldo_menurun'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'kode.unique' => 'Kode kategori sudah dipakai.',
        ], [
            'kode' => 'kode kategori', 'nama' => 'nama kategori', 'umur_ekonomis' => 'umur ekonomis', 'metode' => 'metode penyusutan',
        ]);
    }
}
