<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Asset;
use App\Models\AssetDepreciation;
use App\Models\AssetMutation;
use App\Models\AssetTrip;
use App\Models\CashDeposit;
use App\Models\CashTransfer;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Loan;
use App\Models\LoanDisbursement;
use App\Models\LoanPayment;
use App\Models\Member;
use App\Models\MemberClosure;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\PeriodClosing;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SavingsTransaction;
use App\Models\ShuDistribution;
use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPayment;
use App\Support\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan akuntansi koperasi: bagan akun, jurnal otomatis dari transaksi
 * simpanan/pinjaman/unit usaha/aset, jurnal manual, jurnal balik, tutup buku,
 * laporan keuangan, dan perhitungan/pembagian SHU.
 */
class AccountingService
{
    public const KAS = '1-1101';

    public const BANK = '1-1102';

    public const PIUTANG_PINJAMAN = '1-1201';

    public const PIUTANG_BUNGA = '1-1202';

    public const PIUTANG_DENDA = '1-1203';

    public const PERSEDIAAN = '1-1301';

    public const ASET_TETAP = '1-1401';

    public const AKUM_PENYUSUTAN = '1-1402';

    public const SIMPANAN_POKOK = '2-1101';

    public const SIMPANAN_WAJIB = '2-1102';

    public const SIMPANAN_SUKARELA = '2-1103';

    public const UTANG_USAHA = '2-1201';

    public const UTANG_BANK = '2-1301';

    public const UTANG_GAJI = '2-1401';

    public const MODAL = '3-1001';

    public const CADANGAN = '3-1002';

    public const SHU_TIDAK_DIBAGI = '3-1003';

    public const SHU_TAHUN_BERJALAN = '3-1004';

    public const PENDAPATAN_BUNGA = '4-1101';

    public const PENDAPATAN_DENDA = '4-1102';

    public const PENDAPATAN_LAIN = '4-1201';

    public const PENDAPATAN_UNIT_USAHA = '4-1301';

    public const BEBAN_GAJI = '5-1101';

    public const BEBAN_TUNJANGAN = '5-1111';

    public const BEBAN_LISTRIK = '5-1102';

    public const BEBAN_TELEPON = '5-1103';

    public const BEBAN_ATK = '5-1104';

    public const BEBAN_TRANSPORT = '5-1105';

    public const BEBAN_PENYUSUTAN = '5-1106';

    public const BEBAN_BUNGA = '5-1107';

    public const BEBAN_LAIN = '5-1108';

    public const BEBAN_PERBAIKAN = '5-1109';

    public const HPP = '5-1201';

    /** @var array<string, Account|null> */
    protected array $cacheAkun = [];

    public function __construct(protected JournalNumberGenerator $nomor) {}

