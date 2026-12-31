<?php

namespace App\Http\Controllers;

use App\Models\OfficeItem;
use App\Models\OfficeRequest;
use App\Services\OfficeInventoryService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfficeRequestController extends Controller
{
    public function __construct(protected OfficeInventoryService $layanan) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        if (! array_key_exists($status, OfficeRequest::daftarStatus())) {
            $status = '';
        }
        $itemId = (int) $request->query('item_id', 0);

        $requests = OfficeRequest::query()
            ->with(['item', 'creator', 'penyetuju', 'penyerah'])
            ->when($q !== '', function ($query) use ($q) {
                $pola = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('nomor', 'like', $pola)->orWhere('unit', 'like', $pola)->orWhere('keperluan', 'like', $pola)
                    ->orWhereHas('item', fn ($x) => $x->where('nama', 'like', $pola)->orWhere('kode', 'like', $pola)));
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($itemId > 0, fn ($query) => $query->where('item_id', $itemId))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.requests.index', [
            'requests' => $requests,
            'filter' => compact('q', 'status', 'itemId'),
            'statusList' => OfficeRequest::daftarStatus(),
            'items' => OfficeItem::query()->orderBy('nama')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $itemId = (int) $request->query('item_id', 0);

        return view('inventory.requests.form', [
            'items' => OfficeItem::query()->where('is_active', true)->orderBy('nama')->get(),
            'itemTerpilih' => $itemId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'unit' => ['required', 'string', 'max:100'],
            'item_id' => ['required', 'integer', 'exists:office_items,id'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'keperluan' => ['required', 'string', 'max:1000'],
        ], [
            'tanggal.required' => 'Tanggal permintaan wajib diisi.',
            'tanggal.date' => 'Tanggal permintaan tidak valid.',
            'unit.required' => 'Unit atau bagian wajib diisi.',
            'unit.max' => 'Unit atau bagian maksimal 100 karakter.',
            'item_id.required' => 'Barang wajib dipilih.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'jumlah.required' => 'Jumlah permintaan wajib diisi.',
            'jumlah.numeric' => 'Jumlah permintaan harus berupa angka.',
            'jumlah.gt' => 'Jumlah permintaan harus lebih dari 0.',
            'keperluan.required' => 'Keperluan wajib diisi.',
            'keperluan.max' => 'Keperluan maksimal 1000 karakter.',
        ], [
            'tanggal' => 'tanggal permintaan',
            'unit' => 'unit / bagian',
            'item_id' => 'barang',
            'jumlah' => 'jumlah permintaan',
            'keperluan' => 'keperluan',
        ]);

        $officeRequest = $this->layanan->ajukanPermintaan($data, (int) auth()->id());

        ActivityLogger::catat(
            'ajukan_permintaan_barang',
            'Mengajukan permintaan '.$officeRequest->nomor.' untuk '.$officeRequest->unit.' ('.$officeRequest->item?->nama.')',
            $officeRequest,
        );

        return redirect()->route('inventory.requests.show', $officeRequest)->with('status', 'Permintaan '.$officeRequest->nomor.' berhasil diajukan.');
    }

    public function show(OfficeRequest $officeRequest): View
    {
        $officeRequest->load(['item', 'creator', 'penyetuju', 'penyerah']);

        return view('inventory.requests.show', [
            'permintaan' => $officeRequest,
            'bolehSetujui' => $this->layanan->bolehMenyetujui(auth()->user()),
        ]);
    }

    public function setujui(OfficeRequest $officeRequest): RedirectResponse
    {
        abort_unless($this->layanan->bolehMenyetujui(auth()->user()), 403, 'Anda tidak berwenang menyetujui permintaan barang.');

        $officeRequest = $this->layanan->setujuiPermintaan($officeRequest, (int) auth()->id());

        ActivityLogger::catat('setujui_permintaan_barang', 'Menyetujui permintaan barang '.$officeRequest->nomor, $officeRequest);

        return redirect()->route('inventory.requests.show', $officeRequest)->with('status', 'Permintaan '.$officeRequest->nomor.' disetujui.');
    }

    public function tolak(Request $request, OfficeRequest $officeRequest): RedirectResponse
    {
        abort_unless($this->layanan->bolehMenyetujui(auth()->user()), 403, 'Anda tidak berwenang menolak permintaan barang.');

        if (! $request->filled('alasan') && $request->filled('alasan_penolakan')) {
            $request->merge(['alasan' => $request->input('alasan_penolakan')]);
        }
        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ], [
            'alasan' => 'alasan penolakan',
        ]);

        $officeRequest = $this->layanan->tolakPermintaan($officeRequest, (string) $data['alasan'], (int) auth()->id());

        ActivityLogger::catat('tolak_permintaan_barang', 'Menolak permintaan barang '.$officeRequest->nomor, $officeRequest);

        return redirect()->route('inventory.requests.show', $officeRequest)->with('status', 'Permintaan '.$officeRequest->nomor.' ditolak.');
    }

    public function serahkan(Request $request, OfficeRequest $officeRequest): RedirectResponse
    {
        if (! $request->filled('penerima') && $request->filled('nama_penerima')) {
            $request->merge(['penerima' => $request->input('nama_penerima')]);
        }
        $data = $request->validate([
            'penerima' => ['required', 'string', 'max:150'],
        ], [
            'penerima.required' => 'Nama penerima wajib diisi.',
            'penerima.max' => 'Nama penerima maksimal 150 karakter.',
        ], [
            'penerima' => 'nama penerima',
        ]);

        $officeRequest = $this->layanan->serahkanPermintaan($officeRequest, (string) $data['penerima'], (int) auth()->id());

        ActivityLogger::catat(
            'serahkan_permintaan_barang',
            'Menyerahkan barang permintaan '.$officeRequest->nomor.' kepada '.$officeRequest->nama_penerima,
            $officeRequest,
        );

        return redirect()->route('inventory.requests.show', $officeRequest)->with('status', 'Barang untuk permintaan '.$officeRequest->nomor.' telah diserahkan. Stok diperbarui.');
    }

    public function print(OfficeRequest $officeRequest): View
    {
        $officeRequest->load(['item', 'creator', 'penyetuju', 'penyerah']);

        return view('inventory.print.request', ['permintaan' => $officeRequest]);
    }

    public function printReceipt(OfficeRequest $officeRequest): View
    {
        $officeRequest->load(['item', 'creator', 'penyetuju', 'penyerah']);

        return view('inventory.print.receipt', ['permintaan' => $officeRequest]);
    }
}
