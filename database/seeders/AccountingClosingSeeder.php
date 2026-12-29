<?php

namespace Database\Seeders;

use App\Models\PeriodClosing;
use App\Models\ShuDistribution;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tutup buku tahun 2025, hitung SHU 2025, lalu finalisasi oleh Ketua.
 * Dijalankan setelah MemberSeeder agar seluruh transaksi 2025 sudah tercatat.
 */
class AccountingClosingSeeder extends Seeder
{
    public function run(): void
    {
        $akuntansi = app(AccountingService::class);
        $bendahara = User::where('username', 'bendahara')->first();
        $ketua = User::where('username', 'ketua')->first();

        if (! $bendahara || ! $ketua) {
            return;
        }

        if (! PeriodClosing::where('tahun', 2025)->exists()) {
            try {
                $akuntansi->tutupBuku(2025, '2025-01-01', '2025-12-31', 'Penutupan tahun buku 2025 oleh seeder', $bendahara->id);
            } catch (ValidationException $e) {
                // Biarkan seeder lanjut bila periode sudah tertutup/beririsan.
            }
        }

        DB::transaction(function () use ($akuntansi, $bendahara, $ketua) {
            $dist = ShuDistribution::where('tahun', 2025)->first();
            if (! $dist) {
                $hasil = $akuntansi->hitungShu(2025, true, $bendahara->id);
                $dist = $hasil['distribusi'];
            }
            if ($dist && ! $dist->isFinal()) {
                $akuntansi->finalisasiShu($dist, $ketua->id, 'Difinalisasi pada seeder data demo');
            }
        });
    }
}
