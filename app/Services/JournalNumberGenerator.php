<?php

namespace App\Services;

use App\Models\Journal;

/**
 * Nomor otomatis jurnal umum: JRN-2026-000001.
 * Urutan dimulai lagi setiap tahun mengikuti tahun tanggal jurnal.
 */
class JournalNumberGenerator
{
    public function berikutnya(int $tahun): string
    {
        $prefix = 'JRN-'.$tahun.'-';

        $terakhir = Journal::query()
            ->where('nomor', 'like', $prefix.'%')
            ->orderByDesc('nomor')
            ->lockForUpdate()
            ->value('nomor');

        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 6, '0', STR_PAD_LEFT);
    }
}