    /**
     * Bagan akun standar koperasi. Dipakai seeder dan tombol buat akun standar.
     *
     * @return array<int, array{kode: string, nama: string, jenis: string, saldo_normal: string, is_kas?: bool, keterangan?: string}>
     */
    public static function baganAkunStandar(): array
    {
        return [
            ['kode' => self::KAS, 'nama' => 'Kas', 'jenis' => 'aset', 'saldo_normal' => 'debit', 'is_kas' => true, 'keterangan' => 'Uang tunai di kantor koperasi'],
            ['kode' => self::BANK, 'nama' => 'Bank', 'jenis' => 'aset', 'saldo_normal' => 'debit', 'is_kas' => true, 'keterangan' => 'Rekening bank koperasi'],
            ['kode' => self::PIUTANG_PINJAMAN, 'nama' => 'Piutang Pinjaman', 'jenis' => 'aset', 'saldo_normal' => 'debit', 'keterangan' => 'Sisa pokok pinjaman anggota'],
            ['kode' => self::PIUTANG_BUNGA, 'nama' => 'Piutang Bunga Pinjaman', 'jenis' => 'aset', 'saldo_normal' => 'debit'],
            ['kode' => self::PIUTANG_DENDA, 'nama' => 'Piutang Denda Keterlambatan', 'jenis' => 'aset', 'saldo_normal' => 'debit'],
            ['kode' => self::PERSEDIAAN, 'nama' => 'Persediaan Barang Unit Usaha', 'jenis' => 'aset', 'saldo_normal' => 'debit', 'keterangan' => 'Stok barang dagangan unit usaha'],
            ['kode' => self::ASET_TETAP, 'nama' => 'Aset Tetap & Inventaris', 'jenis' => 'aset', 'saldo_normal' => 'debit', 'keterangan' => 'Peralatan, kendaraan, bangunan'],
            ['kode' => self::AKUM_PENYUSUTAN, 'nama' => 'Akumulasi Penyusutan Aset Tetap', 'jenis' => 'aset', 'saldo_normal' => 'kredit'],
            ['kode' => self::SIMPANAN_POKOK, 'nama' => 'Simpanan Pokok', 'jenis' => 'kewajiban', 'saldo_normal' => 'kredit'],
            ['kode' => self::SIMPANAN_WAJIB, 'nama' => 'Simpanan Wajib', 'jenis' => 'kewajiban', 'saldo_normal' => 'kredit'],
            ['kode' => self::SIMPANAN_SUKARELA, 'nama' => 'Simpanan Sukarela', 'jenis' => 'kewajiban', 'saldo_normal' => 'kredit'],
            ['kode' => self::UTANG_USAHA, 'nama' => 'Utang Usaha', 'jenis' => 'kewajiban', 'saldo_normal' => 'kredit'],
            ['kode' => self::UTANG_BANK, 'nama' => 'Utang Bank', 'jenis' => 'kewajiban', 'saldo_normal' => 'kredit'],
            ['kode' => self::UTANG_GAJI, 'nama' => 'Utang Gaji & Honor', 'jenis' => 'kewajiban', 'saldo_normal' => 'kredit', 'keterangan' => 'Gaji dan tunjangan yang sudah final tetapi belum dibayar'],
            ['kode' => self::MODAL, 'nama' => 'Modal Awal & Penyertaan', 'jenis' => 'ekuitas', 'saldo_normal' => 'kredit'],
            ['kode' => self::CADANGAN, 'nama' => 'Cadangan', 'jenis' => 'ekuitas', 'saldo_normal' => 'kredit'],
            ['kode' => self::SHU_TIDAK_DIBAGI, 'nama' => 'SHU Tidak Dibagi', 'jenis' => 'ekuitas', 'saldo_normal' => 'kredit'],
            ['kode' => self::SHU_TAHUN_BERJALAN, 'nama' => 'SHU Tahun Berjalan', 'jenis' => 'ekuitas', 'saldo_normal' => 'kredit'],
            ['kode' => self::PENDAPATAN_BUNGA, 'nama' => 'Pendapatan Bunga Pinjaman', 'jenis' => 'pendapatan', 'saldo_normal' => 'kredit'],
            ['kode' => self::PENDAPATAN_DENDA, 'nama' => 'Pendapatan Denda Keterlambatan', 'jenis' => 'pendapatan', 'saldo_normal' => 'kredit'],
            ['kode' => self::PENDAPATAN_LAIN, 'nama' => 'Pendapatan Lain-lain', 'jenis' => 'pendapatan', 'saldo_normal' => 'kredit'],
            ['kode' => self::PENDAPATAN_UNIT_USAHA, 'nama' => 'Pendapatan Unit Usaha', 'jenis' => 'pendapatan', 'saldo_normal' => 'kredit'],
            ['kode' => self::BEBAN_GAJI, 'nama' => 'Beban Gaji & Honor', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_TUNJANGAN, 'nama' => 'Beban Tunjangan Pegawai', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_LISTRIK, 'nama' => 'Beban Listrik & Air', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_TELEPON, 'nama' => 'Beban Telepon & Internet', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_ATK, 'nama' => 'Beban ATK & Cetak', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_TRANSPORT, 'nama' => 'Beban Transport & Perjalanan', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_PENYUSUTAN, 'nama' => 'Beban Penyusutan Aset Tetap', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_BUNGA, 'nama' => 'Beban Bunga Pinjaman', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::BEBAN_PERBAIKAN, 'nama' => 'Beban Perbaikan & Pemeliharaan', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
            ['kode' => self::HPP, 'nama' => 'Harga Pokok Penjualan (HPP)', 'jenis' => 'beban', 'saldo_normal' => 'debit', 'keterangan' => 'Nilai harga modal barang unit usaha yang terjual'],
            ['kode' => self::BEBAN_LAIN, 'nama' => 'Beban Lain-lain', 'jenis' => 'beban', 'saldo_normal' => 'debit'],
        ];
    }

    public function akun(string $kode): ?Account
    {
        if (! array_key_exists($kode, $this->cacheAkun)) {
            $this->cacheAkun[$kode] = Account::query()->where('kode', $kode)->first();
        }

        return $this->cacheAkun[$kode];
    }

    public function lupakanCache(): void
    {
        $this->cacheAkun = [];
    }

    /**
     * Ambil akun dari bagan akun; bila belum ada, buat otomatis dari bagan standar.
     */
    public function pastikanAkun(string $kode): ?Account
    {
        $akun = $this->akun($kode);
        if ($akun) {
            if (Account::query()->whereKey($akun->getKey())->where('kode', $kode)->exists()) {
                return $akun;
            }
            unset($this->cacheAkun[$kode]);
        }

        $definisi = collect(self::baganAkunStandar())->firstWhere('kode', $kode);
        if (! $definisi) {
            return null;
        }

        $akun = Account::updateOrCreate(
            ['kode' => $kode],
            [
                'nama' => $definisi['nama'],
                'jenis' => $definisi['jenis'],
                'saldo_normal' => $definisi['saldo_normal'],
                'is_kas' => (bool) ($definisi['is_kas'] ?? false),
                'is_active' => true,
                'keterangan' => $definisi['keterangan'] ?? null,
            ],
        );
        $this->cacheAkun[$kode] = $akun;

        return $akun;
    }

    /**
     * Periode tutup buku yang mencakup tanggal tersebut, bila ada.
     */
    public function periodeTerkunci(string $tanggal): ?PeriodClosing
    {
        $tgl = Carbon::parse($tanggal)->toDateString();

        return PeriodClosing::query()
            ->whereDate('tanggal_mulai', '<=', $tgl)
            ->whereDate('tanggal_selesai', '>=', $tgl)
            ->orderByDesc('tahun')
            ->first();
    }

    public function pastikanPeriodeTerbuka(string $tanggal, string $konteks = 'Transaksi'): void
    {
        $closing = $this->periodeTerkunci($tanggal);
        if ($closing) {
            throw ValidationException::withMessages([
                'tanggal' => $konteks.' bertanggal '.tanggal_indo($tanggal).' berada di periode tutup buku tahun '.$closing->tahun.'. Periode itu sudah dikunci dan tidak dapat diubah.',
            ]);
        }
    }

    /**
     * Catat satu jurnal umum seimbang.
     *
     * @param  array{tanggal: string, sumber?: string, referensi?: string|null, referensi_type?: string|null, referensi_id?: int|null, jurnal_asal_id?: int|null, keterangan?: string|null, created_by?: int|null}  $data
     * @param  array<int, array{kode?: string|null, account_id?: int|null, debit?: float|int|string|null, kredit?: float|int|string|null, keterangan?: string|null}>  $baris
     */
    public function catat(array $data, array $baris, bool $wajib = false): ?Journal
    {
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $bersih = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ($baris as $row) {
            $debit = round((float) ($row['debit'] ?? 0), 2);
            $kredit = round((float) ($row['kredit'] ?? 0), 2);
            if ($debit <= 0 && $kredit <= 0) {
                continue;
            }

            $akun = null;
            if (! empty($row['account_id'])) {
                $akun = Account::query()->find($row['account_id']);
            } elseif (! empty($row['kode'])) {
                $akun = $this->akun((string) $row['kode']);
            }

            if (! $akun) {
                if ($wajib) {
                    throw ValidationException::withMessages([
                        'jurnal' => 'Akun '.(string) ($row['kode'] ?? $row['account_id'] ?? '-').' tidak ditemukan di bagan akun.',
                    ]);
                }

                return null;
            }

            $bersih[] = [
                'account_id' => $akun->id,
                'debit' => $debit,
                'kredit' => $kredit,
                'keterangan' => blank($row['keterangan'] ?? null) ? null : trim((string) $row['keterangan']),
            ];
            $totalDebit += $debit;
            $totalKredit += $kredit;
        }

        if (count($bersih) < 2 || $totalDebit <= 0) {
            if ($wajib) {
                throw ValidationException::withMessages(['jurnal' => 'Jurnal harus memiliki minimal dua baris akun dengan nilai debit dan kredit.']);
            }

            return null;
        }

        $totalDebit = round($totalDebit, 2);
        $totalKredit = round($totalKredit, 2);
        if (abs($totalDebit - $totalKredit) > 0.01) {
            throw ValidationException::withMessages([
                'jurnal' => 'Jurnal tidak seimbang: total debit '.rupiah($totalDebit).' harus sama dengan total kredit '.rupiah($totalKredit).'.',
            ]);
        }

        return DB::transaction(function () use ($data, $tanggal, $bersih) {
            $this->pastikanPeriodeTerbuka($tanggal, 'Jurnal');

            $journal = Journal::create([
                'nomor' => $this->nomor->berikutnya((int) substr($tanggal, 0, 4)),
                'tanggal' => $tanggal,
                'sumber' => (string) ($data['sumber'] ?? 'manual'),
                'referensi' => $data['referensi'] ?? null,
                'referensi_type' => $data['referensi_type'] ?? null,
                'referensi_id' => $data['referensi_id'] ?? null,
                'jurnal_asal_id' => $data['jurnal_asal_id'] ?? null,
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'created_by' => $data['created_by'] ?? null,
            ]);

            foreach ($bersih as $row) {
                $journal->lines()->create($row);
            }

            return $journal->load('lines');
        });
    }

    protected function jurnalOtomatis(string $tanggal, string $sumber, string $referensi, string $tipe, int $id, array $baris, string $keterangan, ?int $userId): ?Journal
    {
        $sudahAda = Journal::query()
            ->where('referensi_type', $tipe)
            ->where('referensi_id', $id)
            ->where('sumber', $sumber)
            ->exists();

        if ($sudahAda) {
            return null;
        }

        return $this->catat([
            'tanggal' => $tanggal,
            'sumber' => $sumber,
            'referensi' => $referensi,
            'referensi_type' => $tipe,
            'referensi_id' => $id,
            'keterangan' => $keterangan,
            'created_by' => $userId,
        ], $baris);
    }

    /**
     * Jurnal otomatis untuk transaksi simpanan (setoran atau penarikan).
     */
    public function dariSimpanan(SavingsTransaction $trx): ?Journal
    {
        if ($trx->status !== 'sah') {
            return null;
        }

        $akunSimpanan = match ($trx->jenis) {
            'pokok' => self::SIMPANAN_POKOK,
            'wajib' => self::SIMPANAN_WAJIB,
            default => self::SIMPANAN_SUKARELA,
        };

        $jumlah = round((float) $trx->jumlah, 2);
        $nama = $trx->member?->nama ?? 'Anggota';
        $keterangan = ($trx->jenis === 'penarikan' ? 'Penarikan' : 'Setoran').' '.strtolower($trx->jenisLabel()).' '.$nama.' ('.$trx->nomor_transaksi.')';

        if ($trx->jenis === 'penarikan') {
            $baris = [
                ['kode' => $akunSimpanan, 'debit' => $jumlah],
                ['kode' => self::KAS, 'kredit' => $jumlah],
            ];
        } else {
            $baris = [
                ['kode' => self::KAS, 'debit' => $jumlah],
                ['kode' => $akunSimpanan, 'kredit' => $jumlah],
            ];
        }

        return $this->jurnalOtomatis(
            $trx->tanggal->toDateString(), 'simpanan', $trx->nomor_transaksi,
            $trx->getMorphClass(), $trx->id, $baris, $keterangan, $trx->created_by
        );
    }

    /**
     * Jurnal balik untuk transaksi simpanan yang dibatalkan/dikoreksi.
     */
    public function balikSimpanan(SavingsTransaction $trx, string $alasan, ?int $userId = null): ?Journal
    {
        $asal = Journal::query()
            ->where('referensi_type', $trx->getMorphClass())
            ->where('referensi_id', $trx->id)
            ->where('sumber', 'simpanan')
            ->first();

        if (! $asal) {
            return null;
        }

        return $this->balikJurnal($asal, 'Pembatalan/koreksi '.$trx->nomor_transaksi.': '.$alasan, $userId, null, 'balik', false);
    }

    /**
     * Jurnal otomatis pencairan pinjaman (pokok pinjaman menjadi piutang).
     */
    public function dariPencairanPinjaman(Loan $loan): ?Journal
    {
        $pokok = round((float) $loan->pokok, 2);
        $tanggal = $loan->tanggal_mulai ?? $loan->tanggal_akad;

        return $this->jurnalOtomatis(
            Carbon::parse($tanggal)->toDateString(), 'pinjaman', $loan->nomor_pinjaman,
            $loan->getMorphClass(), $loan->id,
            [
                ['kode' => self::PIUTANG_PINJAMAN, 'debit' => $pokok],
                ['kode' => self::KAS, 'kredit' => $pokok],
            ],
            'Pencairan pinjaman '.$loan->nomor_pinjaman.' untuk '.($loan->member?->nama ?? 'Anggota'),
            $loan->disetujui_oleh ?? $loan->created_by
        );
    }

    /**
     * Jurnal otomatis pencairan pinjaman bertahap per surat pencairan (CR).
     */
    public function dariPencairanBertahap(LoanDisbursement $disbursement): ?Journal
    {
        $disbursement->loadMissing('loan.member');
        $loan = $disbursement->loan;
        $jumlah = round((float) $disbursement->jumlah, 2);
        if (! $loan || $jumlah <= 0) {
            return null;
        }

        $akunKas = $disbursement->metode === 'transfer' ? self::BANK : self::KAS;

        return $this->jurnalOtomatis(
            Carbon::parse($disbursement->tanggal)->toDateString(), 'pinjaman', $disbursement->nomor,
            $disbursement->getMorphClass(), $disbursement->id,
            [
                ['kode' => self::PIUTANG_PINJAMAN, 'debit' => $jumlah],
                ['kode' => $akunKas, 'kredit' => $jumlah],
            ],
            'Pencairan pinjaman '.$loan->nomor_pinjaman.' '.$disbursement->nomor.' untuk '.($loan->member?->nama ?? 'Anggota'),
            $disbursement->created_by ?? $loan->disetujui_oleh ?? $loan->created_by
        );
    }

    /**
     * Jurnal otomatis penutupan simpanan anggota (debit seluruh simpanan, kredit kas/bank
     * dan pendapatan lain untuk potongan bila ada).
     */
    public function dariPenutupanSimpanan(MemberClosure $closure): ?Journal
    {
        $closure->loadMissing('member');
        $totalSimpanan = round((float) $closure->total_simpanan, 2);
        if ($totalSimpanan <= 0) {
            return null;
        }

        $rincian = $closure->rincian_simpanan ?? [];
        $baris = [];
        foreach (['pokok' => self::SIMPANAN_POKOK, 'wajib' => self::SIMPANAN_WAJIB, 'sukarela' => self::SIMPANAN_SUKARELA] as $kunci => $kode) {
            $nilai = round((float) ($rincian[$kunci] ?? 0), 2);
            if ($nilai > 0) {
                $baris[] = ['kode' => $kode, 'debit' => $nilai];
            }
        }

        $dikembalikan = round((float) $closure->total_dikembalikan, 2);
        $potongan = round((float) $closure->total_potongan, 2);
        $akunKas = $closure->metode === 'transfer' ? self::BANK : self::KAS;

        if ($dikembalikan > 0) {
            $baris[] = ['kode' => $akunKas, 'kredit' => $dikembalikan];
        }
        if ($potongan > 0) {
            $baris[] = ['kode' => self::PENDAPATAN_LAIN, 'kredit' => $potongan];
        }

        return $this->jurnalOtomatis(
            Carbon::parse($closure->tanggal)->toDateString(), 'penutupan_simpanan', $closure->nomor_penutupan,
            $closure->getMorphClass(), $closure->id, $baris,
            'Penutupan simpanan '.($closure->member?->nama ?? 'Anggota').' ('.$closure->nomor_penutupan.')',
            $closure->created_by
        );
    }

    /**
     * Jurnal otomatis pembayaran angsuran/pelunasan pinjaman (pokok, bunga, denda).
     */
    public function dariPembayaranPinjaman(LoanPayment $payment): ?Journal
    {
        if ($payment->status !== 'sah') {
            return null;
        }

        $pokok = round((float) $payment->pokok_dibayar, 2);
        $bunga = round((float) $payment->bunga_dibayar, 2);
        $denda = round((float) $payment->denda_dibayar, 2);
        $total = round($pokok + $bunga + $denda, 2);
        if ($total <= 0) {
            return null;
        }

        $baris = [['kode' => self::KAS, 'debit' => $total]];
        if ($pokok > 0) {
            $baris[] = ['kode' => self::PIUTANG_PINJAMAN, 'kredit' => $pokok];
        }
        if ($bunga > 0) {
            $baris[] = ['kode' => self::PENDAPATAN_BUNGA, 'kredit' => $bunga];
        }
        if ($denda > 0) {
            $baris[] = ['kode' => self::PENDAPATAN_DENDA, 'kredit' => $denda];
        }

        $loan = $payment->loan;

        return $this->jurnalOtomatis(
            $payment->tanggal_bayar->toDateString(), 'pembayaran_pinjaman', $payment->nomor_kwitansi,
            $payment->getMorphClass(), $payment->id, $baris,
            $payment->jenisLabel().' '.$payment->nomor_kwitansi.' ('.($loan?->nomor_pinjaman ?? '-').', '.($loan?->member?->nama ?? 'Anggota').')',
            $payment->created_by
        );
    }

    public function balikPembayaranPinjaman(LoanPayment $payment, string $alasan, ?int $userId = null): ?Journal
    {
        $asal = Journal::query()
            ->where('referensi_type', $payment->getMorphClass())
            ->where('referensi_id', $payment->id)
            ->where('sumber', 'pembayaran_pinjaman')
            ->first();

        if (! $asal) {
            return null;
        }

        return $this->balikJurnal($asal, 'Pembatalan pembayaran '.$payment->nomor_kwitansi.': '.$alasan, $userId, null, 'balik', false);
    }

    /**
     * Buat jurnal balik (debit dan kredit ditukar) dari jurnal asal.
     */
    public function balikJurnal(Journal $asal, string $alasan, ?int $userId = null, ?string $tanggal = null, string $sumber = 'balik', bool $wajib = true): ?Journal
    {
        $asal->loadMissing('lines');

        if (Journal::query()->where('jurnal_asal_id', $asal->id)->exists()) {
            throw ValidationException::withMessages(['jurnal' => 'Jurnal '.$asal->nomor.' sudah pernah dibalik sebelumnya.']);
        }

        $baris = $asal->lines->map(fn (JournalLine $l) => [
            'account_id' => $l->account_id,
            'debit' => (float) $l->kredit,
            'kredit' => (float) $l->debit,
            'keterangan' => $l->keterangan,
        ])->all();

        $tanggalPakai = $tanggal ? Carbon::parse($tanggal)->toDateString() : now()->toDateString();

        return $this->catat([
            'tanggal' => $tanggalPakai,
            'sumber' => $sumber,
            'referensi' => $asal->referensi,
            'referensi_type' => $asal->referensi_type,
            'referensi_id' => $asal->referensi_id,
            'jurnal_asal_id' => $asal->id,
            'keterangan' => 'Balik '.$asal->nomor.': '.$alasan,
            'created_by' => $userId,
        ], $baris, $wajib);
    }

    /**
     * Input kas masuk/keluar sederhana (oleh kasir/bendahara) lewat jurnal manual.
     *
     * @param  array{tanggal: string, jenis: string, akun_kas_id: int|string, akun_lawan_id: int|string, jumlah: int|float|string, keterangan: string}  $data
     */
    public function inputKas(array $data, int $userId): Journal
    {
        $jenis = (string) $data['jenis'];
        if (! in_array($jenis, ['masuk', 'keluar'], true)) {
            throw ValidationException::withMessages(['jenis' => 'Jenis kas harus masuk atau keluar.']);
        }

        $akunKas = Account::query()->find($data['akun_kas_id'] ?? null);
        $akunLawan = Account::query()->find($data['akun_lawan_id'] ?? null);

        if (! $akunKas || ! $akunKas->is_kas || ! $akunKas->is_active) {
            throw ValidationException::withMessages(['akun_kas_id' => 'Pilih akun kas atau bank yang aktif.']);
        }
        if (! $akunLawan || ! $akunLawan->is_active) {
            throw ValidationException::withMessages(['akun_lawan_id' => 'Pilih akun lawan yang aktif.']);
        }
        if ($akunLawan->id === $akunKas->id) {
            throw ValidationException::withMessages(['akun_lawan_id' => 'Akun lawan tidak boleh sama dengan akun kas/bank.']);
        }

        $jumlah = round((float) ($data['jumlah'] ?? 0), 2);
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah harus lebih dari Rp 0.']);
        }

        $keterangan = trim((string) ($data['keterangan'] ?? ''));
        if ($keterangan === '') {
            throw ValidationException::withMessages(['keterangan' => 'Keterangan wajib diisi.']);
        }

        $baris = $jenis === 'masuk'
            ? [
                ['account_id' => $akunKas->id, 'debit' => $jumlah],
                ['account_id' => $akunLawan->id, 'kredit' => $jumlah],
            ]
            : [
                ['account_id' => $akunLawan->id, 'debit' => $jumlah],
                ['account_id' => $akunKas->id, 'kredit' => $jumlah],
            ];

        return $this->catat([
            'tanggal' => $data['tanggal'],
            'sumber' => 'kas',
            'keterangan' => ($jenis === 'masuk' ? 'Kas masuk: ' : 'Kas keluar: ').$keterangan,
            'created_by' => $userId,
        ], $baris, true);
    }

