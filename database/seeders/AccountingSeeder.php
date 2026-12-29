<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Journal;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;

/**
 * Seeder bagan akun standar, saldo awal pembukuan, dan jurnal kas manual
 * tahun 2025-2026. Deterministik tanpa Faker.
 */
class AccountingSeeder extends Seeder
{
    public function run(): void
    {
        $akuntansi = app(AccountingService::class);

        foreach (AccountingService::baganAkunStandar() as $row) {
            Account::updateOrCreate(
                ['kode' => $row['kode']],
                [
                    'nama' => $row['nama'],
                    'jenis' => $row['jenis'],
                    'saldo_normal' => $row['saldo_normal'],
                    'is_kas' => (bool) ($row['is_kas'] ?? false),
                    'is_active' => true,
                    'keterangan' => $row['keterangan'] ?? null,
                ],
            );
        }
        $akuntansi->lupakanCache();

        $bendahara = User::where('username', 'bendahara')->first();
        $kasir = User::where('username', 'kasir')->first();
        $petugas = $bendahara ?? $kasir;

        // Saldo awal pembukuan 1 Januari 2022: Kas 15 juta, Bank 35 juta, Peralatan 25 juta; Modal 75 juta.
        if (! Journal::where('sumber', 'saldo_awal')->exists()) {
            $akuntansi->simpanSaldoAwal('2022-01-01', [
                ['account_id' => $akuntansi->akun(AccountingService::KAS)?->id, 'debit' => 15000000],
                ['account_id' => $akuntansi->akun(AccountingService::BANK)?->id, 'debit' => 35000000],
                ['account_id' => $akuntansi->akun(AccountingService::ASET_TETAP)?->id, 'debit' => 25000000],
            ], $petugas?->id, 'Saldo awal pembukuan koperasi');
        }

        if (! $petugas) {
            return;
        }

        $kas = Account::where('kode', AccountingService::KAS)->first();
        $bank = Account::where('kode', AccountingService::BANK)->first();
        if (! $kas || ! $bank) {
            return;
        }

        $catat = function (string $tanggal, string $jenis, ?Account $akunKas, string $kodeLawan, float $jumlah, string $keterangan) use ($akuntansi, $petugas) {
            $lawan = $akuntansi->akun($kodeLawan);
            if (! $akunKas || ! $lawan) {
                return;
            }
            $akuntansi->inputKas([
                'tanggal' => $tanggal,
                'jenis' => $jenis,
                'akun_kas_id' => $akunKas->id,
                'akun_lawan_id' => $lawan->id,
                'jumlah' => $jumlah,
                'keterangan' => $keterangan,
            ], $petugas->id);
        };

        // Jurnal manual (input kas) tahun 2025.
        if (! Journal::where('sumber', 'kas')->whereYear('tanggal', 2025)->exists()) {
            $catat('2025-01-15', 'masuk', $kas, AccountingService::PENDAPATAN_BUNGA, 4500000, 'Pendapatan bunga pinjaman tunai tahun 2025');
            $catat('2025-01-25', 'keluar', $kas, AccountingService::BEBAN_GAJI, 1500000, 'Honor pengurus dan petugas Januari 2025');
            $catat('2025-02-10', 'keluar', $kas, AccountingService::BEBAN_LISTRIK, 300000, 'Listrik dan air kantor Februari 2025');
            $catat('2025-03-05', 'keluar', $kas, AccountingService::BEBAN_ATK, 150000, 'ATK dan cetak formulir 2025');
        }

        // Jurnal manual (input kas) tahun 2026.
        if (! Journal::where('sumber', 'kas')->whereYear('tanggal', 2026)->exists()) {
            $catat('2026-01-20', 'keluar', $kas, AccountingService::BEBAN_GAJI, 1500000, 'Honor pengurus dan petugas Januari 2026');
            $catat('2026-02-12', 'keluar', $kas, AccountingService::BEBAN_LISTRIK, 350000, 'Listrik dan air kantor Februari 2026');
            $catat('2026-03-04', 'keluar', $kas, AccountingService::BEBAN_ATK, 200000, 'ATK dan cetak formulir 2026');
            $catat('2026-04-15', 'keluar', $kas, AccountingService::BEBAN_TRANSPORT, 250000, 'Transport rapat anggota 2026');
            $catat('2026-05-06', 'masuk', $bank, AccountingService::PENDAPATAN_LAIN, 350000, 'Pendapatan lain-lain transfer bank');
        }
    }
}
