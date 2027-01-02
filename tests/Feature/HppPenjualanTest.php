<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\Journal;
use App\Models\Product;
use App\Services\AccountingService;
use App\Services\BusinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HppPenjualanTest extends TestCase
{
    use RefreshDatabase;

    protected BusinessUnit $unit;

    protected Product $produk;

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
        $this->produk = Product::create([
            'business_unit_id' => $this->unit->id, 'kode' => 'SBK-001', 'nama' => 'Beras 5 kg', 'satuan' => 'karung',
            'harga_beli' => 60000, 'harga_modal' => 60000, 'harga_jual' => 70000, 'stok' => 10, 'stok_minimum' => 2, 'aktif' => true,
        ]);
    }

    public function test_penjualan_membuat_jurnal_pendapatan_dan_hpp_lalu_void_membalik_keduanya(): void
    {
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $layanan = app(BusinessService::class);

        $sale = $layanan->buatPenjualan([
            'business_unit_id' => $this->unit->id,
            'tanggal' => now()->toDateString(),
            'nama_pembeli' => 'Ibu Sri',
            'bayar' => 200000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 2]],
        ], $kasir->id);

        $sale->load('items');
        $this->assertEqualsWithDelta(140000, $sale->total, 0.01);
        $this->assertEqualsWithDelta(120000, $sale->total_hpp, 0.01);
        $this->assertEqualsWithDelta(20000, $sale->labaKotor(), 0.01);
        $this->assertEqualsWithDelta(60000, $sale->items->first()->harga_modal, 0.01);
        $this->assertEqualsWithDelta(20000, $sale->items->first()->labaKotor(), 0.01);

        $jual = Journal::with('lines.account')->where('sumber', 'unit_usaha')->where('referensi', $sale->nomor)->firstOrFail();
        $this->assertTrue($jual->lines->contains(fn ($l) => $l->account->kode === AccountingService::KAS && (float) $l->debit === 140000.0));
        $this->assertTrue($jual->lines->contains(fn ($l) => $l->account->kode === AccountingService::PENDAPATAN_UNIT_USAHA && (float) $l->kredit === 140000.0));

        $hpp = Journal::with('lines.account')->where('sumber', 'hpp_penjualan')->where('referensi', $sale->nomor)->firstOrFail();
        $this->assertTrue($hpp->lines->contains(fn ($l) => $l->account->kode === AccountingService::HPP && (float) $l->debit === 120000.0));
        $this->assertTrue($hpp->lines->contains(fn ($l) => $l->account->kode === AccountingService::PERSEDIAAN && (float) $l->kredit === 120000.0));

        // Detail dan daftar penjualan menampilkan HPP dan laba kotor.
        $this->actingAs($kasir)->get('/unit-usaha/penjualan/'.$sale->id)
            ->assertOk()
            ->assertSee('Modal / HPP')
            ->assertSee('Total HPP')
            ->assertSee('Laba Kotor')
            ->assertSee('Rp 120.000')
            ->assertSee('Rp 20.000');

        $this->actingAs($kasir)->get('/unit-usaha/penjualan')
            ->assertOk()
            ->assertSee('Total HPP')
            ->assertSee('Laba Kotor')
            ->assertSee('Rp 120.000')
            ->assertSee('Rp 20.000');

        // Dasbor menampilkan total HPP dan laba kotor.
        $dasbor = $this->actingAs($bendahara)->get('/dasbor')->assertOk()->assertSee('Total HPP')->assertSee('Laba Kotor');
        $ringkasan = $dasbor->viewData('ringkasanPenjualan');
        $this->assertEqualsWithDelta(140000, $ringkasan['omzet'], 0.01);
        $this->assertEqualsWithDelta(120000, $ringkasan['hpp'], 0.01);
        $this->assertEqualsWithDelta(20000, $ringkasan['laba_kotor'], 0.01);

        // Void membalik jurnal pendapatan dan jurnal HPP, stok kembali.
        $this->actingAs($bendahara)->post('/unit-usaha/penjualan/'.$sale->id.'/void', ['alasan' => 'Salah input jumlah'])
            ->assertRedirect(route('business.sales.show', $sale));
        $this->assertSame('void', $sale->fresh()->status);
        $this->assertEqualsWithDelta(10, $this->produk->fresh()->stok, 0.01);

        $asalIds = Journal::whereIn('sumber', ['unit_usaha', 'hpp_penjualan'])
            ->where('referensi', $sale->nomor)
            ->pluck('id');
        $this->assertCount(2, $asalIds);
        $balik = Journal::with('lines')->whereIn('jurnal_asal_id', $asalIds)->get();
        $this->assertCount(2, $balik);
        foreach ($balik as $b) {
            $this->assertEqualsWithDelta($b->lines->sum('debit'), $b->lines->sum('kredit'), 0.01);
        }
        foreach (Journal::with('lines')->get() as $jurnal) {
            $this->assertEqualsWithDelta($jurnal->lines->sum('debit'), $jurnal->lines->sum('kredit'), 0.01);
        }
    }

    public function test_harga_modal_rata_tertimbang_dari_pembelian_dan_harga_modal_produk_baru(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $layanan = app(BusinessService::class);

        $layanan->buatPembelian([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2026-06-05',
            'supplier' => 'UD Pangan',
            'items' => [['product_id' => $this->produk->id, 'qty' => 5, 'harga' => 72000]],
        ], $bendahara->id);

        $produk = $this->produk->fresh();
        $this->assertEqualsWithDelta(15, $produk->stok, 0.01);
        $this->assertEqualsWithDelta(72000, $produk->harga_beli, 0.01);
        // (10 x 60.000 + 5 x 72.000) / 15 = 64.000
        $this->assertEqualsWithDelta(64000, $produk->harga_modal, 0.01);

        $sale = $layanan->buatPenjualan([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2026-06-11',
            'bayar' => 300000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 3]],
        ], $bendahara->id);
        $this->assertEqualsWithDelta(192000, $sale->total_hpp, 0.01);

        // Produk baru lewat halaman: harga modal kosong memakai harga beli.
        $this->actingAs($bendahara)->post('/unit-usaha/produk', [
            'business_unit_id' => $this->unit->id, 'kode' => 'SBK-009', 'nama' => 'Gula 1 kg', 'satuan' => 'kg',
            'harga_beli' => 15000, 'harga_jual' => 17000, 'stok' => 10, 'stok_minimum' => 1, 'aktif' => '1',
        ])->assertRedirect(route('business.products.index'));
        $baru = Product::where('kode', 'SBK-009')->firstOrFail();
        $this->assertEqualsWithDelta(15000, $baru->harga_modal, 0.01);

        // Produk dengan harga modal eksplisit.
        $this->actingAs($bendahara)->post('/unit-usaha/produk', [
            'business_unit_id' => $this->unit->id, 'kode' => 'SBK-010', 'nama' => 'Minyak 1 liter', 'satuan' => 'botol',
            'harga_beli' => 17000, 'harga_modal' => 16500, 'harga_jual' => 19000, 'stok' => 8, 'aktif' => '1',
        ])->assertRedirect(route('business.products.index'));
        $this->assertEqualsWithDelta(16500, Product::where('kode', 'SBK-010')->firstOrFail()->harga_modal, 0.01);
    }
}
