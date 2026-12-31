<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\Journal;
use App\Models\Product;
use App\Models\UmkmPartner;
use App\Models\UmkmProduct;
use App\Services\AccountingService;
use App\Services\BusinessService;
use App\Services\UmkmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UmkmUnitUsahaTest extends TestCase
{
    use RefreshDatabase;

    protected BusinessUnit $unit;

    protected UmkmPartner $mitra;

    protected UmkmProduct $barang;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (AccountingService::baganAkunStandar() as $row) {
            Account::create([
                'kode' => $row['kode'], 'nama' => $row['nama'], 'jenis' => $row['jenis'],
                'saldo_normal' => $row['saldo_normal'], 'is_kas' => (bool) ($row['is_kas'] ?? false),
                'is_active' => true,
            ]);
        }
        app(AccountingService::class)->lupakanCache();

        $this->unit = BusinessUnit::create(['kode' => 'UU-01', 'nama' => 'Toko Sembako', 'jenis' => 'sembako', 'aktif' => true]);
        $this->mitra = UmkmPartner::create([
            'nama_umkm' => 'Kripik Bu Siti', 'nama_pemilik' => 'Siti Rohmah', 'aktif' => true,
        ]);

        $bendahara = $this->pengguna('bendahara');
        $receipt = app(UmkmService::class)->buatBarangMasuk([
            'umkm_id' => $this->mitra->id,
            'tanggal' => '2026-06-01',
            'bayar_langsung' => 0,
            'items' => [
                ['nama_barang' => 'Kripik Singkong 250g', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 10, 'harga_modal' => 9000, 'harga_jual' => 12000],
            ],
        ], $bendahara->id);

        $this->barang = UmkmProduct::firstOrFail();
        $this->assertNotNull($receipt->id);
    }

    public function test_barang_umkm_dijadikan_produk_unit_usaha_dan_sinkron_stok_saat_dijual(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');

        $this->actingAs($bendahara)->get('/umkm/barang')->assertOk()->assertSee('Jadikan Produk');

        $this->actingAs($bendahara)->post('/umkm/barang/'.$this->barang->id.'/jadikan-produk-unit', [
            'business_unit_id' => $this->unit->id,
        ])->assertRedirect(route('umkm.products.index'))->assertSessionHas('status');

        $produk = Product::where('umkm_product_id', $this->barang->id)->firstOrFail();
        $this->assertSame('Kripik Singkong 250g', $produk->nama);
        $this->assertSame('bungkus', $produk->satuan);
        $this->assertEqualsWithDelta(9000, $produk->harga_beli, 0.01);
        $this->assertEqualsWithDelta(9000, $produk->harga_modal, 0.01);
        $this->assertEqualsWithDelta(12000, $produk->harga_jual, 0.01);
        $this->assertEqualsWithDelta(10, $produk->stok, 0.01);
        $this->assertStringStartsWith('UMKM-', $produk->kode);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'produk_umkm_ke_unit', 'modul' => 'umkm']);

        // Tidak bisa disalin dua kali.
        $this->actingAs($bendahara)->post('/umkm/barang/'.$this->barang->id.'/jadikan-produk-unit', [
            'business_unit_id' => $this->unit->id,
        ])->assertSessionHasErrors('product');
        $this->assertSame(1, Product::where('umkm_product_id', $this->barang->id)->count());

        $this->actingAs($bendahara)->get('/umkm/barang')->assertOk()->assertSee('Unit Usaha: '.$produk->kode);

        // Dijual lewat kasir: stok UMKM dan produk sama-sama berkurang, HPP memakai modal rata-rata UMKM.
        $sale = app(BusinessService::class)->buatPenjualan([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2026-06-10',
            'bayar' => 50000,
            'items' => [['product_id' => $produk->id, 'qty' => 4]],
        ], $kasir->id);

        $this->assertEqualsWithDelta(48000, $sale->total, 0.01);
        $this->assertEqualsWithDelta(36000, $sale->total_hpp, 0.01);
        $this->assertEqualsWithDelta(6, $this->barang->fresh()->stok, 0.01);
        $this->assertEqualsWithDelta(6, $produk->fresh()->stok, 0.01);

        $hpp = Journal::with('lines.account')->where('sumber', 'hpp_penjualan')->where('referensi', $sale->nomor)->firstOrFail();
        $this->assertTrue($hpp->lines->contains(fn ($l) => $l->account->kode === AccountingService::HPP && (float) $l->debit === 36000.0));
        $this->assertTrue($hpp->lines->contains(fn ($l) => $l->account->kode === AccountingService::PERSEDIAAN && (float) $l->kredit === 36000.0));

        // Barang masuk UMKM baru menambah stok dan menghitung modal rata-rata, lalu sinkron ke produk Unit Usaha.
        app(UmkmService::class)->buatBarangMasuk([
            'umkm_id' => $this->mitra->id,
            'tanggal' => '2026-06-12',
            'bayar_langsung' => 0,
            'items' => [
                ['nama_barang' => 'Kripik Singkong 250g', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 5, 'harga_modal' => 11000, 'harga_jual' => 13000],
            ],
        ], $bendahara->id);

        $barang = $this->barang->fresh();
        $this->assertEqualsWithDelta(11, $barang->stok, 0.01);
        // (6 x 9.000 + 5 x 11.000) / 11 = 9.909,09
        $this->assertEqualsWithDelta(9909.09, $barang->harga_modal_rata, 0.01);
        $produk = $produk->fresh();
        $this->assertEqualsWithDelta(11, $produk->stok, 0.01);
        $this->assertEqualsWithDelta(9909.09, $produk->harga_modal, 0.01);
        $this->assertEqualsWithDelta(13000, $produk->harga_jual, 0.01);

        // Void penjualan mengembalikan stok UMKM dan produk sekaligus.
        app(BusinessService::class)->voidPenjualan($sale, 'Salah input jumlah', $bendahara->id);
        $this->assertEqualsWithDelta(15, $this->barang->fresh()->stok, 0.01);
        $this->assertEqualsWithDelta(15, $produk->fresh()->stok, 0.01);

        // Beli dan penyesuaian stok untuk produk salinan UMKM ditolak agar tidak bentrok.
        try {
            app(BusinessService::class)->buatPembelian([
                'business_unit_id' => $this->unit->id,
                'tanggal' => '2026-06-13',
                'items' => [['product_id' => $produk->id, 'qty' => 2, 'harga' => 8000]],
            ], $bendahara->id);
            $this->fail('Pembelian produk salinan UMKM seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        $this->actingAs($bendahara)->post('/unit-usaha/stok', [
            'business_unit_id' => $this->unit->id, 'product_id' => $produk->id,
            'tanggal' => '2026-06-14', 'jenis' => 'keluar', 'qty' => 1, 'alasan' => 'Uji',
        ])->assertSessionHasErrors('product_id');

        $this->assertEqualsWithDelta(15, $this->barang->fresh()->stok, 0.01);
    }
}
