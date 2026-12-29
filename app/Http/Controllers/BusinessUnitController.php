<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessUnitController extends Controller
{
    public function index(): View
    {
        $unit = BusinessUnit::query()
            ->withCount(['products', 'sales' => fn ($q) => $q->where('status', 'sah')])
            ->orderBy('kode')
            ->get();

        $hariIni = now()->toDateString();
        $ringkasan = [
            'penjualan_hari_ini' => (float) Sale::where('status', 'sah')->whereDate('tanggal', $hariIni)->sum('total'),
            'penjualan_bulan_ini' => (float) Sale::where('status', 'sah')->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('total'),
            'jumlah_produk' => Product::count(),
            'stok_menipis' => Product::where('aktif', true)->whereColumn('stok', '<=', 'stok_minimum')->count(),
        ];

        return view('business.index', compact('unit', 'ringkasan'));
    }

    public function create(): View
    {
        return view('business.units.form', ['unit' => new BusinessUnit(['aktif' => true, 'jenis' => 'toko'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['created_by'] = $request->user()->id;
        $unit = BusinessUnit::create($data);
        ActivityLogger::catat('tambah_unit_usaha', 'Menambah unit usaha '.$unit->nama, $unit);

        return redirect()->route('business.index')->with('status', 'Unit usaha '.$unit->nama.' berhasil ditambahkan.');
    }

    public function edit(BusinessUnit $businessUnit): View
    {
        return view('business.units.form', ['unit' => $businessUnit]);
    }

    public function update(Request $request, BusinessUnit $businessUnit): RedirectResponse
    {
        $businessUnit->update($this->validasi($request, $businessUnit));
        ActivityLogger::catat('ubah_unit_usaha', 'Mengubah unit usaha '.$businessUnit->nama, $businessUnit);

        return redirect()->route('business.index')->with('status', 'Unit usaha '.$businessUnit->nama.' berhasil diperbarui.');
    }

    protected function validasi(Request $request, ?BusinessUnit $unit = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:business_units,kode'.($unit ? ','.$unit->id : '')],
            'nama' => ['required', 'string', 'max:120'],
            'jenis' => ['required', 'in:toko,sembako,jasa,lainnya'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'aktif' => ['nullable', 'boolean'],
        ], [], [
            'kode' => 'kode unit', 'nama' => 'nama unit', 'jenis' => 'jenis unit',
        ]);
        $data['aktif'] = $unit ? $request->boolean('aktif') : $request->boolean('aktif', true);
        $data['kode'] = strtoupper(trim($data['kode']));

        return $data;
    }
}
