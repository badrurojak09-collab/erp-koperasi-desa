<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\BankReconciliation;
use App\Models\CashTransfer;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\CashBankService;
use Illuminate\Database\Seeder;

/**
 * Seeder modul buku kas & bank: data rekening akun kas/bank, satu contoh
 * transfer antar kas, dan dua rekonsiliasi bank (selesai dan draf).
 * Deterministik dan aman dijalankan berulang.
 */
class CashBankSeeder extends Seeder
{
    public function run(): void
    {
        $akuntansi = app(AccountingService::class);
        $kasBank = app(CashBankService::class);

        $kas = Account::query()->where('kode', AccountingService::KAS)->first();
        $bank = Account::query()->where('kode', AccountingService::BANK)->first();
        if (! $kas || ! $bank) {
            return;
        }

        $kasBank->pastikanPengaturan($kas)->update([
            'tampil_di_menu' => true,
            'bank' => null,
            'nomor_rekening' => null,
            'nama_pemilik' => 'Koperasi Desa Sukamaju Sejahtera',
        ]);

        $kasBank->pastikanPengaturan($bank)->update([
            'tampil_di_menu' => true,
            'bank' => 'Bank BRI',
            'nomor_rekening' => '3301-01-012345-53-7',
            'nama_pemilik' => 'Koperasi Desa Sukamaju Sejahtera',
        ]);

        $bendahara = User::query()->where('username', 'bendahara')->first()
            ?? User::query()->where('role', 'bendahara')->first()
            ?? User::query()->first();
        if (! $bendahara) {
            return;
        }

        if (! CashTransfer::query()->exists()) {
            $kasBank->buatTransfer([
                'tanggal' => '2026-06-10',
                'dari_account_id' => $kas->id,
                'ke_account_id' => $bank->id,
                'jumlah' => 2000000,
                'keterangan' => 'Setoran kas tunai ke rekening bank koperasi',
            ], $bendahara->id);
        }

        if (! BankReconciliation::query()->exists()) {
            $saldoBukuJuni = $akuntansi->saldoAkun($bank, '2026-06-30');
            $kasBank->buatRekonsiliasi([
                'account_id' => $bank->id,
                'tanggal' => '2026-06-30',
                'tanggal_rekening_koran' => '2026-06-30',
                'saldo_buku' => $saldoBukuJuni,
                'saldo_bank' => $saldoBukuJuni,
                'catatan' => 'Saldo rekening koran sesuai dengan catatan buku bank koperasi.',
                'status' => 'selesai',
            ], $bendahara->id);

            $saldoBukuJuli = $akuntansi->saldoAkun($bank, '2026-07-31');
            $kasBank->buatRekonsiliasi([
                'account_id' => $bank->id,
                'tanggal' => '2026-07-31',
                'tanggal_rekening_koran' => '2026-07-31',
                'saldo_buku' => $saldoBukuJuli,
                'saldo_bank' => $saldoBukuJuli - 150000,
                'catatan' => 'Selisih Rp 150.000 karena biaya administrasi bank belum dicatat dan setoran tunai akhir bulan belum tercatat di rekening koran.',
                'status' => 'draf',
            ], $bendahara->id);
        }
    }
}
