<?php

namespace App\Http\Controllers;

use App\Models\OfficeIssue;
use App\Models\OfficeItem;
use App\Services\OfficeInventoryService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OfficeIssueController extends Controller
{
    public function __construct(protected OfficeInventoryService $layanan) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $itemId = (int) $request->query('item_id', 0);
        $dari = $this->tanggalValid($request->query('dari'));
        $sampai = $this->tanggalValid($request->query('sampai'));

        $issues = OfficeIssue::query()
            ->with(['item', 'creator'])
            ->when($q !== '', function ($query) use ($q) {
                $pola = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('nomor', 'like', $pola)->orWhere('penerima', 'like', $pola)->orWhere('keperluan', 'like', $pola)
                    ->orWhereHas('item', fn ($x) => $x->where('nama', 'like', $pola)->orWhere('kode', 'like', $pola)));
            })
            ->when($itemId > 0, fn ($query) => $query->where('item_id', $itemId))
            ->when($dari, fn ($query) => $query->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.issues.index', [
            'issues' => $issues,
            'items' => OfficeItem::query()->orderBy('nama')->get(),
            'filter' => compact('q', 'itemId', 'dari', 'sampai'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('inventory.issues.form', [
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
            'penerima' => ['required', 'string', 'max:150'],
            'keperluan' => ['required', 'string', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ], [
            'tanggal.required' => 'Tanggal pengeluaran wajib diisi.',
            'tanggal.date' => 'Tanggal pengeluaran tidak valid.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'jumlah.required' => 'Jumlah pengeluaran wajib diisi.',
            'jumlah.numeric' => 'Jumlah pengeluaran harus berupa angka.',
            'jumlah.gt' => 'Jumlah pengeluaran harus lebih dari 0.',
            'penerima.required' => 'Nama penerima wajib diisi.',
            'keperluan.required' => 'Keperluan wajib diisi.',
            'keterangan.max' => 'Keterangan maksimal 2000 karakter.',
        ], [
            'tanggal' => 'tanggal pengeluaran',
            'item_id' => 'barang',
            'jumlah' => 'jumlah pengeluaran',
            'penerima' => 'nama penerima',
            'keperluan' => 'keperluan',
            'keterangan' => 'keterangan',
        ]);

        $issue = $this->layanan->keluarkanBarangLangsung($data, (int) auth()->id());

        ActivityLogger::catat(
            'tambah_pengeluaran_barang',
            'Mengeluarkan langsung '.$issue->jumlah.' '.$issue->item?->satuan.' '.$issue->item?->nama.' kepada '.$issue->penerima.' ('.$issue->nomor.')',
            $issue,
        );

        return redirect()->route('inventory.issues.index')->with('status', 'Pengeluaran langsung '.$issue->nomor.' berhasil dicatat. Stok berkurang.');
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
