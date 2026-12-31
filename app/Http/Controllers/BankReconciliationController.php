<?php

namespace App\Http\Controllers;

use App\Models\BankReconciliation;
use App\Services\AccountingService;
use App\Services\CashBankService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BankReconciliationController extends Controller
{
    public function __construct(protected CashBankService $kas, protected AccountingService $akuntansi) {}

    public function index(Request $request): View
    {
        $akunId = (int) $request->query('account_id', 0);
        $status = (string) $request->query('status', '');
        if (! in_array($status, ['draf', 'selesai'], true)) {
            $status = '';
        }

        $rekonsiliasi = BankReconciliation::query()
            ->with(['account', 'creator', 'penyelesai'])
            ->when($akunId > 0, fn ($q) => $q->where('account_id', $akunId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('cashbank.reconciliations.index', [
            'rekonsiliasi' => $rekonsiliasi,
            'akun' => $this->kas->daftarAkun(false, false),
            'filter' => ['account_id' => $akunId, 'status' => $status],
        ]);
    }

    public function create(Request $request): View
    {
        $akun = $this->kas->daftarAkun(false, true);
        $akunId = (int) $request->query('account_id', 0);
        $tanggal = $this->tanggalValid($request->query('tanggal')) ?: now()->toDateString();
        $saldoBuku = null;
        $akunTerpilih = $akun->firstWhere('id', $akunId) ?: $akun->firstWhere('kode', AccountingService::BANK) ?: $akun->first();
        if ($akunTerpilih) {
            $saldoBuku = $this->akuntansi->saldoAkun($akunTerpilih, $tanggal);
        }

        return view('cashbank.reconciliations.form', [
            'rekonsiliasi' => new BankReconciliation([
                'account_id' => $akunTerpilih?->id,
                'tanggal' => $tanggal,
                'tanggal_rekening_koran' => $tanggal,
                'saldo_buku' => $saldoBuku ?? 0,
                'saldo_bank' => 0,
                'status' => 'draf',
            ]),
            'akun' => $akun,
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $rek = $this->kas->buatRekonsiliasi($data, (int) auth()->id());

        ActivityLogger::catat(
            'tambah_rekonsiliasi',
            'Membuat rekonsiliasi '.$rek->nomor.' untuk '.$rek->account?->nama.' per '.tanggal_indo($rek->tanggal),
            $rek,
        );

        return redirect()->route('cashbank.reconciliations.index', ['account_id' => $rek->account_id])
            ->with('status', 'Rekonsiliasi '.$rek->nomor.' berhasil dibuat.');
    }

    public function edit(BankReconciliation $rekonsiliasi): View
    {
        $rekonsiliasi->load(['account', 'creator', 'penyelesai']);

        return view('cashbank.reconciliations.form', [
            'rekonsiliasi' => $rekonsiliasi,
            'akun' => $this->kas->daftarAkun(false, false),
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, BankReconciliation $rekonsiliasi): RedirectResponse
    {
        $data = $this->validasi($request, true);
        $rek = $this->kas->perbaruiRekonsiliasi($rekonsiliasi, $data, (int) auth()->id());

        ActivityLogger::catat(
            'ubah_rekonsiliasi',
            'Memperbarui rekonsiliasi '.$rek->nomor.' ('.$rek->statusLabel().')',
            $rek,
        );

        return redirect()->route('cashbank.reconciliations.index', ['account_id' => $rek->account_id])
            ->with('status', 'Rekonsiliasi '.$rek->nomor.' berhasil diperbarui.');
    }

    public function complete(Request $request, BankReconciliation $rekonsiliasi): RedirectResponse
    {
        $rek = $this->kas->selesaikanRekonsiliasi($rekonsiliasi, (int) auth()->id());

        ActivityLogger::catat(
            'selesai_rekonsiliasi',
            'Menyelesaikan rekonsiliasi '.$rek->nomor.' untuk '.$rek->account?->nama,
            $rek,
        );

        return redirect()->route('cashbank.reconciliations.index', ['account_id' => $rek->account_id])
            ->with('status', 'Rekonsiliasi '.$rek->nomor.' ditandai selesai.');
    }

    public function print(BankReconciliation $rekonsiliasi): View
    {
        $rekonsiliasi->load(['account.cashSetting', 'creator', 'penyelesai']);

        return view('cashbank.print.reconciliation', ['rekonsiliasi' => $rekonsiliasi]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, bool $ubah = false): array
    {
        return $request->validate([
            'account_id' => [$ubah ? 'nullable' : 'required', 'integer', 'exists:accounts,id'],
            'tanggal' => [$ubah ? 'nullable' : 'required', 'date'],
            'tanggal_rekening_koran' => ['nullable', 'date'],
            'saldo_buku' => ['nullable', 'numeric'],
            'saldo_bank' => [$ubah ? 'nullable' : 'required', 'numeric'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:draf,selesai'],
        ], [
            'account_id.required' => 'Akun kas/bank wajib dipilih.',
            'account_id.exists' => 'Akun kas/bank tidak ditemukan.',
            'tanggal.required' => 'Tanggal rekonsiliasi wajib diisi.',
            'tanggal.date' => 'Tanggal rekonsiliasi tidak valid.',
            'tanggal_rekening_koran.date' => 'Tanggal rekening koran tidak valid.',
            'saldo_buku.numeric' => 'Saldo menurut buku harus berupa angka.',
            'saldo_bank.required' => 'Saldo menurut rekening bank wajib diisi.',
            'saldo_bank.numeric' => 'Saldo menurut rekening bank harus berupa angka.',
            'catatan.max' => 'Catatan maksimal 2000 karakter.',
            'status.in' => 'Status rekonsiliasi harus draf atau selesai.',
        ], [
            'account_id' => 'akun kas/bank',
            'tanggal' => 'tanggal rekonsiliasi',
            'tanggal_rekening_koran' => 'tanggal rekening koran',
            'saldo_buku' => 'saldo menurut buku',
            'saldo_bank' => 'saldo menurut rekening bank',
            'catatan' => 'catatan',
            'status' => 'status',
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
