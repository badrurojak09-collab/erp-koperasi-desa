<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CashTransfer;
use App\Services\AccountingService;
use App\Services\CashBankService;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CashBankController extends Controller
{
    public function __construct(protected CashBankService $kas, protected AccountingService $akuntansi) {}

    public function index(): View
    {
        $ringkasan = $this->kas->ringkasan();
        $transferTerbaru = CashTransfer::query()
            ->with(['dariAkun', 'keAkun'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('cashbank.index', [
            'ringkasan' => $ringkasan,
            'transferTerbaru' => $transferTerbaru,
        ]);
    }

    public function accounts(): View
    {
        $akun = Account::query()
            ->where('is_kas', true)
            ->with('cashSetting')
            ->orderBy('kode')
            ->get();

        $saldo = [];
        foreach ($akun as $a) {
            if (! $a->cashSetting) {
                $a->setRelation('cashSetting', $this->kas->pastikanPengaturan($a));
            }
            $saldo[$a->id] = $this->akuntansi->saldoAkun($a);
        }

        return view('cashbank.accounts', [
            'akun' => $akun,
            'saldo' => $saldo,
        ]);
    }

    public function updateAccount(Request $request, Account $account): RedirectResponse
    {
        abort_unless($account->is_kas, 404);

        $data = $request->validate([
            'tampil_di_menu' => ['nullable', 'boolean'],
            'nomor_rekening' => ['nullable', 'string', 'max:50'],
            'nama_pemilik' => ['nullable', 'string', 'max:150'],
            'bank' => ['nullable', 'string', 'max:100'],
        ], [
            'nomor_rekening.max' => 'Nomor rekening maksimal 50 karakter.',
            'nama_pemilik.max' => 'Nama pemilik rekening maksimal 150 karakter.',
            'bank.max' => 'Nama bank maksimal 100 karakter.',
        ]);

        $setting = $this->kas->pastikanPengaturan($account);
        $setting->update([
            'tampil_di_menu' => $request->boolean('tampil_di_menu'),
            'nomor_rekening' => filled($data['nomor_rekening'] ?? null) ? trim((string) $data['nomor_rekening']) : null,
            'nama_pemilik' => filled($data['nama_pemilik'] ?? null) ? trim((string) $data['nama_pemilik']) : null,
            'bank' => filled($data['bank'] ?? null) ? trim((string) $data['bank']) : null,
        ]);

        ActivityLogger::catat('ubah_akun_kas_bank', 'Mengubah pengaturan rekening akun '.$account->kode.' '.$account->nama, $account);

        return redirect()->route('cashbank.accounts.index')->with('status', 'Pengaturan akun '.$account->nama.' berhasil disimpan.');
    }

    public function book(Request $request): View
    {
        $data = $this->siapkanBuku($request);

        return view('cashbank.book', $data);
    }

    public function bookPrint(Request $request): View
    {
        $data = $this->siapkanBuku($request);

        return view('cashbank.print.book', $data);
    }

    /**
     * @return array<string, mixed>
     */
    protected function siapkanBuku(Request $request): array
    {
        $dari = $this->tanggalValid($request->query('dari')) ?: now()->startOfMonth()->toDateString();
        $sampai = $this->tanggalValid($request->query('sampai')) ?: now()->toDateString();
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        $q = trim((string) $request->query('q', ''));
        $akunId = (int) $request->query('akun_id', 0);

        $semuaAktif = $this->akunAktif();
        $pilihan = $this->akunPilihan();
        $akun = null;

        if ($akunId > 0) {
            $akun = $semuaAktif->firstWhere('id', $akunId);
            if (! $akun) {
                abort(403, 'Anda tidak memiliki akses ke akun kas/bank ini.');
            }
        } else {
            $default = $this->kas->akunDefault('kas');
            $akun = ($default ? $pilihan->firstWhere('id', $default->id) : null) ?: $pilihan->first() ?: $semuaAktif->first();
        }

        abort_unless($akun instanceof Account, 404, 'Belum ada akun kas atau bank yang aktif.');

        $data = $this->kas->bukuKas($akun, $dari, $sampai, $q);

        return array_merge($data, [
            'filter' => [
                'akun_id' => $akun->id,
                'dari' => $dari,
                'sampai' => $sampai,
                'q' => $q,
            ],
            'akunList' => $pilihan->contains('id', $akun->id) ? $pilihan : $pilihan->prepend($akun),
            'pengaturan' => $akun->cashSetting ?: $this->kas->pastikanPengaturan($akun),
        ]);
    }

    /**
     * Akun yang boleh dilihat pengguna (kasir hanya kas).
     *
     * @return Collection<int, Account>
     */
    protected function akunAktif(): Collection
    {
        $akun = $this->kas->daftarAkun(false, true);
        if ($this->hanyaKas()) {
            $akun = $akun->reject(fn (Account $a) => $a->kode === AccountingService::BANK || filled($a->cashSetting?->bank))->values();
        }

        return $akun;
    }

    /**
     * Akun aktif yang ditandai tampil di menu/dropdown.
     *
     * @return Collection<int, Account>
     */
    protected function akunPilihan(): Collection
    {
        $akun = $this->kas->daftarAkun(true, true);
        if ($this->hanyaKas()) {
            $akun = $akun->reject(fn (Account $a) => $a->kode === AccountingService::BANK || filled($a->cashSetting?->bank))->values();
        }

        return $akun;
    }

    protected function hanyaKas(): bool
    {
        $user = auth()->user();

        return $user && ! $user->isSuperAdmin() && ! $user->hasPermission('cashbank.manage') && $user->hasPermission('accounting.cash');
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
