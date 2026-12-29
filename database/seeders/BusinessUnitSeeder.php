<?php

namespace Database\Seeders;

use App\Models\BusinessUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\BusinessService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seeder demo unit usaha: 2 unit, 12 produk, pembelian, penjualan, dan setoran.
 * Deterministik tanpa Faker.
 */
class BusinessUnitSeeder extends Seeder
{
    public function run(): void
    {
        $kasir = User::where('username', 'kasir')->first() ?? User::where('username', 'bendahara')->first();
        $bendahara = User::where('username', 'bendahara')->first() ?? $kasir;
        if (! $kasir || ! $bendahara) {
            return;
        }

        $toko = BusinessUnit::firstOrCreate(
            ['kode' => 'UU-01'],
            ['nama' => 'Toko Sembako Koperasi', 'jenis' => 'sembako', 'lokasi' => 'Kantor Koperasi Desa', 'penanggung_jawab' => 'Kasir Koperasi', 'aktif' => true, 'keterangan' => 'Menjual sembako dan kebutuhan harian warga', 'created_by' => $bendahara->id],
        );
        $jasa = BusinessUnit::firstOrCreate(
            ['kode' => 'UU-02'],
            ['nama' => 'Unit Jasa Cetak & Fotokopi', 'jenis' => 'jasa', 'lokasi' => 'Balai Desa', 'penanggung_jawab' => 'Petugas Jasa', 'aktif' => true, 'keterangan' => 'Fotokopi, cetak dokumen, dan ATK', 'created_by' => $bendahara->id],
        );

        $daftarProduk = [
            ['kode' => 'SBK-001', 'nama' => 'Beras Premium 5 kg', 'satuan' => 'karung', 'harga_beli' => 65000, 'harga_jual' => 72000, 'stok' => 40, 'stok_minimum' => 5, 'unit' => $toko],
            ['kode' => 'SBK-002', 'nama' => 'Gula Pasir 1 kg', 'satuan' => 'kg', 'harga_beli' => 15000, 'harga_jual' => 17000, 'stok' => 60, 'stok_minimum' => 10, 'unit' => $toko],
            ['kode' => 'SBK-003', 'nama' => 'Minyak Goreng 1 liter', 'satuan' => 'botol', 'harga_beli' => 17000, 'harga_jual' => 19000, 'stok' => 48, 'stok_minimum' => 10, 'unit' => $toko],
            ['kode' => 'SBK-004', 'nama' => 'Telur Ayam 1 kg', 'satuan' => 'kg', 'harga_beli' => 26000, 'harga_jual' => 29000, 'stok' => 25, 'stok_minimum' => 5, 'unit' => $toko],
            ['kode' => 'SBK-005', 'nama' => 'Mi Instan', 'satuan' => 'pcs', 'harga_beli' => 2800, 'harga_jual' => 3500, 'stok' => 200, 'stok_minimum' => 24, 'unit' => $toko],
            ['kode' => 'SBK-006', 'nama' => 'Sabun Mandi', 'satuan' => 'pcs', 'harga_beli' => 4000, 'harga_jual' => 5000, 'stok' => 80, 'stok_minimum' => 12, 'unit' => $toko],
            ['kode' => 'SBK-007', 'nama' => 'Kopi Bubuk 200 gram', 'satuan' => 'bungkus', 'harga_beli' => 14000, 'harga_jual' => 17000, 'stok' => 30, 'stok_minimum' => 6, 'unit' => $toko],
            ['kode' => 'SBK-008', 'nama' => 'Air Mineral 600 ml', 'satuan' => 'botol', 'harga_beli' => 2500, 'harga_jual' => 4000, 'stok' => 120, 'stok_minimum' => 24, 'unit' => $toko],
            ['kode' => 'JSA-001', 'nama' => 'Fotokopi per lembar', 'satuan' => 'lembar', 'harga_beli' => 150, 'harga_jual' => 300, 'stok' => 5000, 'stok_minimum' => 500, 'unit' => $jasa],
            ['kode' => 'JSA-002', 'nama' => 'Cetak Printer per lembar', 'satuan' => 'lembar', 'harga_beli' => 400, 'harga_jual' => 1000, 'stok' => 3000, 'stok_minimum' => 300, 'unit' => $jasa],
            ['kode' => 'JSA-003', 'nama' => 'Map Plastik', 'satuan' => 'pcs', 'harga_beli' => 1800, 'harga_jual' => 3000, 'stok' => 60, 'stok_minimum' => 10, 'unit' => $jasa],
            ['kode' => 'JSA-004', 'nama' => 'Penjilidan Dokumen', 'satuan' => 'eksemplar', 'harga_beli' => 3500, 'harga_jual' => 7000, 'stok' => 40, 'stok_minimum' => 5, 'unit' => $jasa],
        ];

        $produk = [];
        foreach ($daftarProduk as $p) {
            $produk[$p['kode']] = Product::firstOrCreate(
                ['kode' => $p['kode']],
                [
                    'business_unit_id' => $p['unit']->id,
                    'nama' => $p['nama'],
                    'satuan' => $p['satuan'],
                    'harga_beli' => $p['harga_beli'],
                    'harga_jual' => $p['harga_jual'],
                    'stok' => $p['stok'],
                    'stok_minimum' => $p['stok_minimum'],
                    'aktif' => true,
                ],
            );
        }

        if (DB::table('sales')->exists() || DB::table('purchases')->exists()) {
            return;
        }

        $layanan = app(BusinessService::class);
        $tanggal = fn (int $hariLalu) => now()->subDays($hariLalu)->toDateString();

        try {
            // Pembelian barang awal (menambah stok, jurnal persediaan).
            $layanan->buatPembelian([
                'business_unit_id' => $toko->id,
                'tanggal' => $tanggal(20),
                'supplier' => 'UD Sumber Pangan',
                'keterangan' => 'Restok sembako awal bulan',
                'items' => [
                    ['product_id' => $produk['SBK-001']->id, 'qty' => 10, 'harga' => 65000],
                    ['product_id' => $produk['SBK-002']->id, 'qty' => 20, 'harga' => 15000],
                    ['product_id' => $produk['SBK-003']->id, 'qty' => 24, 'harga' => 17000],
                ],
            ], $bendahara->id);

            $penjualan = [
                ['hari' => 12, 'pembeli' => 'Ibu Siti Aminah', 'bayar' => 100000, 'items' => [['SBK-001', 1], ['SBK-002', 1]]],
                ['hari' => 10, 'pembeli' => 'Bapak Slamet', 'bayar' => 50000, 'items' => [['SBK-003', 2], ['SBK-005', 3]]],
                ['hari' => 8, 'pembeli' => 'Umum', 'bayar' => 20000, 'items' => [['SBK-006', 2], ['SBK-008', 2]]],
                ['hari' => 6, 'pembeli' => 'Ibu Dewi Lestari', 'bayar' => 100000, 'items' => [['SBK-004', 2], ['SBK-007', 1], ['SBK-005', 2]]],
                ['hari' => 4, 'pembeli' => 'Umum', 'bayar' => 100000, 'items' => [['SBK-002', 2], ['SBK-003', 1]]],
                ['hari' => 2, 'pembeli' => 'Bapak Agus', 'bayar' => 100000, 'items' => [['SBK-001', 1], ['SBK-008', 5]]],
            ];

            foreach ($penjualan as $jual) {
                $items = [];
                foreach ($jual['items'] as [$kode, $qty]) {
                    $items[] = ['product_id' => $produk[$kode]->id, 'qty' => $qty];
                }
                $layanan->buatPenjualan([
                    'business_unit_id' => $toko->id,
                    'tanggal' => $tanggal($jual['hari']),
                    'nama_pembeli' => $jual['pembeli'],
                    'bayar' => $jual['bayar'],
                    'items' => $items,
                ], $kasir->id);
            }

            $layanan->buatPenjualan([
                'business_unit_id' => $jasa->id,
                'tanggal' => $tanggal(3),
                'nama_pembeli' => 'Perangkat Desa',
                'bayar' => 50000,
                'keterangan' => 'Cetak dan fotokopi administrasi desa',
                'items' => [
                    ['product_id' => $produk['JSA-001']->id, 'qty' => 50],
                    ['product_id' => $produk['JSA-002']->id, 'qty' => 20],
                ],
            ], $kasir->id);

            // Satu penjualan di-void oleh bendahara agar contoh void tersedia.
            $terakhir = Sale::query()->whereHas('unit', fn ($q) => $q->where('id', $toko->id))->latest('id')->first();
            if ($terakhir && $terakhir->status === 'sah') {
                $layanan->voidPenjualan($terakhir, 'Contoh transaksi void: salah input jumlah', $bendahara->id);
            }

            $layanan->setoran([
                'business_unit_id' => $toko->id,
                'tanggal' => $tanggal(1),
                'jumlah' => 300000,
                'keterangan' => 'Setoran hasil penjualan toko ke bank koperasi',
            ], $bendahara->id);
        } catch (ValidationException $e) {
            // Jika data demo bertanggal di periode tutup buku atau akun belum siap, lewati transaksi contoh.
        }
    }
}
