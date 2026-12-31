<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BankReconciliation;
use App\Models\CashBankAccount;
use App\Models\CashTransfer;
use App\Models\Journal;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashBankService
{
    public function __construct(protected AccountingService $akuntansi) {}

    /**
     * Daftar akun kas/bank dari bagan akun.
     *
     * @return Collection<int, Account>
     */
    public function daftarAkun(bool $hanyaTampil = false, bool $hanyaAktif = false): Collection
    {
        return Account::query()
            ->where('is_kas', true)
            ->when($hanyaAktif, fn ($q) => $q->where('is_active', true))
            ->when($hanyaTampil, function ($q) {
                $q->where(function ($sub) {
                    $sub->whereDoesntHave('cashSetting')
                        ->orWhereHas('cashSetting', fn ($s) => $s->where('tampil_di_menu', true));
                });
            })
            ->with('cashSetting')
            ->orderBy('kode')
            ->get();
    }

    public function pastikanPengaturan(Account $akun): CashBankAccount
    {
        return CashBankAccount::query()->firstOrCreate(
            ['account_id' => $akun->id],
            ['tampil_di_menu' => true],
        );
    }

    public function akunDefault(string $jenis = 'kas'): ?Account
    {
        $key = $jenis === 'bank' ? 'kas_akun_bank_default' : 'kas_akun_kas_default';
        $nilai = trim((string) Pengaturan::get($key, ''));
        $fallbackKode = $jenis === 'bank' ? AccountingService::BANK : AccountingService::KAS;

        $akun = null;
        if ($nilai !== '') {
            $akun = ctype_digit($nilai)
                ? Account::query()->whereKey((int) $nilai)->where('is_kas', true)->first()
                : Account::query()->where('kode', $nilai)->where('is_kas', true)->first();
        }

        if (! $akun) {
            $akun = Account::query()->where('kode', $fallbackKode)->where('is_kas', true)->first();
        }

        return $akun ?: $this->daftarAkun(false, true)->first();
    }

    /**
     * Buku kas/bank satu akun dengan saldo berjalan dan pencarian keterangan.
     *
     * @return array<string, mixed>
     */
    public function bukuKas(Account $akun, string $dari, string $sampai, string $q = ''): array
    {
        $data = $this->akuntansi->bukuBesar($akun, $dari, $sampai);
        $baris = $data['baris'];

        if ($q !== '') {
            $cari = mb_strtolower($q);
            $baris = $baris->filter(function ($line) use ($cari) {
                $teks = mb_strtolower(implode(' ', [
                    $line->journal?->nomor ?? '',
                    $line->journal?->keterangan ?? '',
                    $line->journal?->referensi ?? '',
                    $line->keterangan ?? '',
                    $line->account?->nama ?? '',
                ]));

                return str_contains($teks, $cari);
            })->values();
        }

        $data['baris'] = $baris;
        $data['total_debit'] = round((float) $baris->sum('debit'), 2);
        $data['total_kredit'] = round((float) $baris->sum('kredit'), 2);
        $data['q'] = $q;

        return $data;
    }

    /**
     * Catat transfer antar akun kas/bank beserta jurnal otomatisnya.
     *
     * @param  array<string, mixed>  $data
     */
    public function buatTransfer(array $data, int $userId): CashTransfer
    {
        $dari = Account::query()->find($data['dari_account_id'] ?? null);
        $ke = Account::query()->find($data['ke_account_id'] ?? null);

        if (! $dari || ! $dari->is_kas) {
            throw ValidationException::withMessages(['dari_account_id' => 'Pilih akun kas/bank asal yang valid.']);
        }
        if (! $dari->is_active) {
            throw ValidationException::withMessages(['dari_account_id' => 'Akun kas/bank asal tidak aktif.']);
        }
        if (! $ke || ! $ke->is_kas) {
            throw ValidationException::withMessages(['ke_account_id' => 'Pilih akun kas/bank tujuan yang valid.']);
        }
        if (! $ke->is_active) {
            throw ValidationException::withMessages(['ke_account_id' => 'Akun kas/bank tujuan tidak aktif.']);
        }
        if ($dari->id === $ke->id) {
            throw ValidationException::withMessages(['ke_account_id' => 'Akun tujuan tidak boleh sama dengan akun asal.']);
        }

        $jumlah = round((float) ($data['jumlah'] ?? 0), 2);
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah transfer harus lebih dari Rp 0.']);
        }

        if (empty($data['tanggal'])) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal transfer wajib diisi.']);
        }
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $this->akuntansi->pastikanPeriodeTerbuka($tanggal, 'Transfer kas');

        $keterangan = trim((string) ($data['keterangan'] ?? ''));
        if (mb_strlen($keterangan) > 500) {
            throw ValidationException::withMessages(['keterangan' => 'Keterangan maksimal 500 karakter.']);
        }

        return DB::transaction(function () use ($dari, $ke, $tanggal, $jumlah, $keterangan, $userId) {
            $transfer = CashTransfer::create([
                'nomor' => $this->nomorTransfer($tanggal),
                'tanggal' => $tanggal,
                'dari_account_id' => $dari->id,
                'ke_account_id' => $ke->id,
                'jumlah' => $jumlah,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'created_by' => $userId,
            ]);

            $jurnal = $this->akuntansi->dariTransferKas($transfer);
            if (! $jurnal) {
                throw ValidationException::withMessages(['jurnal' => 'Jurnal transfer gagal dibuat. Periksa akun kas/bank.']);
            }

            return $transfer->fresh(['dariAkun', 'keAkun', 'creator']);
        });
    }

    public function nomorTransfer(string $tanggal): string
    {
        $tgl = Carbon::parse($tanggal);
        $format = trim((string) Pengaturan::get('kas_format_nomor_transfer', 'TRF-{tahun}{bulan}-{urut}'));
        if ($format === '') {
            $format = 'TRF-{tahun}{bulan}-{urut}';
        }

        $pola = str_replace(
            ['{tahun}', '{bulan}', '{tanggal}'],
            [$tgl->format('Y'), $tgl->format('m'), $tgl->format('d')],
            $format,
        );
        $punyaUrut = str_contains($pola, '{urut}');
        $awalan = $punyaUrut ? str_replace('{urut}', '', $pola) : $pola.'-';

        $max = 0;
        foreach (CashTransfer::query()->where('nomor', 'like', $awalan.'%')->pluck('nomor') as $nomor) {
            $sisa = substr((string) $nomor, strlen($awalan));
            if (ctype_digit($sisa)) {
                $max = max($max, (int) $sisa);
            }
        }

        $next = $max + 1;
        do {
            $nomor = ($punyaUrut ? str_replace('{urut}', str_pad((string) $next, 4, '0', STR_PAD_LEFT), $pola) : $awalan.str_pad((string) $next, 4, '0', STR_PAD_LEFT));
            if (! CashTransfer::query()->where('nomor', $nomor)->exists()) {
                return $nomor;
            }
            $next++;
        } while (true);
    }

    /**
     * Buat rekonsiliasi bank. Selisih = saldo buku - saldo rekening bank.
     *
     * @param  array<string, mixed>  $data
     */
    public function buatRekonsiliasi(array $data, int $userId): BankReconciliation
    {
        $akun = $this->akunRekonsiliasi($data['account_id'] ?? null);
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $saldoBuku = array_key_exists('saldo_buku', $data) && $data['saldo_buku'] !== null && $data['saldo_buku'] !== ''
            ? round((float) $data['saldo_buku'], 2)
            : $this->akuntansi->saldoAkun($akun, $tanggal);
        $saldoBank = round((float) ($data['saldo_bank'] ?? 0), 2);
        $status = ($data['status'] ?? 'draf') === 'selesai' ? 'selesai' : 'draf';
        $tanggalKoran = ! empty($data['tanggal_rekening_koran'])
            ? Carbon::parse($data['tanggal_rekening_koran'])->toDateString()
            : null;

        $rek = BankReconciliation::create([
            'nomor' => $this->nomorRekonsiliasi($tanggal),
            'account_id' => $akun->id,
            'tanggal' => $tanggal,
            'tanggal_rekening_koran' => $tanggalKoran,
            'saldo_buku' => $saldoBuku,
            'saldo_bank' => $saldoBank,
            'selisih' => round($saldoBuku - $saldoBank, 2),
            'catatan' => blank($data['catatan'] ?? null) ? null : trim((string) $data['catatan']),
            'status' => $status,
            'created_by' => $userId,
            'diselesaikan_oleh' => $status === 'selesai' ? $userId : null,
            'diselesaikan_at' => $status === 'selesai' ? now() : null,
        ]);

        return $rek->fresh(['account', 'creator', 'penyelesai']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbaruiRekonsiliasi(BankReconciliation $rek, array $data, int $userId): BankReconciliation
    {
        $akunBaru = array_key_exists('account_id', $data) && $data['account_id'] !== null && $data['account_id'] !== ''
            ? $this->akunRekonsiliasi($data['account_id'])
            : $rek->account;
        $akunBerubah = $akunBaru->id !== $rek->account_id;

        $tanggalBaru = array_key_exists('tanggal', $data) && ! empty($data['tanggal'])
            ? Carbon::parse($data['tanggal'])->toDateString()
            : $rek->tanggal->toDateString();
        $tanggalBerubah = $tanggalBaru !== $rek->tanggal->toDateString();

        if (array_key_exists('saldo_buku', $data) && $data['saldo_buku'] !== null && $data['saldo_buku'] !== '') {
            $saldoBuku = round((float) $data['saldo_buku'], 2);
        } elseif ($akunBerubah || $tanggalBerubah) {
            $saldoBuku = $this->akuntansi->saldoAkun($akunBaru, $tanggalBaru);
        } else {
            $saldoBuku = round((float) $rek->saldo_buku, 2);
        }

        $saldoBank = array_key_exists('saldo_bank', $data) && $data['saldo_bank'] !== null && $data['saldo_bank'] !== ''
            ? round((float) $data['saldo_bank'], 2)
            : round((float) $rek->saldo_bank, 2);

        $status = array_key_exists('status', $data) && $data['status'] !== null
            ? ($data['status'] === 'selesai' ? 'selesai' : 'draf')
            : $rek->status;

        $tanggalKoran = array_key_exists('tanggal_rekening_koran', $data)
            ? (! empty($data['tanggal_rekening_koran']) ? Carbon::parse($data['tanggal_rekening_koran'])->toDateString() : null)
            : ($rek->tanggal_rekening_koran?->toDateString());

        $catatan = array_key_exists('catatan', $data)
            ? (blank($data['catatan']) ? null : trim((string) $data['catatan']))
            : $rek->catatan;

        $selesai = $status === 'selesai';

        $rek->update([
            'account_id' => $akunBaru->id,
            'tanggal' => $tanggalBaru,
            'tanggal_rekening_koran' => $tanggalKoran,
            'saldo_buku' => $saldoBuku,
            'saldo_bank' => $saldoBank,
            'selisih' => round($saldoBuku - $saldoBank, 2),
            'catatan' => $catatan,
            'status' => $status,
            'diselesaikan_oleh' => $selesai ? ($rek->diselesaikan_oleh ?: $userId) : null,
            'diselesaikan_at' => $selesai ? ($rek->diselesaikan_at ?: now()) : null,
        ]);

        return $rek->fresh(['account', 'creator', 'penyelesai']);
    }

    public function selesaikanRekonsiliasi(BankReconciliation $rek, int $userId): BankReconciliation
    {
        $rek->update([
            'status' => 'selesai',
            'diselesaikan_oleh' => $userId,
            'diselesaikan_at' => now(),
        ]);

        return $rek->fresh(['account', 'creator', 'penyelesai']);
    }

    protected function akunRekonsiliasi(mixed $accountId): Account
    {
        $akun = Account::query()->find($accountId);
        if (! $akun || ! $akun->is_kas) {
            throw ValidationException::withMessages(['account_id' => 'Pilih akun kas/bank yang valid.']);
        }
        if (! $akun->is_active) {
            throw ValidationException::withMessages(['account_id' => 'Akun kas/bank tidak aktif.']);
        }

        return $akun;
    }

    public function nomorRekonsiliasi(string $tanggal): string
    {
        $awalan = 'REK-'.Carbon::parse($tanggal)->format('Ym').'-';
        $max = 0;
        foreach (BankReconciliation::query()->where('nomor', 'like', $awalan.'%')->pluck('nomor') as $nomor) {
            $sisa = substr((string) $nomor, strlen($awalan));
            if (ctype_digit($sisa)) {
                $max = max($max, (int) $sisa);
            }
        }

        return $awalan.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Laporan arus kas sederhana berdasarkan pergerakan akun kas/bank.
     *
     * @return array<string, mixed>
     */
    public function laporanArusKas(string $dari, string $sampai): array
    {
        $akunIds = Account::query()->where('is_kas', true)->pluck('id')->all();

        $awal = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->whereIn('jl.account_id', $akunIds)
            ->whereDate('j.tanggal', '<', $dari)
            ->selectRaw('COALESCE(SUM(jl.debit), 0) AS debit, COALESCE(SUM(jl.kredit), 0) AS kredit')
            ->first();
        $kasAwal = round((float) ($awal->debit ?? 0) - (float) ($awal->kredit ?? 0), 2);

        $journals = Journal::query()
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->whereHas('lines', fn ($q) => $q->whereIn('account_id', $akunIds))
            ->with(['lines' => fn ($q) => $q->whereIn('account_id', $akunIds)])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $penerimaan = [];
        $pengeluaran = [];
        $totalPenerimaan = 0.0;
        $totalPengeluaran = 0.0;
        $jumlahPenerimaan = 0;
        $jumlahPengeluaran = 0;
        $rincian = [];

        foreach ($journals as $jurnal) {
            $net = round((float) $jurnal->lines->sum(fn ($l) => (float) $l->debit - (float) $l->kredit), 2);
            if (abs($net) < 0.005) {
                continue;
            }

            $label = $jurnal->sumberLabel();
            $rincian[] = [
                'journal' => $jurnal,
                'jenis' => $net > 0 ? 'penerimaan' : 'pengeluaran',
                'jumlah' => abs($net),
            ];

            if ($net > 0) {
                $penerimaan[$label] ??= ['label' => $label, 'jumlah' => 0.0, 'jumlah_transaksi' => 0];
                $penerimaan[$label]['jumlah'] += $net;
                $penerimaan[$label]['jumlah_transaksi']++;
                $totalPenerimaan += $net;
                $jumlahPenerimaan++;
            } else {
                $pengeluaran[$label] ??= ['label' => $label, 'jumlah' => 0.0, 'jumlah_transaksi' => 0];
                $pengeluaran[$label]['jumlah'] += abs($net);
                $pengeluaran[$label]['jumlah_transaksi']++;
                $totalPengeluaran += abs($net);
                $jumlahPengeluaran++;
            }
        }

        $totalPenerimaan = round($totalPenerimaan, 2);
        $totalPengeluaran = round($totalPengeluaran, 2);

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'kas_awal' => $kasAwal,
            'total_penerimaan' => $totalPenerimaan,
            'total_pengeluaran' => $totalPengeluaran,
            'kas_akhir' => round($kasAwal + $totalPenerimaan - $totalPengeluaran, 2),
            'kelompok_penerimaan' => array_values(array_map(function ($row) {
                $row['jumlah'] = round($row['jumlah'], 2);

                return $row;
            }, $penerimaan)),
            'kelompok_pengeluaran' => array_values(array_map(function ($row) {
                $row['jumlah'] = round($row['jumlah'], 2);

                return $row;
            }, $pengeluaran)),
            'jumlah_transaksi_penerimaan' => $jumlahPenerimaan,
            'jumlah_transaksi_pengeluaran' => $jumlahPengeluaran,
            'rincian' => $rincian,
        ];
    }

    /**
     * Ringkasan kas untuk halaman Buku Kas & Bank.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(?string $tanggal = null): array
    {
        $hari = $tanggal ? Carbon::parse($tanggal)->toDateString() : now()->toDateString();
        $akunList = $this->daftarAkun(false, false);
        $saldoPerAkun = [];
        $totalSaldo = 0.0;

        foreach ($akunList as $akun) {
            $saldo = $this->akuntansi->saldoAkun($akun, $hari);
            $totalSaldo += $saldo;
            $saldoPerAkun[] = [
                'akun' => $akun,
                'saldo' => $saldo,
                'pengaturan' => $akun->cashSetting ?? $this->pastikanPengaturan($akun),
            ];
        }

        $hariIni = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->join('accounts as a', 'a.id', '=', 'jl.account_id')
            ->where('a.is_kas', true)
            ->whereDate('j.tanggal', $hari)
            ->selectRaw('COALESCE(SUM(jl.debit), 0) AS debit, COALESCE(SUM(jl.kredit), 0) AS kredit')
            ->first();

        $debit = round((float) ($hariIni->debit ?? 0), 2);
        $kredit = round((float) ($hariIni->kredit ?? 0), 2);
        $pending = BankReconciliation::query()
            ->with('account')
            ->where('status', 'draf')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return [
            'tanggal' => $hari,
            'total_saldo' => round($totalSaldo, 2),
            'saldo_per_akun' => $saldoPerAkun,
            'mutasi_debit' => $debit,
            'mutasi_kredit' => $kredit,
            'mutasi_hari_ini' => [
                'debit' => $debit,
                'kredit' => $kredit,
                'net' => round($debit - $kredit, 2),
            ],
            'jumlah_rekonsiliasi_draf' => $pending->count(),
            'rekonsiliasi_terakhir' => $pending->first(),
            'rekonsiliasi_belum_selesai' => $pending->take(5),
        ];
    }
}
