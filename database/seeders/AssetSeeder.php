<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\AssetNumberGenerator;
use App\Services\AssetService;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;

/**
 * Seeder demo manajemen aset: kategori, aset tetap, penyusutan beberapa periode,
 * perbaikan, dan disposal. Deterministik tanpa Faker.
 */
class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $bendahara = User::where('username', 'bendahara')->first();
        if (! $bendahara) {
            return;
        }

        $kategoriData = [
            ['kode' => 'AST-PRL', 'nama' => 'Peralatan Kantor', 'umur_ekonomis' => 5, 'metode' => 'garis_lurus', 'keterangan' => 'Komputer, printer, meja, kursi'],
            ['kode' => 'AST-KND', 'nama' => 'Kendaraan', 'umur_ekonomis' => 8, 'metode' => 'saldo_menurun', 'keterangan' => 'Sepeda motor dan kendaraan operasional'],
            ['kode' => 'AST-BNG', 'nama' => 'Bangunan & Inventaris', 'umur_ekonomis' => 10, 'metode' => 'garis_lurus', 'keterangan' => 'Bangunan kantor dan inventaris tetap'],
        ];
        $kategori = [];
        foreach ($kategoriData as $k) {
            $kategori[$k['kode']] = AssetCategory::firstOrCreate(['kode' => $k['kode']], $k);
        }

        if (Asset::query()->exists()) {
            return;
        }

        $nomor = app(AssetNumberGenerator::class);
        $asetService = app(AssetService::class);
        $akuntansi = app(AccountingService::class);

        $daftar = [
            ['kategori' => 'AST-PRL', 'nama' => 'Laptop Kasir', 'tanggal' => '2025-01-10', 'harga' => 8500000, 'sisa' => 500000, 'umur' => 5, 'metode' => 'garis_lurus', 'lokasi' => 'Kantor Koperasi', 'pj' => 'Kasir'],
            ['kategori' => 'AST-PRL', 'nama' => 'Printer Thermal Struk', 'tanggal' => '2025-02-05', 'harga' => 1800000, 'sisa' => 100000, 'umur' => 4, 'metode' => 'garis_lurus', 'lokasi' => 'Kantor Koperasi', 'pj' => 'Kasir'],
            ['kategori' => 'AST-KND', 'nama' => 'Sepeda Motor Operasional', 'merek_tipe' => 'Honda Supra X 125', 'nomor_polisi' => 'R 4567 AB', 'tanggal' => '2025-03-01', 'harga' => 18000000, 'sisa' => 2000000, 'umur' => 8, 'metode' => 'saldo_menurun', 'lokasi' => 'Kantor Koperasi', 'pj' => 'Pengurus'],
            ['kategori' => 'AST-PRL', 'nama' => 'Meja & Kursi Rapat', 'tanggal' => '2024-06-15', 'harga' => 4500000, 'sisa' => 500000, 'umur' => 5, 'metode' => 'garis_lurus', 'lokasi' => 'Balai Desa', 'pj' => 'Sekretaris'],
            ['kategori' => 'AST-BNG', 'nama' => 'Lemari Arsip Anggota', 'tanggal' => '2025-01-20', 'harga' => 3200000, 'sisa' => 200000, 'umur' => 8, 'metode' => 'garis_lurus', 'lokasi' => 'Kantor Koperasi', 'pj' => 'Petugas Administrasi'],
        ];

        foreach ($daftar as $a) {
            try {
                $aset = Asset::create([
                    'asset_category_id' => $kategori[$a['kategori']]->id,
                    'kode' => $nomor->berikutnya((int) substr($a['tanggal'], 0, 4)),
                    'nama' => $a['nama'],
                    'merek_tipe' => $a['merek_tipe'] ?? null,
                    'nomor_polisi' => $a['nomor_polisi'] ?? null,
                    'tanggal_perolehan' => $a['tanggal'],
                    'harga_perolehan' => $a['harga'],
                    'nilai_sisa' => $a['sisa'],
                    'umur_ekonomis' => $a['umur'],
                    'metode' => $a['metode'],
                    'lokasi' => $a['lokasi'],
                    'penanggung_jawab' => $a['pj'],
                    'status' => 'aktif',
                    'created_by' => $bendahara->id,
                ]);
                $akuntansi->dariPerolehanAset($aset);
            } catch (ValidationException $e) {
                continue;
            }
        }

        // Jalankan penyusutan beberapa periode tahun berjalan yang masih terbuka.
        $tahunIni = (int) now()->year;
        $bulanIni = (int) now()->month;
        $periodeList = [];
        for ($bulan = max(1, $bulanIni - 2); $bulan <= $bulanIni; $bulan++) {
            $periodeList[] = sprintf('%04d-%02d', $tahunIni, $bulan);
        }
        foreach ($periodeList as $periode) {
            try {
                $asetService->jalankanPenyusutan($periode, $bendahara->id);
            } catch (ValidationException $e) {
                continue;
            }
        }

        // Perbaikan dan disposal contoh.
        $laptop = Asset::where('nama', 'Laptop Kasir')->first();
        if ($laptop && $laptop->status === 'aktif') {
            try {
                $asetService->perbaikan($laptop, [
                    'tanggal' => now()->subDays(10)->toDateString(),
                    'biaya' => 350000,
                    'keterangan' => 'Ganti baterai dan pembersihan',
                ], $bendahara->id);
            } catch (ValidationException $e) {
                // lewati bila periode tertutup
            }
        }

        $lemari = Asset::where('nama', 'Lemari Arsip Anggota')->first();
        if ($lemari && $lemari->status === 'aktif') {
            try {
                $asetService->disposal($lemari, [
                    'tanggal' => now()->subDays(5)->toDateString(),
                    'nilai_jual' => 2500000,
                    'keterangan' => 'Dijual karena penggantian lemari arsip baru',
                ], $bendahara->id);
            } catch (ValidationException $e) {
                // lewati bila periode tertutup
            }
        }
    }
}
