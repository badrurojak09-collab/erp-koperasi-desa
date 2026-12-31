<?php

namespace App\Http\Controllers;

use App\Models\OfficeItem;
use App\Services\OfficeInventoryService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OfficeInventoryController extends Controller
{
    public function __construct(protected OfficeInventoryService $layanan) {}

    public function index(): View
    {
        return view('inventory.index', [
            'ringkasan' => $this->layanan->ringkasan(),
        ]);
    }

    public function itemsIndex(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', '');
        if (! array_key_exists($kategori, OfficeItem::daftarKategori())) {
            $kategori = '';
        }
        $rendah = $request->query('rendah') === '1';

        $items = OfficeItem::query()
            ->when($q !== '', function ($query) use ($q) {
                $pola = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('kode', 'like', $pola)->orWhere('nama', 'like', $pola)->orWhere('lokasi', 'like', $pola));
            })
            ->when($kategori !== '', fn ($query) => $query->where('kategori', $kategori))
            ->when($rendah, fn ($query) => $query->whereColumn('stok', '<', 'stok_minimum'))
            ->orderBy('kategori')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.items.index', [
            'items' => $items,
            'filter' => compact('q', 'kategori', 'rendah'),
            'kategoriList' => OfficeItem::daftarKategori(),
            'jumlahRendah' => OfficeItem::query()->whereColumn('stok', '<', 'stok_minimum')->count(),
        ]);
    }

    public function itemCreate(): View
    {
        $item = new OfficeItem([
            'kode' => '',
            'kategori' => 'atk',
            'satuan' => 'buah',
            'stok_minimum' => 0,
            'stok' => 0,
            'is_active' => true,
        ]);

        return view('inventory.items.form', [
            'item' => $item,
            'mode' => 'tambah',
            'kodeSaran' => $this->layanan->kodeBarangBaru(),
            'kategoriList' => OfficeItem::daftarKategori(),
        ]);
    }

    public function itemStore(Request $request): RedirectResponse
    {
        $data = $this->validasiItem($request);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $data['tanggal'] = now()->toDateString();
        $item = $this->layanan->buatBarang($data);

        ActivityLogger::catat('tambah_barang_kantor', 'Menambah barang kantor '.$item->kode.' '.$item->nama, $item);

        return redirect()->route('inventory.items.index')->with('status', 'Barang '.$item->nama.' berhasil ditambahkan.');
    }

    public function itemShow(OfficeItem $item): View
    {
        $item->load([
            'receipts' => fn ($q) => $q->with('creator')->orderByDesc('tanggal')->orderByDesc('id')->limit(20),
            'requests' => fn ($q) => $q->with(['creator', 'penyetuju', 'penyerah'])->orderByDesc('tanggal')->orderByDesc('id')->limit(20),
            'issues' => fn ($q) => $q->with('creator')->orderByDesc('tanggal')->orderByDesc('id')->limit(20),
            'adjustments' => fn ($q) => $q->with('creator')->orderByDesc('tanggal')->orderByDesc('id')->limit(20),
            'movements' => fn ($q) => $q->with('creator')->orderByDesc('tanggal')->orderByDesc('id')->limit(30),
        ]);

        return view('inventory.items.show', ['item' => $item]);
    }

    public function itemEdit(OfficeItem $item): View
    {
        return view('inventory.items.form', [
            'item' => $item,
            'mode' => 'ubah',
            'kodeSaran' => $item->kode,
            'kategoriList' => OfficeItem::daftarKategori(),
        ]);
    }

    public function itemUpdate(Request $request, OfficeItem $item): RedirectResponse
    {
        $data = $this->validasiItem($request, $item);
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        $item = $this->layanan->perbaruiBarang($item, $data);

        ActivityLogger::catat('ubah_barang_kantor', 'Mengubah barang kantor '.$item->kode.' '.$item->nama, $item);

        return redirect()->route('inventory.items.index')->with('status', 'Barang '.$item->nama.' berhasil diperbarui.');
    }

    public function itemDestroy(OfficeItem $item): RedirectResponse
    {
        $nama = $item->nama;
        $kode = $item->kode;
        $this->layanan->hapusBarang($item);

        ActivityLogger::catat('hapus_barang_kantor', 'Menghapus barang kantor '.$kode.' '.$nama);

        return redirect()->route('inventory.items.index')->with('status', 'Barang '.$nama.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasiItem(Request $request, ?OfficeItem $item = null): array
    {
        return $request->validate([
            'kode' => ['nullable', 'string', 'max:50', Rule::unique('office_items', 'kode')->ignore($item?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(OfficeItem::daftarKategori()))],
            'satuan' => ['required', 'string', 'max:40'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'stok' => ['nullable', 'numeric', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'kode.unique' => 'Kode barang sudah digunakan. Gunakan kode lain.',
            'kode.max' => 'Kode barang maksimal 50 karakter.',
            'nama.required' => 'Nama barang wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori harus ATK, Perlengkapan, Elektronik, atau Lainnya.',
            'satuan.required' => 'Satuan wajib diisi.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
            'stok.min' => 'Stok tidak boleh negatif.',
        ], [
            'kode' => 'kode barang',
            'nama' => 'nama barang',
            'kategori' => 'kategori',
            'satuan' => 'satuan',
            'stok_minimum' => 'stok minimum',
            'stok' => 'stok',
            'lokasi' => 'lokasi penyimpanan',
            'keterangan' => 'keterangan',
        ]);
    }
}