    /**
     * Jurnal umum manual multi-baris. Debit harus sama dengan kredit.
     *
     * @param  array{tanggal: string, keterangan: string, baris: array<int, array{account_id?: int|string|null, debit?: mixed, kredit?: mixed, keterangan?: string|null}>}  $data
     */
    public function jurnalManual(array $data, int $userId): Journal
    {
        $keterangan = trim((string) ($data['keterangan'] ?? ''));
        if ($keterangan === '') {
            throw ValidationException::withMessages(['keterangan' => 'Keterangan jurnal wajib diisi.']);
        }

        $baris = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ((array) ($data['baris'] ?? []) as $i => $row) {
            $debit = round((float) ($row['debit'] ?? 0), 2);
            $kredit = round((float) ($row['kredit'] ?? 0), 2);
            if ($debit <= 0 && $kredit <= 0) {
                continue;
            }
            if ($debit > 0 && $kredit > 0) {
                throw ValidationException::withMessages(['baris' => 'Baris ke-'.($i + 1).': isi debit atau kredit saja, tidak keduanya.']);
            }
            if (empty($row['account_id'])) {
                throw ValidationException::withMessages(['baris' => 'Baris ke-'.($i + 1).': pilih akun.']);
            }
            $akun = Account::query()->find($row['account_id']);
            if (! $akun || ! $akun->is_active) {
                throw ValidationException::withMessages(['baris' => 'Baris ke-'.($i + 1).': akun tidak ditemukan atau tidak aktif.']);
            }

            $baris[] = ['account_id' => $akun->id, 'debit' => $debit, 'kredit' => $kredit, 'keterangan' => $row['keterangan'] ?? null];
            $totalDebit += $debit;
            $totalKredit += $kredit;
        }

        if (count($baris) < 2) {
            throw ValidationException::withMessages(['baris' => 'Jurnal manual membutuhkan minimal dua baris akun.']);
        }
        if (abs($totalDebit - $totalKredit) > 0.01) {
            throw ValidationException::withMessages([
                'jurnal' => 'Jurnal tidak seimbang: total debit '.rupiah($totalDebit).' harus sama dengan total kredit '.rupiah($totalKredit).'.',
            ]);
        }

        return $this->catat([
            'tanggal' => $data['tanggal'],
            'sumber' => 'manual',
            'keterangan' => $keterangan,
            'created_by' => $userId,
        ], $baris, true);
    }

    /**
     * Catat saldo awal akun-akun neraca. Selisih otomatis dimasukkan ke akun Modal Awal.
     *
     * @param  array<int, array{account_id: int|string, debit?: mixed, kredit?: mixed}>  $saldo
     */
    public function simpanSaldoAwal(string $tanggal, array $saldo, ?int $userId = null, ?string $catatan = null): Journal
    {
        if (Journal::query()->where('sumber', 'saldo_awal')->exists()) {
            throw ValidationException::withMessages(['saldo' => 'Saldo awal sudah pernah dicatat. Gunakan jurnal umum untuk koreksi saldo awal.']);
        }

        $baris = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ($saldo as $row) {
            $debit = round((float) ($row['debit'] ?? 0), 2);
            $kredit = round((float) ($row['kredit'] ?? 0), 2);
            if ($debit <= 0 && $kredit <= 0) {
                continue;
            }
            if ($debit > 0 && $kredit > 0) {
                throw ValidationException::withMessages(['saldo' => 'Satu akun tidak boleh diisi debit dan kredit sekaligus.']);
            }
            $akun = Account::query()->find($row['account_id'] ?? null);
            if (! $akun || ! $akun->is_active) {
                throw ValidationException::withMessages(['saldo' => 'Akun saldo awal tidak ditemukan atau tidak aktif.']);
            }
            if (! $akun->adalahNeraca()) {
                throw ValidationException::withMessages(['saldo' => 'Saldo awal hanya untuk akun neraca (aset, kewajiban, ekuitas). Akun '.$akun->kode.' bukan akun neraca.']);
            }
            if ($akun->kode === self::MODAL) {
                continue; // Modal awal dihitung otomatis dari selisih.
            }

            $baris[] = ['account_id' => $akun->id, 'debit' => $debit, 'kredit' => $kredit];
            $totalDebit += $debit;
            $totalKredit += $kredit;
        }

        $selisih = round($totalDebit - $totalKredit, 2);
        $akunModal = $this->akun(self::MODAL);
        if (! $akunModal) {
            throw ValidationException::withMessages(['saldo' => 'Akun Modal Awal ('.$this->MODAL.') belum ada di bagan akun.']);
        }
        if (abs($selisih) > 0.001) {
            $baris[] = $selisih > 0
                ? ['account_id' => $akunModal->id, 'kredit' => $selisih]
                : ['account_id' => $akunModal->id, 'debit' => abs($selisih)];
            if ($selisih > 0) {
                $totalKredit += $selisih;
            } else {
                $totalDebit += abs($selisih);
            }
        }

        if (count($baris) < 2) {
            throw ValidationException::withMessages(['saldo' => 'Isi minimal satu akun saldo awal.']);
        }

        return $this->catat([
            'tanggal' => $tanggal,
            'sumber' => 'saldo_awal',
            'referensi' => 'SALDO-AWAL',
            'keterangan' => 'Saldo awal pembukuan'.(blank($catatan) ? '' : ': '.trim((string) $catatan)),
            'created_by' => $userId,
        ], $baris, true);
    }

