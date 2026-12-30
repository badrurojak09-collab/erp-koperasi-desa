<?php

namespace App\Services;

use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPayment;

/**
 * Nomor otomatis modul UMKM: barang masuk BM-2026-000001, kwitansi KWT-2026-000001.
 */
class UmkmNumberGenerator
{
    public function barangMasuk(int $tahun): string
    {
        return $this->berikutnya('BM-'.$tahun.'-', UmkmGoodsReceipt::query(), 'nomor', 6);
    }

    public function kwitansi(int $tahun): string
    {
        return $this->berikutnya('KWT-'.$tahun.'-', UmkmPayment::query(), 'nomor_kwitansi', 6);
    }

    protected function berikutnya(string $prefix, $query, string $kolom, int $pad): string
    {
        $terakhir = (clone $query)->where($kolom, 'like', $prefix.'%')->orderByDesc($kolom)->lockForUpdate()->value($kolom);
        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, $pad, '0', STR_PAD_LEFT);
    }
}
