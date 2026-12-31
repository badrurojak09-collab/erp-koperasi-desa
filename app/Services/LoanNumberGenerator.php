<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanDisbursement;
use App\Models\LoanPayment;

/**
 * Nomor otomatis pinjaman (PIN-2026-0001) dan kwitansi pembayaran (BYR-2026-000001).
 * Urutan dimulai lagi setiap tahun mengikuti tahun tanggal transaksi.
 */
class LoanNumberGenerator
{
    public function nomorPinjaman(int $tahun): string
    {
        $prefix = 'PIN-'.$tahun.'-';

        $terakhir = Loan::query()
            ->where('nomor_pinjaman', 'like', $prefix.'%')
            ->orderByDesc('nomor_pinjaman')
            ->lockForUpdate()
            ->value('nomor_pinjaman');

        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    public function nomorKwitansi(int $tahun): string
    {
        $prefix = 'BYR-'.$tahun.'-';

        $terakhir = LoanPayment::query()
            ->where('nomor_kwitansi', 'like', $prefix.'%')
            ->orderByDesc('nomor_kwitansi')
            ->lockForUpdate()
            ->value('nomor_kwitansi');

        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 6, '0', STR_PAD_LEFT);
    }

    public function nomorPencairan(int $tahun): string
    {
        $prefix = 'CR-'.$tahun.'-';

        $terakhir = LoanDisbursement::query()
            ->where('nomor', 'like', $prefix.'%')
            ->orderByDesc('nomor')
            ->lockForUpdate()
            ->value('nomor');

        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 6, '0', STR_PAD_LEFT);
    }
}