    /**
     * Tutup buku periode: kunci periode dan pindahkan laba/rugi ke akun SHU.
     */
    public function tutupBuku(int $tahun, string $tanggalMulai, string $tanggalSelesai, ?string $catatan, int $userId): PeriodClosing
    {
        $mulai = Carbon::parse($tanggalMulai)->toDateString();
        $selesai = Carbon::parse($tanggalSelesai)->toDateString();

        if ($mulai > $selesai) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);
        }
        if ((int) substr($selesai, 0, 4) !== $tahun) {
            throw ValidationException::withMessages(['tahun' => 'Tahun tutup buku harus sama dengan tahun tanggal selesai periode.']);
        }
        if (PeriodClosing::query()->where('tahun', $tahun)->exists()) {
            throw ValidationException::withMessages(['tahun' => 'Tahun buku '.$tahun.' sudah ditutup sebelumnya.']);
        }
        $bentrok = PeriodClosing::query()
            ->whereDate('tanggal_mulai', '<=', $selesai)
            ->whereDate('tanggal_selesai', '>=', $mulai)
            ->exists();
        if ($bentrok) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Periode yang dipilih beririsan dengan periode tutup buku yang sudah ada.']);
        }

        $laba = $this->labaRugi($mulai, $selesai);
        $baris = [];

        foreach ($laba['pendapatan']['baris'] as $row) {
            if ($row['saldo'] > 0.005) {
                $baris[] = ['account_id' => $row['akun']->id, 'debit' => $row['saldo']];
            }
        }
        foreach ($laba['beban']['baris'] as $row) {
            if ($row['saldo'] > 0.005) {
                $baris[] = ['account_id' => $row['akun']->id, 'kredit' => $row['saldo']];
            }
        }

        $shu = round((float) $laba['laba'], 2);
        $jurnal = null;

        if ($baris !== []) {
            if (abs($shu) > 0.005) {
                $akunShu = $this->akun(self::SHU_TAHUN_BERJALAN);
                if (! $akunShu) {
                    throw ValidationException::withMessages(['jurnal' => 'Akun SHU Tahun Berjalan ('.$this->SHU_TAHUN_BERJALAN.') belum ada di bagan akun.']);
                }
                $baris[] = $shu > 0
                    ? ['account_id' => $akunShu->id, 'kredit' => $shu]
                    : ['account_id' => $akunShu->id, 'debit' => abs($shu)];
            }

            $jurnal = $this->catat([
                'tanggal' => $selesai,
                'sumber' => 'penutup',
                'referensi' => 'TUTUP-'.$tahun,
                'keterangan' => 'Jurnal penutup tahun buku '.$tahun.' — pemindahan laba/rugi ke SHU',
                'created_by' => $userId,
            ], $baris, true);
        }

        return PeriodClosing::create([
            'tahun' => $tahun,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'catatan' => blank($catatan) ? null : trim((string) $catatan),
            'jurnal_penutup_id' => $jurnal?->id,
            'ditutup_oleh' => $userId,
        ]);
    }

    /**
     * Mutasi debit/kredit per akun pada rentang tanggal (opsional tanpa jurnal penutup).
     *
     * @return array<int, array{debit: float, kredit: float}>
     */
    protected function mutasiPerAkun(?string $dari, ?string $sampai, bool $tanpaPenutup = false): array
    {
        $query = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit), 0) AS debit, COALESCE(SUM(jl.kredit), 0) AS kredit')
            ->groupBy('jl.account_id');

        if ($dari !== null) {
            $query->whereDate('j.tanggal', '>=', $dari);
        }
        if ($sampai !== null) {
            $query->whereDate('j.tanggal', '<=', $sampai);
        }
        if ($tanpaPenutup) {
            $query->where('j.sumber', '!=', 'penutup');
        }

        $hasil = [];
        foreach ($query->get() as $row) {
            $hasil[(int) $row->account_id] = [
                'debit' => round((float) $row->debit, 2),
                'kredit' => round((float) $row->kredit, 2),
            ];
        }

        return $hasil;
    }

    /**
     * @return array<int, array{debit: float, kredit: float}>
     */
    protected function saldoSebelum(string $tanggal): array
    {
        $query = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->whereDate('j.tanggal', '<', $tanggal)
            ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit), 0) AS debit, COALESCE(SUM(jl.kredit), 0) AS kredit')
            ->groupBy('jl.account_id');

        $hasil = [];
        foreach ($query->get() as $row) {
            $hasil[(int) $row->account_id] = [
                'debit' => round((float) $row->debit, 2),
                'kredit' => round((float) $row->kredit, 2),
            ];
        }

        return $hasil;
    }

    /**
     * Saldo akun pada tanggal tertentu (sisi normal positif).
     */
    public function saldoAkun(Account $akun, ?string $sampai = null): float
    {
        $query = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->where('jl.account_id', $akun->id);

        if ($sampai !== null) {
            $query->whereDate('j.tanggal', '<=', $sampai);
        }

        $row = $query->selectRaw('COALESCE(SUM(jl.debit), 0) AS debit, COALESCE(SUM(jl.kredit), 0) AS kredit')->first();
        $debit = (float) ($row->debit ?? 0);
        $kredit = (float) ($row->kredit ?? 0);

        return round($akun->saldo_normal === 'kredit' ? $kredit - $debit : $debit - $kredit, 2);
    }

    /**
     * Buku besar satu akun dengan saldo awal dan saldo berjalan.
     *
     * @return array{akun: Account, dari: string, sampai: string, saldo_awal: float, baris: Collection<int, JournalLine>, total_debit: float, total_kredit: float, saldo_akhir: float}
     */
    public function bukuBesar(Account $akun, string $dari, string $sampai): array
    {
        $sebelum = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->where('jl.account_id', $akun->id)
            ->whereDate('j.tanggal', '<', $dari)
            ->selectRaw('COALESCE(SUM(jl.debit), 0) AS debit, COALESCE(SUM(jl.kredit), 0) AS kredit')
            ->first();

        $normalKredit = $akun->saldo_normal === 'kredit';
        $saldo = $normalKredit
            ? (float) ($sebelum->kredit ?? 0) - (float) ($sebelum->debit ?? 0)
            : (float) ($sebelum->debit ?? 0) - (float) ($sebelum->kredit ?? 0);
        $saldoAwal = round($saldo, 2);

        $baris = JournalLine::query()
            ->with('journal')
            ->where('account_id', $akun->id)
            ->whereHas('journal', fn ($q) => $q->whereDate('tanggal', '>=', $dari)->whereDate('tanggal', '<=', $sampai))
            ->get()
            ->sortBy(fn (JournalLine $l) => sprintf('%s-%010d-%010d', $l->journal->tanggal->toDateString(), $l->journal_id, $l->id))
            ->values();

        $totalDebit = 0.0;
        $totalKredit = 0.0;
        foreach ($baris as $line) {
            $totalDebit += (float) $line->debit;
            $totalKredit += (float) $line->kredit;
            $saldo += $normalKredit ? ((float) $line->kredit - (float) $line->debit) : ((float) $line->debit - (float) $line->kredit);
            $line->setAttribute('saldo_berjalan', round($saldo, 2));
        }

        return [
            'akun' => $akun,
            'dari' => $dari,
            'sampai' => $sampai,
            'saldo_awal' => $saldoAwal,
            'baris' => $baris,
            'total_debit' => round($totalDebit, 2),
            'total_kredit' => round($totalKredit, 2),
            'saldo_akhir' => round($saldo, 2),
        ];
    }

    /**
     * Neraca saldo (trial balance): saldo awal, mutasi, saldo akhir per akun.
     *
     * @return array{baris: array<int, array>, total: array{awal_debit: float, awal_kredit: float, mutasi_debit: float, mutasi_kredit: float, akhir_debit: float, akhir_kredit: float}}
     */
    public function neracaSaldo(string $dari, string $sampai): array
    {
        $awal = $this->saldoSebelum($dari);
        $mutasi = $this->mutasiPerAkun($dari, $sampai);
        $akunList = Account::query()->orderBy('kode')->get();

        $baris = [];
        $total = ['awal_debit' => 0.0, 'awal_kredit' => 0.0, 'mutasi_debit' => 0.0, 'mutasi_kredit' => 0.0, 'akhir_debit' => 0.0, 'akhir_kredit' => 0.0];

        foreach ($akunList as $akun) {
            $a = $awal[$akun->id] ?? ['debit' => 0.0, 'kredit' => 0.0];
            $m = $mutasi[$akun->id] ?? ['debit' => 0.0, 'kredit' => 0.0];

            $saldoAwal = round($a['debit'] - $a['kredit'], 2);
            $saldoAkhir = round($saldoAwal + $m['debit'] - $m['kredit'], 2);

            if (abs($saldoAwal) < 0.005 && abs($m['debit']) < 0.005 && abs($m['kredit']) < 0.005 && abs($saldoAkhir) < 0.005) {
                continue;
            }

            $row = [
                'akun' => $akun,
                'awal_debit' => $saldoAwal > 0 ? $saldoAwal : 0.0,
                'awal_kredit' => $saldoAwal < 0 ? -$saldoAwal : 0.0,
                'mutasi_debit' => round($m['debit'], 2),
                'mutasi_kredit' => round($m['kredit'], 2),
                'akhir_debit' => $saldoAkhir > 0 ? $saldoAkhir : 0.0,
                'akhir_kredit' => $saldoAkhir < 0 ? -$saldoAkhir : 0.0,
            ];
            $baris[] = $row;

            foreach (['awal_debit', 'awal_kredit', 'mutasi_debit', 'mutasi_kredit', 'akhir_debit', 'akhir_kredit'] as $k) {
                $total[$k] += $row[$k];
            }
        }

        foreach ($total as $k => $v) {
            $total[$k] = round($v, 2);
        }

        return ['baris' => $baris, 'total' => $total];
    }

    /**
     * Laporan laba rugi periode. Jurnal penutup dikecualikan agar laporan tetap bermakna.
     *
     * @return array{pendapatan: array{baris: array<int, array>, total: float}, beban: array{baris: array<int, array>, total: float}, laba: float, status: string}
     */
    public function labaRugi(string $dari, string $sampai): array
    {
        $mutasi = $this->mutasiPerAkun($dari, $sampai, true);
        $akunList = Account::query()->whereIn('jenis', ['pendapatan', 'beban'])->orderBy('kode')->get();

        $pendapatan = [];
        $beban = [];
        $totalPendapatan = 0.0;
        $totalBeban = 0.0;

        foreach ($akunList as $akun) {
            $m = $mutasi[$akun->id] ?? ['debit' => 0.0, 'kredit' => 0.0];
            $saldo = $akun->jenis === 'pendapatan'
                ? round($m['kredit'] - $m['debit'], 2)
                : round($m['debit'] - $m['kredit'], 2);

            $row = ['akun' => $akun, 'mutasi_debit' => $m['debit'], 'mutasi_kredit' => $m['kredit'], 'saldo' => $saldo];

            if ($akun->jenis === 'pendapatan') {
                if (abs($m['debit']) < 0.005 && abs($m['kredit']) < 0.005) {
                    continue;
                }
                $pendapatan[] = $row;
                $totalPendapatan += $saldo;
            } else {
                if (abs($m['debit']) < 0.005 && abs($m['kredit']) < 0.005) {
                    continue;
                }
                $beban[] = $row;
                $totalBeban += $saldo;
            }
        }

        $laba = round($totalPendapatan - $totalBeban, 2);

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'pendapatan' => ['baris' => $pendapatan, 'total' => round($totalPendapatan, 2)],
            'beban' => ['baris' => $beban, 'total' => round($totalBeban, 2)],
            'laba' => $laba,
            'status' => $laba > 0.005 ? 'laba' : ($laba < -0.005 ? 'rugi' : 'seimbang'),
        ];
    }

    /**
     * Neraca (posisi keuangan) per tanggal tertentu.
     */
    public function neraca(string $sampai): array
    {
        $mutasi = $this->mutasiPerAkun(null, $sampai);
        $akunList = Account::query()->orderBy('kode')->get();

        $grup = ['aset' => [], 'kewajiban' => [], 'ekuitas' => []];
        $totalAset = 0.0;
        $totalKewajiban = 0.0;
        $totalEkuitas = 0.0;
        $shuBerjalan = 0.0;

        foreach ($akunList as $akun) {
            $m = $mutasi[$akun->id] ?? ['debit' => 0.0, 'kredit' => 0.0];
            $d = $m['debit'];
            $k = $m['kredit'];

            if ($akun->jenis === 'aset') {
                $saldo = round($d - $k, 2);
                if (abs($saldo) < 0.005) {
                    continue;
                }
                $grup['aset'][] = ['akun' => $akun, 'saldo' => $saldo];
                $totalAset += $saldo;
            } elseif ($akun->jenis === 'kewajiban') {
                $saldo = round($k - $d, 2);
                if (abs($saldo) < 0.005) {
                    continue;
                }
                $grup['kewajiban'][] = ['akun' => $akun, 'saldo' => $saldo];
                $totalKewajiban += $saldo;
            } elseif ($akun->jenis === 'ekuitas') {
                $saldo = round($k - $d, 2);
                if (abs($saldo) < 0.005) {
                    continue;
                }
                $grup['ekuitas'][] = ['akun' => $akun, 'saldo' => $saldo];
                $totalEkuitas += $saldo;
            } elseif ($akun->jenis === 'pendapatan') {
                $shuBerjalan += $k - $d;
            } elseif ($akun->jenis === 'beban') {
                $shuBerjalan -= $d - $k;
            }
        }

        $shuBerjalan = round($shuBerjalan, 2);
        $totalAset = round($totalAset, 2);
        $totalKewajiban = round($totalKewajiban, 2);
        $totalEkuitas = round($totalEkuitas, 2);
        $totalPasiva = round($totalKewajiban + $totalEkuitas + $shuBerjalan, 2);

        return [
            'sampai' => $sampai,
            'aset' => $grup['aset'],
            'kewajiban' => $grup['kewajiban'],
            'ekuitas' => $grup['ekuitas'],
            'shu_berjalan' => $shuBerjalan,
            'total_aset' => $totalAset,
            'total_kewajiban' => $totalKewajiban,
            'total_ekuitas' => $totalEkuitas,
            'total_pasiva' => $totalPasiva,
            'seimbang' => abs($totalAset - $totalPasiva) <= 0.01,
        ];
    }

    /**
     * Laporan perubahan ekuitas periode.
     */
    public function perubahanEkuitas(string $dari, string $sampai): array
    {
        $awalMap = $this->saldoSebelum($dari);
        $akunEkuitas = Account::query()->where('jenis', 'ekuitas')->orderBy('kode')->get();

        $baris = [];
        $totalAwal = 0.0;
        $totalMutasi = 0.0;

        // Mutasi ekuitas lain (di luar jurnal penutup) selama periode.
        $mutasiLain = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->join('accounts as a', 'a.id', '=', 'jl.account_id')
            ->where('a.jenis', 'ekuitas')
            ->where('j.sumber', '!=', 'penutup')
            ->whereDate('j.tanggal', '>=', $dari)
            ->whereDate('j.tanggal', '<=', $sampai)
            ->selectRaw('jl.account_id, COALESCE(SUM(jl.kredit), 0) AS kredit, COALESCE(SUM(jl.debit), 0) AS debit')
            ->groupBy('jl.account_id')
            ->get()
            ->keyBy('account_id');

        foreach ($akunEkuitas as $akun) {
            $a = $awalMap[$akun->id] ?? ['debit' => 0.0, 'kredit' => 0.0];
            $saldoAwal = round($a['kredit'] - $a['debit'], 2);
            $m = $mutasiLain[$akun->id] ?? null;
            $mutasi = $m ? round((float) $m->kredit - (float) $m->debit, 2) : 0.0;

            if (abs($saldoAwal) < 0.005 && abs($mutasi) < 0.005) {
                continue;
            }

            $baris[] = ['akun' => $akun, 'saldo_awal' => $saldoAwal, 'mutasi' => $mutasi];
            $totalAwal += $saldoAwal;
            $totalMutasi += $mutasi;
        }

        $laba = $this->labaRugi($dari, $sampai);
        $shuPeriode = (float) $laba['laba'];

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'baris' => $baris,
            'total_awal' => round($totalAwal, 2),
            'total_mutasi' => round($totalMutasi, 2),
            'shu_periode' => round($shuPeriode, 2),
            'ekuitas_akhir' => round($totalAwal + $totalMutasi + $shuPeriode, 2),
            'laba_rugi' => $laba,
        ];
    }

    /**
     * Buku kas harian: semua penerimaan/pengeluaran akun kas & bank dengan saldo berjalan.
     */
    public function bukuKas(?int $akunId, string $dari, string $sampai, string $q = ''): array
    {
        $akunKas = Account::query()->where('is_kas', true)->where('is_active', true)->orderBy('kode')->get();

        $query = JournalLine::query()
            ->with(['journal', 'account'])
            ->whereHas('account', function ($a) use ($akunId) {
                $a->where('is_kas', true)->when($akunId, fn ($x) => $x->where('id', $akunId));
            })
            ->whereHas('journal', fn ($j) => $j->whereDate('tanggal', '>=', $dari)->whereDate('tanggal', '<=', $sampai));

        $lines = $query->get()->sortBy(fn (JournalLine $l) => sprintf('%s-%010d-%010d', $l->journal->tanggal->toDateString(), $l->journal_id, $l->id))->values();

        $sebelum = DB::table('journal_lines as jl')
            ->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->join('accounts as a', 'a.id', '=', 'jl.account_id')
            ->where('a.is_kas', true)
            ->when($akunId, fn ($x) => $x->where('a.id', $akunId))
            ->whereDate('j.tanggal', '<', $dari)
            ->selectRaw('COALESCE(SUM(jl.debit), 0) AS debit, COALESCE(SUM(jl.kredit), 0) AS kredit')
            ->first();

        $saldo = round((float) ($sebelum->debit ?? 0) - (float) ($sebelum->kredit ?? 0), 2);
        $saldoAwal = $saldo;

        foreach ($lines as $line) {
            $saldo += (float) $line->debit - (float) $line->kredit;
            $line->setAttribute('saldo_berjalan', round($saldo, 2));
        }

        $tampil = $lines;
        if ($q !== '') {
            $cari = mb_strtolower($q);
            $tampil = $lines->filter(function (JournalLine $l) use ($cari) {
                $teks = mb_strtolower(implode(' ', [
                    $l->journal?->nomor ?? '',
                    $l->journal?->keterangan ?? '',
                    $l->journal?->referensi ?? '',
                    $l->account?->nama ?? '',
                    $l->keterangan ?? '',
                ]));

                return str_contains($teks, $cari);
            })->values();
        }

        return [
            'akun' => $akunKas,
            'akun_id' => $akunId,
            'dari' => $dari,
            'sampai' => $sampai,
            'q' => $q,
            'saldo_awal' => $saldoAwal,
            'baris' => $tampil,
            'total_masuk' => round((float) $tampil->sum('debit'), 2),
            'total_keluar' => round((float) $tampil->sum('kredit'), 2),
            'saldo_akhir' => round($saldo, 2),
        ];
    }

    /**
     * Ringkasan akuntansi untuk dasbor.
     *
     * @return array{kas: float, bank: float, total_kas_bank: float, laba_bulan_ini: float, shu_berjalan: float}
     */
    public function ringkasan(?string $tanggal = null): array
    {
        $hari = $tanggal ? Carbon::parse($tanggal)->toDateString() : now()->toDateString();
        $awalBulan = Carbon::parse($hari)->startOfMonth()->toDateString();
        $awalTahun = Carbon::parse($hari)->startOfYear()->toDateString();

        $akunKas = Account::query()->where('is_kas', true)->get();
        $kas = 0.0;
        $bank = 0.0;
        foreach ($akunKas as $a) {
            $saldo = $this->saldoAkun($a, $hari);
            if ($a->kode === self::BANK) {
                $bank += $saldo;
            } else {
                $kas += $saldo;
            }
        }

        $labaBulan = $this->labaRugi($awalBulan, $hari)['laba'] ?? 0.0;
        $labaTahun = $this->labaRugi($awalTahun, $hari)['laba'] ?? 0.0;
        $biayaPerjalanan = AssetTrip::query()
            ->where('status', 'selesai')
            ->whereDate('tanggal_keluar', '>=', $awalTahun)
            ->whereDate('tanggal_keluar', '<=', $hari)
            ->sum('biaya');

        return [
            'kas' => round($kas, 2),
            'bank' => round($bank, 2),
            'total_kas_bank' => round($kas + $bank, 2),
            'laba_bulan_ini' => round((float) $labaBulan, 2),
            'shu_berjalan' => round((float) $labaTahun, 2),
            'biaya_perjalanan' => round((float) $biayaPerjalanan, 2),
        ];
    }

    // ---------------------------------------------------------------------
    // Unit usaha
    // ---------------------------------------------------------------------

    /**
     * Ringkasan omzet, HPP, dan laba kotor penjualan unit usaha yang sah.
     *
     * @return array{omzet: float, hpp: float, laba_kotor: float, jumlah: int}
     */
    public function ringkasanPenjualan(?string $dari = null, ?string $sampai = null): array
    {
        $query = Sale::query()
            ->where('status', 'sah')
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai));

        $omzet = round((float) (clone $query)->sum('total'), 2);
        $hpp = round((float) (clone $query)->sum('total_hpp'), 2);

        return [
            'omzet' => $omzet,
            'hpp' => $hpp,
            'laba_kotor' => round($omzet - $hpp, 2),
            'jumlah' => (clone $query)->count(),
        ];
    }

    /**
     * Jurnal otomatis penjualan unit usaha: Kas bertambah, Pendapatan Unit Usaha bertambah.
     * Bila ada HPP barang terjual, dibuat jurnal kedua: HPP (debit) vs Persediaan (kredit).
     */
    public function dariPenjualan(Sale $sale): ?Journal
    {
        if ($sale->status !== 'sah') {
            return null;
        }
        $total = round((float) $sale->total, 2);
        if ($total <= 0) {
            return null;
        }

        $sale->loadMissing('unit');

        $jurnal = $this->jurnalOtomatis(
            $sale->tanggal->toDateString(), 'unit_usaha', $sale->nomor,
            $sale->getMorphClass(), $sale->id,
            [
                ['kode' => self::KAS, 'debit' => $total],
                ['kode' => self::PENDAPATAN_UNIT_USAHA, 'kredit' => $total],
            ],
            'Penjualan '.$sale->nomor.' di unit usaha '.($sale->unit?->nama ?? '-'),
            $sale->created_by
        );

        $hpp = round((float) $sale->total_hpp, 2);
        if ($hpp > 0) {
            $this->pastikanAkun(self::HPP);
            $this->pastikanAkun(self::PERSEDIAAN);
            $this->jurnalOtomatis(
                $sale->tanggal->toDateString(), 'hpp_penjualan', $sale->nomor,
                $sale->getMorphClass(), $sale->id,
                [
                    ['kode' => self::HPP, 'debit' => $hpp],
                    ['kode' => self::PERSEDIAAN, 'kredit' => $hpp],
                ],
                'Harga pokok penjualan '.$sale->nomor.' di unit usaha '.($sale->unit?->nama ?? '-'),
                $sale->created_by
            );
        }

        return $jurnal;
    }

    /**
     * Jurnal balik untuk penjualan yang di-void (membalik jurnal penjualan dan jurnal HPP).
     */
    public function balikPenjualan(Sale $sale, string $alasan, ?int $userId = null): ?Journal
    {
        $daftar = Journal::query()
            ->where('referensi_type', $sale->getMorphClass())
            ->where('referensi_id', $sale->id)
            ->whereIn('sumber', ['unit_usaha', 'hpp_penjualan'])
            ->whereNull('jurnal_asal_id')
            ->whereDoesntHave('jurnalBalik')
            ->orderBy('id')
            ->get();

        $pertama = null;
        foreach ($daftar as $asal) {
            $balik = $this->balikJurnal($asal, 'Void penjualan '.$sale->nomor.': '.$alasan, $userId, null, 'balik', false);
            $pertama ??= $balik;
        }

        return $pertama;
    }

    /**
     * Jurnal otomatis pembelian/persediaan unit usaha: Persediaan bertambah, Kas berkurang.
     */
    public function dariPembelian(Purchase $purchase): ?Journal
    {
        if ($purchase->status !== 'sah') {
            return null;
        }
        $total = round((float) $purchase->total, 2);
        if ($total <= 0) {
            return null;
        }

        $purchase->loadMissing('unit');

        return $this->jurnalOtomatis(
            $purchase->tanggal->toDateString(), 'unit_usaha', $purchase->nomor,
            $purchase->getMorphClass(), $purchase->id,
            [
                ['kode' => self::PERSEDIAAN, 'debit' => $total],
                ['kode' => self::KAS, 'kredit' => $total],
            ],
            'Pembelian barang unit usaha '.$purchase->nomor.' ('.($purchase->unit?->nama ?? '-').')',
            $purchase->created_by
        );
    }

    /**
     * Jurnal otomatis setoran kas unit usaha ke bank koperasi: Bank bertambah, Kas berkurang.
     */
    public function dariSetoran(CashDeposit $deposit): ?Journal
    {
        if ($deposit->status !== 'sah') {
            return null;
        }
        $jumlah = round((float) $deposit->jumlah, 2);
        if ($jumlah <= 0) {
            return null;
        }

        $deposit->loadMissing('unit');

        return $this->jurnalOtomatis(
            $deposit->tanggal->toDateString(), 'unit_usaha', $deposit->nomor,
            $deposit->getMorphClass(), $deposit->id,
            [
                ['kode' => self::BANK, 'debit' => $jumlah],
                ['kode' => self::KAS, 'kredit' => $jumlah],
            ],
            'Setoran kas unit usaha '.($deposit->unit?->nama ?? '-').' ('.$deposit->nomor.')',
            $deposit->created_by
        );
    }

    // ---------------------------------------------------------------------
    // Manajemen aset
    // ---------------------------------------------------------------------

    /**
     * Jurnal otomatis perolehan aset tetap: Aset Tetap bertambah, Kas berkurang.
     */
    public function dariPerolehanAset(Asset $asset): ?Journal
    {
        $harga = round((float) $asset->harga_perolehan, 2);
        if ($harga <= 0) {
            return null;
        }

        return $this->jurnalOtomatis(
            $asset->tanggal_perolehan->toDateString(), 'aset', $asset->kode,
            $asset->getMorphClass(), $asset->id,
            [
                ['kode' => self::ASET_TETAP, 'debit' => $harga],
                ['kode' => self::KAS, 'kredit' => $harga],
            ],
            'Perolehan aset tetap '.$asset->kode.' - '.$asset->nama,
            $asset->created_by
        );
    }

    /**
     * Jurnal otomatis penyusutan aset: Beban Penyusutan bertambah, Akumulasi Penyusutan bertambah.
     */
    public function dariPenyusutanAset(AssetDepreciation $dep): ?Journal
    {
        $beban = round((float) $dep->beban, 2);
        if ($beban <= 0) {
            return null;
        }

        $dep->loadMissing('asset');

        return $this->jurnalOtomatis(
            $dep->tanggal->toDateString(), 'aset', 'SNT-'.($dep->asset?->kode ?? $dep->asset_id).'-'.$dep->periode,
            $dep->getMorphClass(), $dep->id,
            [
                ['kode' => self::BEBAN_PENYUSUTAN, 'debit' => $beban],
                ['kode' => self::AKUM_PENYUSUTAN, 'kredit' => $beban],
            ],
            'Penyusutan aset '.($dep->asset?->kode ?? '-').' - '.($dep->asset?->nama ?? '-').' periode '.$dep->periode,
            $dep->created_by
        );
    }

    /**
     * Jurnal otomatis disposal aset: hapus harga perolehan & akumulasi penyusutan,
     * catat hasil penjualan (bila ada), dan selisih laba/rugi ke akun lain-lain.
     */
    public function dariDisposalAset(AssetMutation $mutation, Asset $asset, float $akumulasi): ?Journal
    {
        $harga = round((float) $asset->harga_perolehan, 2);
        if ($harga <= 0) {
            return null;
        }
        $akumulasi = round(max(0.0, $akumulasi), 2);
        $nilaiJual = round((float) ($mutation->nilai_jual ?? 0), 2);
        $nilaiBuku = round($harga - $akumulasi, 2);

        $baris = [];
        if ($akumulasi > 0) {
            $baris[] = ['kode' => self::AKUM_PENYUSUTAN, 'debit' => $akumulasi];
        }
        if ($nilaiJual > 0) {
            $baris[] = ['kode' => self::KAS, 'debit' => $nilaiJual];
        }
        $selisih = round($nilaiJual - $nilaiBuku, 2);
        if ($selisih > 0.005) {
            $baris[] = ['kode' => self::PENDAPATAN_LAIN, 'kredit' => $selisih];
        } elseif ($selisih < -0.005) {
            $baris[] = ['kode' => self::BEBAN_LAIN, 'debit' => abs($selisih)];
        }
        $baris[] = ['kode' => self::ASET_TETAP, 'kredit' => $harga];

        return $this->jurnalOtomatis(
            $mutation->tanggal->toDateString(), 'aset', 'DSP-'.$asset->kode,
            $mutation->getMorphClass(), $mutation->id,
            $baris,
            'Disposal aset '.$asset->kode.' - '.$asset->nama.($nilaiJual > 0 ? ' (dijual '.rupiah($nilaiJual).')' : ''),
            $mutation->created_by
        );
    }

    /**
     * Jurnal otomatis perbaikan aset: Beban Perbaikan bertambah, Kas berkurang.
     */
    public function dariPerbaikanAset(AssetMutation $mutation, Asset $asset): ?Journal
    {
        $biaya = round((float) ($mutation->biaya ?? 0), 2);
        if ($biaya <= 0) {
            return null;
        }

        return $this->jurnalOtomatis(
            $mutation->tanggal->toDateString(), 'aset', 'PRB-'.$asset->kode.'-'.$mutation->id,
            $mutation->getMorphClass(), $mutation->id,
            [
                ['kode' => self::BEBAN_PERBAIKAN, 'debit' => $biaya],
                ['kode' => self::KAS, 'kredit' => $biaya],
            ],
            'Perbaikan aset '.$asset->kode.' - '.$asset->nama,
            $mutation->created_by
        );
    }

    // ---------------------------------------------------------------------
    // UMKM (barang masuk dari pemasok UMKM dan pembayaran utangnya)
    // ---------------------------------------------------------------------

    /**
     * Jurnal otomatis barang masuk dari UMKM: Persediaan (debit) sebesar total,
     * Kas/Bank (kredit) untuk bayar langsung, dan Utang Usaha (kredit) untuk sisanya.
     */
    public function dariBarangMasuk(UmkmGoodsReceipt $receipt): ?Journal
    {
        $total = round((float) $receipt->total, 2);
        if ($total <= 0) {
            return null;
        }
        $bayar = round(min($total, max(0.0, (float) $receipt->bayar_langsung)), 2);
        $utang = round($total - $bayar, 2);
        $akunKas = $receipt->metode_bayar === 'transfer' ? self::BANK : self::KAS;

        $baris = [['kode' => self::PERSEDIAAN, 'debit' => $total]];
        if ($bayar > 0) {
            $baris[] = ['kode' => $akunKas, 'kredit' => $bayar];
        }
        if ($utang > 0.005) {
            $baris[] = ['kode' => self::UTANG_USAHA, 'kredit' => $utang];
        }

        $receipt->loadMissing('umkm');

        return $this->jurnalOtomatis(
            $receipt->tanggal->toDateString(), 'umkm', $receipt->nomor,
            $receipt->getMorphClass(), $receipt->id, $baris,
            'Barang masuk dari UMKM '.($receipt->umkm?->nama_umkm ?? '-').' ('.$receipt->nomor.')',
            $receipt->created_by
        );
    }

    /**
     * Jurnal otomatis pembayaran utang ke pemasok UMKM: Utang Usaha (debit), Kas/Bank (kredit).
     */
    public function dariPembayaranUmkm(UmkmPayment $payment): ?Journal
    {
        $jumlah = round((float) $payment->jumlah, 2);
        if ($jumlah <= 0) {
            return null;
        }
        $akunKas = $payment->metode === 'transfer' ? self::BANK : self::KAS;
        $payment->loadMissing(['receipt', 'umkm']);

        return $this->jurnalOtomatis(
            $payment->tanggal->toDateString(), 'umkm', $payment->nomor_kwitansi,
            $payment->getMorphClass(), $payment->id,
            [
                ['kode' => self::UTANG_USAHA, 'debit' => $jumlah],
                ['kode' => $akunKas, 'kredit' => $jumlah],
            ],
            'Pembayaran utang UMKM '.($payment->umkm?->nama_umkm ?? '-').' untuk barang masuk '.($payment->receipt?->nomor ?? '-').' ('.$payment->nomor_kwitansi.')',
            $payment->created_by
        );
    }

    /**
     * Jurnal otomatis biaya perjalanan kendaraan: Beban Transport & Perjalanan (debit),
     * Kas (kredit). Hanya dibuat sekali per perjalanan dan hanya bila perjalanan selesai
     * serta biaya lebih dari Rp 0.
     */
    public function dariBiayaPerjalanan(AssetTrip $trip): ?Journal
    {
        if ($trip->status !== 'selesai') {
            return null;
        }
        $biaya = round((float) $trip->biaya, 2);
        if ($biaya <= 0) {
            return null;
        }

        $this->pastikanAkun(self::BEBAN_TRANSPORT);
        $this->pastikanAkun(self::KAS);

        $trip->loadMissing('asset');

        return $this->jurnalOtomatis(
            $trip->tanggal_keluar->toDateString(), 'perjalanan', $trip->nomor,
            $trip->getMorphClass(), $trip->id,
            [
                ['kode' => self::BEBAN_TRANSPORT, 'debit' => $biaya],
                ['kode' => self::KAS, 'kredit' => $biaya],
            ],
            'Biaya perjalanan '.$trip->nomor.' - '.($trip->asset?->nama ?? 'Kendaraan').' tujuan '.$trip->tujuan,
            $trip->created_by
        );
    }

    // ---------------------------------------------------------------------
    // SHU
    // ---------------------------------------------------------------------

    /**
     * @return array<string, float>
     */
    public static function persenShuDefault(): array
    {
        return [
            'jasa_anggota' => 20,
            'jasa_modal' => 20,
            'cadangan' => 30,
            'pengurus' => 10,
            'pegawai' => 5,
            'pembangunan' => 5,
            'sosial' => 10,
        ];
    }

    /**
     * @return array<string, float>
     */
    public function persenShu(): array
    {
        $p = [];
        foreach (array_keys(self::persenShuDefault()) as $key) {
            $p[$key] = (float) Pengaturan::angka('shu_'.$key);
        }

        return $p;
    }

    /**
     * Hitung SHU satu tahun buku beserta pembagian per anggota.
     * Bila $simpan true, simpan sebagai draf (atau perbarui draf yang belum final).
     *
     * @return array<string, mixed>
     */
    public function hitungShu(int $tahun, bool $simpan = false, ?int $userId = null): array
    {
        $dari = $tahun.'-01-01';
        $sampai = $tahun.'-12-31';

        $laba = $this->labaRugi($dari, $sampai);
        $totalPendapatan = (float) $laba['pendapatan']['total'];
        $totalBeban = (float) $laba['beban']['total'];
        $totalShu = round($totalPendapatan - $totalBeban, 2);
        $persen = $this->persenShu();

        $dasar = max(0.0, $totalShu);
        $pool = [];
        foreach ($persen as $key => $nilai) {
            $pool[$key] = round($dasar * $nilai / 100, 2);
        }

        // Simpanan per anggota per akhir tahun.
        $simpananRows = DB::table('savings_transactions')
            ->where('status', 'sah')
            ->whereDate('tanggal', '<=', $sampai)
            ->selectRaw("member_id,
                COALESCE(SUM(CASE WHEN jenis = 'pokok' THEN jumlah ELSE 0 END), 0) AS pokok,
                COALESCE(SUM(CASE WHEN jenis = 'wajib' THEN jumlah ELSE 0 END), 0) AS wajib,
                COALESCE(SUM(CASE WHEN jenis = 'sukarela' THEN jumlah ELSE 0 END), 0) AS sukarela_masuk,
                COALESCE(SUM(CASE WHEN jenis = 'penarikan' THEN jumlah ELSE 0 END), 0) AS penarikan")
            ->groupBy('member_id')
            ->get()
            ->keyBy('member_id');

        // Penutupan simpanan mengurangi saldo tiap komponen simpanan anggota.
        $penutupanRows = DB::table('savings_transactions')
            ->where('status', 'sah')
            ->where('jenis', 'penutupan')
            ->whereDate('tanggal', '<=', $sampai)
            ->get(['member_id', 'rincian']);
        $penutupanPerAnggota = [];
        foreach ($penutupanRows as $barisTutup) {
            $rincianTutup = json_decode((string) $barisTutup->rincian, true) ?: [];
            $idAnggota = $barisTutup->member_id;
            $penutupanPerAnggota[$idAnggota] = [
                'pokok' => ($penutupanPerAnggota[$idAnggota]['pokok'] ?? 0) + (float) ($rincianTutup['pokok'] ?? 0),
                'wajib' => ($penutupanPerAnggota[$idAnggota]['wajib'] ?? 0) + (float) ($rincianTutup['wajib'] ?? 0),
                'sukarela' => ($penutupanPerAnggota[$idAnggota]['sukarela'] ?? 0) + (float) ($rincianTutup['sukarela'] ?? 0),
            ];
        }

        // Partisipasi anggota selama tahun buku: setoran simpanan + pembayaran pinjaman.
        $partisipasiSimpanan = DB::table('savings_transactions')
            ->where('status', 'sah')
            ->whereNotIn('jenis', ['penarikan', 'penutupan'])
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->selectRaw('member_id, COALESCE(SUM(jumlah), 0) AS total')
            ->groupBy('member_id')
            ->pluck('total', 'member_id');

        $partisipasiPinjaman = DB::table('loan_payments as p')
            ->join('loans as l', 'l.id', '=', 'p.loan_id')
            ->where('p.status', 'sah')
            ->whereDate('p.tanggal_bayar', '>=', $dari)
            ->whereDate('p.tanggal_bayar', '<=', $sampai)
            ->selectRaw('l.member_id, COALESCE(SUM(p.jumlah), 0) AS total')
            ->groupBy('l.member_id')
            ->pluck('total', 'member_id');

        $members = Member::query()->orderBy('nama')->get(['id', 'nama', 'nomor_anggota']);

        $rows = [];
        $totalSimpanan = 0.0;
        $totalPartisipasi = 0.0;

        foreach ($members as $m) {
            $s = $simpananRows[$m->id] ?? null;
            $tutup = $penutupanPerAnggota[$m->id] ?? [];
            $pokok = round(max(0, (float) ($s->pokok ?? 0) - (float) ($tutup['pokok'] ?? 0)), 2);
            $wajib = round(max(0, (float) ($s->wajib ?? 0) - (float) ($tutup['wajib'] ?? 0)), 2);
            $sukarela = round(max(0, (float) ($s->sukarela_masuk ?? 0) - (float) ($s->penarikan ?? 0) - (float) ($tutup['sukarela'] ?? 0)), 2);
            $totalSimpananAnggota = round($pokok + $wajib + $sukarela, 2);
            $partisipasi = round((float) ($partisipasiSimpanan[$m->id] ?? 0) + (float) ($partisipasiPinjaman[$m->id] ?? 0), 2);

            if (abs($totalSimpananAnggota) < 0.005 && abs($partisipasi) < 0.005) {
                continue;
            }

            $totalSimpanan += $totalSimpananAnggota;
            $totalPartisipasi += $partisipasi;

            $rows[] = [
                'member_id' => $m->id,
                'nama' => $m->nama,
                'nomor_anggota' => $m->nomor_anggota,
                'simpanan_pokok' => $pokok,
                'simpanan_wajib' => $wajib,
                'simpanan_sukarela' => $sukarela,
                'total_simpanan' => $totalSimpananAnggota,
                'partisipasi' => $partisipasi,
                'jasa_modal' => 0.0,
                'jasa_anggota' => 0.0,
                'total' => 0.0,
            ];
        }

        foreach ($rows as &$row) {
            if ($totalSimpanan > 0.001 && $pool['jasa_modal'] > 0) {
                $row['jasa_modal'] = round($pool['jasa_modal'] * $row['total_simpanan'] / $totalSimpanan, 2);
            }
            if ($totalPartisipasi > 0.001 && $pool['jasa_anggota'] > 0) {
                $row['jasa_anggota'] = round($pool['jasa_anggota'] * $row['partisipasi'] / $totalPartisipasi, 2);
            }
            $row['total'] = round($row['jasa_modal'] + $row['jasa_anggota'], 2);
        }
        unset($row);

        $hasil = [
            'tahun' => $tahun,
            'dari' => $dari,
            'sampai' => $sampai,
            'total_pendapatan' => round($totalPendapatan, 2),
            'total_beban' => round($totalBeban, 2),
            'total_shu' => $totalShu,
            'persen' => $persen,
            'pool' => $pool,
            'laba_rugi' => $laba,
            'anggota' => $rows,
            'total_simpanan' => round($totalSimpanan, 2),
            'total_partisipasi' => round($totalPartisipasi, 2),
            'total_dibagikan' => round(array_sum(array_column($rows, 'total')), 2),
            'distribusi' => null,
        ];

        if ($simpan) {
            $dist = ShuDistribution::query()->where('tahun', $tahun)->first();
            if ($dist && $dist->isFinal()) {
                throw ValidationException::withMessages(['shu' => 'SHU tahun '.$tahun.' sudah final dan tidak dapat dihitung ulang.']);
            }

            $dist = ShuDistribution::updateOrCreate(
                ['tahun' => $tahun],
                [
                    'status' => 'draft',
                    'total_pendapatan' => $hasil['total_pendapatan'],
                    'total_beban' => $hasil['total_beban'],
                    'total_shu' => $hasil['total_shu'],
                    'persen' => $persen,
                    'hasil' => $pool,
                    'dihitung_oleh' => $userId,
                ]
            );

            $dist->allocations()->delete();
            foreach ($rows as $row) {
                $dist->allocations()->create($row);
            }

            $hasil['distribusi'] = $dist->fresh(['allocations']);
        }

        return $hasil;
    }

    public function finalisasiShu(ShuDistribution $dist, int $userId, ?string $catatan = null): ShuDistribution
    {
        if ($dist->isFinal()) {
            throw ValidationException::withMessages(['shu' => 'SHU tahun '.$dist->tahun.' sudah final.']);
        }
        if ($dist->allocations()->count() === 0) {
            throw ValidationException::withMessages(['shu' => 'Hitung dan simpan draf SHU terlebih dahulu sebelum finalisasi.']);
        }

        $dist->update([
            'status' => 'final',
            'difinalisasi_oleh' => $userId,
            'difinalisasi_at' => now(),
            'catatan' => blank($catatan) ? null : trim((string) $catatan),
        ]);

        return $dist->fresh(['allocations']);
    }

    /**
     * Jurnal otomatis finalisasi gaji: Beban Gaji dan Beban Tunjangan (debit)
     * vs Utang Gaji (kredit). Tidak dobel bila dipanggil ulang.
     */
    public function dariFinalisasiGaji(PayrollPeriod $periode, ?int $userId = null): ?Journal
    {
        $periode->loadMissing('items');
        $totalPokok = round((float) $periode->items->sum('gaji_pokok'), 2);
        $totalTunjangan = round((float) $periode->items->sum(fn ($item) => (float) $item->total_tunjangan_tetap + (float) $item->total_tunjangan_tidak_tetap), 2);
        $total = round($totalPokok + $totalTunjangan, 2);

        if ($total <= 0) {
            return null;
        }

        $sudahAda = Journal::query()
            ->where('sumber', 'penggajian')
            ->where('referensi_type', $periode->getMorphClass())
            ->where('referensi_id', $periode->id)
            ->exists();
        if ($sudahAda) {
            return null;
        }

        foreach ([self::BEBAN_GAJI, self::BEBAN_TUNJANGAN, self::UTANG_GAJI] as $kode) {
            $this->pastikanAkun($kode);
        }

        $baris = [];
        if ($totalPokok > 0) {
            $baris[] = ['kode' => self::BEBAN_GAJI, 'debit' => $totalPokok, 'keterangan' => 'Gaji pokok periode '.$periode->nama()];
        }
        if ($totalTunjangan > 0) {
            $baris[] = ['kode' => self::BEBAN_TUNJANGAN, 'debit' => $totalTunjangan, 'keterangan' => 'Tunjangan dan honor periode '.$periode->nama()];
        }
        $baris[] = ['kode' => self::UTANG_GAJI, 'kredit' => $total, 'keterangan' => 'Utang gaji periode '.$periode->nama()];

        return $this->catat([
            'tanggal' => $periode->tanggalAkhir()->toDateString(),
            'sumber' => 'penggajian',
            'referensi' => $periode->nama(),
            'referensi_type' => $periode->getMorphClass(),
            'referensi_id' => $periode->id,
            'keterangan' => 'Finalisasi gaji periode '.$periode->nama(),
            'created_by' => $userId ?? $periode->difinalisasi_oleh,
        ], $baris, true);
    }

    /**
     * Jurnal otomatis pembayaran gaji: Utang Gaji (debit) vs Kas/Bank (kredit).
     * Bila jurnal untuk pembayaran yang sama sudah ada, jurnal diperbarui
     * sehingga tidak ada jurnal dobel saat pembayaran diulang atau diedit.
     */
    public function dariPembayaranGaji(PayrollPayment $payment): ?Journal
    {
        $payment->loadMissing(['item.employee', 'periode']);
        $jumlah = round((float) $payment->jumlah, 2);
        if ($jumlah <= 0) {
            return null;
        }

        $akunKas = $payment->metode === 'transfer' ? self::BANK : self::KAS;
        foreach ([self::UTANG_GAJI, $akunKas] as $kode) {
            $this->pastikanAkun($kode);
        }

        $tanggal = Carbon::parse($payment->tanggal)->toDateString();
        $nama = $payment->item?->employee?->nama ?? 'Pegawai';
        $keterangan = 'Pembayaran gaji '.$nama.' periode '.($payment->periode?->nama() ?? '-').' ('.$payment->nomor.')';
        $baris = [
            ['kode' => self::UTANG_GAJI, 'debit' => $jumlah, 'keterangan' => 'Pelunasan utang gaji '.$nama],
            ['kode' => $akunKas, 'kredit' => $jumlah, 'keterangan' => 'Pembayaran '.$payment->metodeLabel().' '.$nama],
        ];

        $existing = Journal::query()
            ->where('sumber', 'penggajian')
            ->where('referensi_type', $payment->getMorphClass())
            ->where('referensi_id', $payment->id)
            ->first();

        if ($existing) {
            $this->pastikanPeriodeTerbuka($tanggal, 'Jurnal');

            return DB::transaction(function () use ($existing, $payment, $tanggal, $keterangan, $baris) {
                $existing->update([
                    'tanggal' => $tanggal,
                    'referensi' => $payment->nomor,
                    'keterangan' => $keterangan,
                    'created_by' => $payment->created_by ?? $existing->created_by,
                ]);
                $existing->lines()->delete();
                foreach ($baris as $row) {
                    $akun = $this->akun((string) $row['kode']);
                    if (! $akun) {
                        throw ValidationException::withMessages(['jurnal' => 'Akun '.$row['kode'].' belum tersedia di bagan akun.']);
                    }
                    $existing->lines()->create([
                        'account_id' => $akun->id,
                        'debit' => round((float) ($row['debit'] ?? 0), 2),
                        'kredit' => round((float) ($row['kredit'] ?? 0), 2),
                        'keterangan' => $row['keterangan'] ?? null,
                    ]);
                }

                return $existing->fresh('lines');
            });
        }

        return $this->catat([
            'tanggal' => $tanggal,
            'sumber' => 'penggajian',
            'referensi' => $payment->nomor,
            'referensi_type' => $payment->getMorphClass(),
            'referensi_id' => $payment->id,
            'keterangan' => $keterangan,
            'created_by' => $payment->created_by,
        ], $baris, true);
    }

    /**
     * Jurnal otomatis transfer antar kas/bank: akun tujuan debit, akun asal kredit.
     */
    public function dariTransferKas(CashTransfer $transfer): ?Journal
    {
        $transfer->loadMissing(['dariAkun', 'keAkun']);
        $dari = $transfer->dariAkun;
        $ke = $transfer->keAkun;
        $jumlah = round((float) $transfer->jumlah, 2);

        if (! $dari || ! $ke || $dari->id === $ke->id || $jumlah <= 0) {
            return null;
        }

        $keterangan = 'Transfer kas/bank '.$transfer->nomor.': '.$dari->nama.' ke '.$ke->nama;
        if (filled($transfer->keterangan)) {
            $keterangan .= ' — '.trim((string) $transfer->keterangan);
        }

        return $this->jurnalOtomatis(
            Carbon::parse($transfer->tanggal)->toDateString(),
            'transfer_kas',
            $transfer->nomor,
            $transfer->getMorphClass(),
            $transfer->id,
            [
                ['account_id' => $ke->id, 'debit' => $jumlah, 'keterangan' => 'Transfer masuk dari '.$dari->nama],
                ['account_id' => $dari->id, 'kredit' => $jumlah, 'keterangan' => 'Transfer keluar ke '.$ke->nama],
            ],
            $keterangan,
            $transfer->created_by,
        );
    }
}
