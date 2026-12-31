<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Penggajian
|--------------------------------------------------------------------------
| Daftar komponen gaji master bawaan. Nominal default diambil dari Pengaturan
| (setting) bila tersedia, atau memakai nilai di bawah.
*/

return [

    'komponen' => [
        ['kode' => 'tunjangan_jabatan', 'nama' => 'Tunjangan Jabatan', 'jenis' => 'tunjangan_tetap', 'setting' => 'gaji_tunjangan_jabatan_default', 'default' => 300000, 'urutan' => 1],
        ['kode' => 'tunjangan_transport', 'nama' => 'Tunjangan Transport', 'jenis' => 'tunjangan_tetap', 'setting' => 'gaji_tunjangan_transport_default', 'default' => 150000, 'urutan' => 2],
        ['kode' => 'tunjangan_komunikasi', 'nama' => 'Tunjangan Komunikasi', 'jenis' => 'tunjangan_tetap', 'setting' => 'gaji_tunjangan_komunikasi_default', 'default' => 100000, 'urutan' => 3],
        ['kode' => 'honor_rapat', 'nama' => 'Honor Rapat', 'jenis' => 'tunjangan_tidak_tetap', 'setting' => null, 'default' => 0, 'urutan' => 4],
        ['kode' => 'lembur', 'nama' => 'Lembur', 'jenis' => 'tunjangan_tidak_tetap', 'setting' => null, 'default' => 0, 'urutan' => 5],
        ['kode' => 'bpjs_kesehatan', 'nama' => 'BPJS Kesehatan', 'jenis' => 'potongan', 'setting' => 'gaji_potongan_bpjs_default', 'default' => 100000, 'urutan' => 6],
        ['kode' => 'pajak_penghasilan', 'nama' => 'Pajak Penghasilan', 'jenis' => 'potongan', 'setting' => null, 'default' => 0, 'urutan' => 7],
        ['kode' => 'potongan_koperasi', 'nama' => 'Potongan Koperasi', 'jenis' => 'potongan', 'setting' => 'gaji_potongan_koperasi_default', 'default' => 50000, 'urutan' => 8],
        ['kode' => 'lain_lain', 'nama' => 'Potongan Lain-lain', 'jenis' => 'potongan', 'setting' => null, 'default' => 0, 'urutan' => 9],
    ],

];
