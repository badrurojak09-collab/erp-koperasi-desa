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

if (! function_exists('bulan_tahun_indo')) {
    /**
     * Format bulan dan tahun, contoh: Januari 2026.
     */
    function bulan_tahun_indo(CarbonInterface|string|null $tanggal): string
    {
        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return $bulan[$carbon->month].' '.$carbon->year;
    }
}

if (! function_exists('terbilang')) {
    /**
     * Ubah angka menjadi kata dalam bahasa Indonesia, contoh: 150000 -> seratus lima puluh ribu.
     */
    function terbilang(int|float|string|null $angka): string
    {
        $nilai = (int) round((float) ($angka ?? 0));
        if ($nilai === 0) {
            return 'nol';
        }

        $negatif = $nilai < 0;
        $nilai = abs($nilai);

        $kata = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        $ucap = function (int $n) use (&$ucap, $kata): string {
            if ($n < 12) {
                return $kata[$n];
            }
            if ($n < 20) {
                return $ucap($n - 10).' belas';
            }
            if ($n < 100) {
                return trim($ucap(intdiv($n, 10)).' puluh '.($n % 10 ? $ucap($n % 10) : ''));
            }
            if ($n < 200) {
                return trim('seratus '.($n > 100 ? $ucap($n - 100) : ''));
            }
            if ($n < 1000) {
                return trim($ucap(intdiv($n, 100)).' ratus '.($n % 100 ? $ucap($n % 100) : ''));
            }
            if ($n < 2000) {
                return trim('seribu '.($n > 1000 ? $ucap($n - 1000) : ''));
            }
            if ($n < 1000000) {
                return trim($ucap(intdiv($n, 1000)).' ribu '.($n % 1000 ? $ucap($n % 1000) : ''));
            }
            if ($n < 1000000000) {
                return trim($ucap(intdiv($n, 1000000)).' juta '.($n % 1000000 ? $ucap($n % 1000000) : ''));
            }
            if ($n < 1000000000000) {
                return trim($ucap(intdiv($n, 1000000000)).' miliar '.($n % 1000000000 ? $ucap($n % 1000000000) : ''));
            }

            return trim($ucap(intdiv($n, 1000000000000)).' triliun '.($n % 1000000000000 ? $ucap($n % 1000000000000) : ''));
        };

        $hasil = trim(preg_replace('/\s+/', ' ', $ucap($nilai)) ?? '');

        return ($negatif ? 'minus ' : '').$hasil;
    }
}

if (! function_exists('jumlah')) {
    /**
     * Format jumlah barang: tanpa desimal bila bulat, dua desimal bila pecahan.
     */
    function jumlah(int|float|string|null $angka): string
    {
        $nilai = (float) ($angka ?? 0);

        return fmod(abs($nilai), 1.0) == 0.0
            ? number_format($nilai, 0, ',', '.')
            : number_format($nilai, 2, ',', '.');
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
