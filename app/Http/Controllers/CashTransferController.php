<?php

namespace App\Http\Controllers;

use App\Models\CashTransfer;
use App\Services\CashBankService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CashTransferController extends Controller
{
    public function __construct(protected CashBankService $kas) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $akunId = (int) $request->query('akun_id', 0);
        $dari = $this->tanggalValid($request->query('dari'));
        $sampai = $this->tanggalValid($request->query('sampai'));

        $transfer = CashTransfer::query()
            ->with(['dariAkun', 'keAkun', 'creator'])
            ->when($q !== '', function ($query) use ($q) {
                $pola = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('nomor', 'like', $pola)->orWhere('keterangan', 'like', $pola));
            })
            ->when($akunId > 0, fn ($query) => $query->where(fn ($sub) => $sub->where('dari_account_id', $akunId)->orWhere('ke_account_id', $akunId)))
            ->when($dari, fn ($query) => $query->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('cashbank.transfers.index', [
            'transfer' => $transfer,
            'akun' => $this->kas->daftarAkun(false, false),
            'filter' => compact('q', 'akunId', 'dari', 'sampai'),
        ]);
    }

    public function create(): View
    {
        $akun = $this->kas->daftarAkun(true, true);
        if ($akun->isEmpty()) {
            $akun = $this->kas->daftarAkun(false, true);
        }
        $defaultKas = $this->kas->akunDefault('kas');
        $defaultBank = $this->kas->akunDefault('bank');

        return view('cashbank.transfers.form', [
            'transfer' => new CashTransfer([
                'tanggal' => now()->toDateString(),
                'dari_account_id' => $defaultKas?->id,
                'ke_account_id' => $defaultBank && $defaultBank->id !== $defaultKas?->id ? $defaultBank->id : null,
            ]),
            'akun' => $akun,
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'dari_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'ke_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.required' => 'Tanggal transfer wajib diisi.',
            'tanggal.date' => 'Tanggal transfer tidak valid.',
            'dari_account_id.required' => 'Akun asal wajib dipilih.',
            'dari_account_id.exists' => 'Akun asal tidak ditemukan.',
            'ke_account_id.required' => 'Akun tujuan wajib dipilih.',
            'ke_account_id.exists' => 'Akun tujuan tidak ditemukan.',
            'jumlah.required' => 'Jumlah transfer wajib diisi.',
            'jumlah.numeric' => 'Jumlah transfer harus berupa angka.',
            'jumlah.gt' => 'Jumlah transfer harus lebih dari Rp 0.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ], [
            'tanggal' => 'tanggal transfer',
            'dari_account_id' => 'akun asal',
            'ke_account_id' => 'akun tujuan',
            'jumlah' => 'jumlah transfer',
            'keterangan' => 'keterangan',
        ]);

        $transfer = $this->kas->buatTransfer($data, (int) auth()->id());

        ActivityLogger::catat(
            'tambah_transfer_kas',
            'Mencatat transfer '.$transfer->nomor.' sebesar '.rupiah($transfer->jumlah).' dari '.$transfer->dariAkun?->nama.' ke '.$transfer->keAkun?->nama,
            $transfer,
        );

        return redirect()->route('cashbank.transfers.show', $transfer)->with('status', 'Transfer '.$transfer->nomor.' berhasil dicatat.');
    }

    public function show(CashTransfer $transfer): View
    {
        $transfer->load(['dariAkun.cashSetting', 'keAkun.cashSetting', 'creator']);

        return view('cashbank.transfers.show', [
            'transfer' => $transfer,
            'jurnal' => $transfer->jurnal()->with('lines.account')->first(),
        ]);
    }

    public function print(CashTransfer $transfer): View
    {
        $transfer->load(['dariAkun.cashSetting', 'keAkun.cashSetting', 'creator']);

        return view('cashbank.print.transfer', [
            'transfer' => $transfer,
            'jurnal' => $transfer->jurnal()->with('lines.account')->first(),
        ]);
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
