<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetTrip;

/**
 * Nomor aset otomatis: AST-2026-0001.
 */
class AssetNumberGenerator
{
    public function berikutnya(int $tahun): string
    {
        $prefix = 'AST-'.$tahun.'-';
        $terakhir = Asset::query()->where('kode', 'like', $prefix.'%')->orderByDesc('kode')->lockForUpdate()->value('kode');
        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Nomor surat jalan otomatis: SJ-2026-000001.
     */
    public function suratJalan(int $tahun): string
    {
        $prefix = 'SJ-'.$tahun.'-';
        $terakhir = AssetTrip::query()->where('nomor', 'like', $prefix.'%')->orderByDesc('nomor')->lockForUpdate()->value('nomor');
        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 6, '0', STR_PAD_LEFT);
    }
}
