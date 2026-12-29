<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi rupiah, contoh: Rp 1.250.000.
     */
    function rupiah(int|float|string|null $angka, bool $denganPrefix = true): string
    {
        $nilai = (float) ($angka ?? 0);
        $negatif = $nilai < 0;
        $format = number_format(abs($nilai), 0, ',', '.');

        return ($negatif ? '-' : '').($denganPrefix ? 'Rp ' : '').$format;
    }
}

if (! function_exists('tanggal_indo')) {
    /**
     * Format tanggal menjadi 29 Desember 2026 (atau dengan nama hari).
     */
    function tanggal_indo(CarbonInterface|string|null $tanggal, bool $denganHari = false): string
    {
        if (empty($tanggal)) {
            return '-';
        }

        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $teks = $carbon->day.' '.$bulan[$carbon->month].' '.$carbon->year;

        return $denganHari ? $hari[$carbon->dayOfWeek].', '.$teks : $teks;
    }
}

if (! function_exists('angka')) {
    /**
     * Format angka dengan pemisah ribuan titik.
     */
    function angka(int|float|string|null $angka, int $desimal = 0): string
    {
        return number_format((float) ($angka ?? 0), $desimal, ',', '.');
    }
}
