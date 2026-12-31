<?php

namespace App\Http\Controllers;

use App\Models\OfficeItem;
use App\Models\OfficeStockAdjustment;
use App\Services\OfficeInventoryService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OfficeStockAdjustmentController extends Controller
{
    public function __construct(protected OfficeInventoryService $layanan) {}

    public function index(Request $request): View
    {
        $itemId = (int) $request->query('item_id', 0);
        $dari = $this->tanggalValid($request->query('dari'));
        $sampai = $this->tanggalValid($request->query('sampai'));

        $adjustments = OfficeStockAdjustment::query()
            ->with(['item', 'creator'])
            ->when($itemId > 0, fn ($query) => $query->where('item_id', $itemId))
            ->when($dari, fn ($query) => $query->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.adjustments.index', [
            'adjustments' => $adjustments,
            'items' => OfficeItem::query()->orderBy('nama')->get(),
            'filter' => compact('itemId', 'dari', 'sampai'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('inventory.adjustments.form', [
            'items' => OfficeItem::query()->where('is_active', true)->orderBy('nama')->get(),
            'itemTerpilih' => (int) $request->query('item_id', 0),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'item_id' => ['required', 'integer', 'exists:office_items,id'],
            'stok_fisik' => ['required', 'numeric', 'min:0'],
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'tanggal.required' => 'Tanggal koreksi wajib diisi.',
            'tanggal.date' => 'Tanggal koreksi tidak valid.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'stok_fisik.required' => 'Stok hasil hitung fisik wajib diisi.',
            'stok_fisik.numeric' => 'Stok hasil hitung fisik harus berupa angka.',
            'stok_fisik.min' => 'Stok hasil hitung fisik tidak boleh negatif.',
            'alasan.required' => 'Alasan koreksi stok wajib diisi.',
            'alasan.max' => 'Alasan koreksi maksimal 1000 karakter.',
        ], [
            'tanggal' => 'tanggal koreksi',
            'item_id' => 'barang',
            'stok_fisik' => 'stok hasil hitung fisik',
            'alasan' => 'alasan koreksi',
        ]);

        $adjustment = $this->layanan->koreksiStok($data, (int) auth()->id());

        ActivityLogger::catat(
            'koreksi_stok_barang',
            'Koreksi stok '.$adjustment->item?->nama.' ('.$adjustment->nomor.'): sistem '.$adjustment->stok_sistem.', fisik '.$adjustment->stok_fisik.', selisih '.$adjustment->selisih,
            $adjustment,
        );

        return redirect()->route('inventory.adjustments.index')->with('status', 'Koreksi stok '.$adjustment->nomor.' berhasil dicatat. Selisih '.rupiah($adjustment->selisih).'.');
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
