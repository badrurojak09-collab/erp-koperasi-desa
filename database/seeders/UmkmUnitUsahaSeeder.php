<?php

namespace Database\Seeders;

use App\Models\BusinessUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Services\BusinessService;
use App\Services\UmkmService;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;

/**
 * Seeder demo integrasi UMKM ke Unit Usaha: 2 barang UMKM disalin menjadi produk
 * Unit Usaha lalu dijual lewat kasir dengan HPP dari harga modal rata-rata UMKM.
 */
class UmkmUnitUsahaSeeder extends Seeder
{
    public function run(): void
    {
        $bendahara = User::where('username', 'bendahara')->first();
        $kasir = User::where('username', 'kasir')->first() ?? $bendahara;
        $unit = BusinessUnit::where('kode', 'UU-01')->first();

        if (! $bendahara || ! $kasir || ! $unit) {
            return;
        }

        $layanan = app(BusinessService::class);
        $umkmService = app(UmkmService::class);

        $daftarNama = ['Kripik Singkong Balado 250g', 'Kopi Robusta Bubuk 200g'];

        foreach ($daftarNama as $nama) {
            $umkmProduct = UmkmProduct::query()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                ->first();
            if (! $umkmProduct) {
                continue;
            }

            $produk = Product::query()->where('umkm_product_id', $umkmProduct->id)->first();
            if (! $produk) {
                try {
                    $produk = $layanan->jadikanProdukDariUmkm($umkmProduct, $unit->id);
                } catch (ValidationException) {
                    continue;
                }
            }

            $umkmService->sinkronKeProdukUnit($umkmProduct->fresh());

            $sudahDijual = Sale::query()
                ->whereHas('items', fn ($q) => $q->where('product_id', $produk->id))
                ->exists();
            if ($sudahDijual) {
                continue;
            }

            try {
                $layanan->buatPenjualan([
                    'business_unit_id' => $unit->id,
                    'tanggal' => now()->toDateString(),
                    'nama_pembeli' => 'Umum',
                    'bayar' => 100000,
                    'keterangan' => 'Contoh penjualan barang UMKM binaan lewat kasir',
                    'items' => [
                        ['product_id' => $produk->id, 'qty' => 2],
                    ],
                ], $kasir->id);
            } catch (ValidationException) {
                continue;
            }
        }
    }
}
