<?php

namespace Database\Seeders;

use App\Support\Pengaturan;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = (int) now()->year;

        $nilai = array_merge(config('koperasi.default'), [
            'tahun_buku' => (string) $tahun,
            'periode_mulai' => $tahun.'-01-01',
            'periode_selesai' => $tahun.'-12-31',
            'tanggal_berdiri' => '2024-03-12',
        ]);

        foreach ($nilai as $key => $value) {
            $nilai[$key] = $value === null ? '' : (string) $value;
        }

        Pengaturan::setBanyak($nilai);
    }
}
