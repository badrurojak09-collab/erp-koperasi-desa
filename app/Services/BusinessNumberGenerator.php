<?php

namespace App\Services;

use App\Models\CashDeposit;
use App\Models\Purchase;
use App\Models\Sale;

/**
 * Nomor transaksi unit usaha: JUAL-2026-000001, PBL-2026-0001, STU-2026-0001.
 */
class BusinessNumberGenerator
{
    public function penjualan(int $tahun): string
    {
        return $this->berikutnya('JUAL-'.$tahun.'-', Sale::query(), 'nomor', 6);
    }

    public function pembelian(int $tahun): string
    {
        return $this->berikutnya('PBL-'.$tahun.'-', Purchase::query(), 'nomor', 4);
    }

    public function setoran(int $tahun): string
    {
        return $this->berikutnya('STU-'.$tahun.'-', CashDeposit::query(), 'nomor', 4);
    }

    protected function berikutnya(string $prefix, $query, string $kolom, int $pad): string
    {
        $terakhir = (clone $query)->where($kolom, 'like', $prefix.'%')->orderByDesc($kolom)->lockForUpdate()->value($kolom);
        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, $pad, '0', STR_PAD_LEFT);
    }
}
