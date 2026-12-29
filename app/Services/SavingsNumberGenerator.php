<?php

namespace App\Services;

use App\Models\SavingsTransaction;

/**
 * Pembuat nomor transaksi simpanan otomatis: SIM-2026-000001.
 * Nomor urut dimulai dari 000001 setiap tahun (mengikuti tahun tanggal transaksi).
 * Panggil di dalam transaksi database agar aman dari pencatatan bersamaan.
 */
class SavingsNumberGenerator
{
    public function prefix(int $tahun): string
    {
        return 'SIM-'.$tahun.'-';
    }

    public function berikutnya(int $tahun): string
    {
        $prefix = $this->prefix($tahun);

        $terakhir = SavingsTransaction::query()
            ->where('nomor_transaksi', 'like', $prefix.'%')
            ->orderByDesc('nomor_transaksi')
            ->lockForUpdate()
            ->value('nomor_transaksi');

        $urut = 1;
        if ($terakhir) {
            $urut = (int) substr($terakhir, strlen($prefix)) + 1;
        }

        return $prefix.str_pad((string) $urut, 6, '0', STR_PAD_LEFT);
    }
}
