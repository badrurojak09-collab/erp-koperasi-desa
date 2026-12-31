<?php

namespace App\Http\Controllers;

use App\Models\OfficeItem;
use App\Models\OfficeReceipt;
use App\Services\OfficeInventoryService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OfficeReceiptController extends Controller
{
    public function __construct(protected OfficeInventoryService $layanan) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $itemId = (int) $request->query('item_id', 0);
        $dari = $this->tanggalValid($request->query('dari'));
        $sampai = $this->tanggalValid($request->query('sampai'));

        $receipts = OfficeReceipt::query()
            ->with(['item', 'creator'])
            ->when($q !== '', function ($query) use ($q) {
                $pola = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('nomor', 'like', $pola)->orWhere('pemasok', 'like', $pola)->orWhere('nomor_dokumen', 'like', $pola)
                    ->orWhereHas('item', fn ($x) => $x->where('nama', 'like', $pola)->orWhere('kode', 'like', $pola)));
            })
            ->when($itemId > 0, fn ($query) => $query->where('item_id', $itemId))
            ->when($dari, fn ($query) => $query->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.receipts.index', [
            'receipts' => $receipts,
            'items' => OfficeItem::query()->orderBy('nama')->get(),
            'filter' => compact('q', 'itemId', 'dari', 'sampai'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('inventory.receipts.form', [
            'items' => OfficeItem::query()->where('is_active', true)->orderBy('nama')->get(),
            'itemTerpilih' => (int) $request->query('item_id', 0),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'item_id' => ['required', 'integer', 'exists:office_items,id'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'harga_satuan' => ['nullable', 'numeric', 'min:0'],
            'pemasok' => ['nullable', 'string', 'max:150'],
            'nomor_dokumen' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ], [
            'tanggal.required' => 'Tanggal penerimaan wajib diisi.',
            'tanggal.date' => 'Tanggal penerimaan tidak valid.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'jumlah.required' => 'Jumlah penerimaan wajib diisi.',
            'jumlah.numeric' => 'Jumlah penerimaan harus berupa angka.',
            'jumlah.gt' => 'Jumlah penerimaan harus lebih dari 0.',
            'harga_satuan.numeric' => 'Harga satuan harus berupa angka.',
            'harga_satuan.min' => 'Harga satuan tidak boleh negatif.',
            'pemasok.max' => 'Pemasok maksimal 150 karakter.',
            'nomor_dokumen.max' => 'Nomor dokumen maksimal 100 karakter.',
            'keterangan.max' => 'Keterangan maksimal 2000 karakter.',
        ], [
            'tanggal' => 'tanggal penerimaan',
            'item_id' => 'barang',
            'jumlah' => 'jumlah penerimaan',
            'harga_satuan' => 'harga satuan',
            'pemasok' => 'pemasok / sumber',
            'nomor_dokumen' => 'nomor dokumen',
            'keterangan' => 'keterangan',
        ]);

        $receipt = $this->layanan->terimaBarang($data, (int) auth()->id());

        ActivityLogger::catat(
            'tambah_penerimaan_barang',
            'Menerima '.$receipt->jumlah.' '.$receipt->item?->satuan.' '.$receipt->item?->nama.' ('.$receipt->nomor.')',
            $receipt,
        );

        return redirect()->route('inventory.receipts.index')->with('status', 'Penerimaan '.$receipt->nomor.' berhasil dicatat. Stok '.$receipt->item?->nama.' bertambah.');
    }

    protected function tanggalValid(mixed $nilai): ?string
    {
        if (! $nilai) {
            return null;
        }
        try {
            return Carbon::parse((string) $nilai)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
