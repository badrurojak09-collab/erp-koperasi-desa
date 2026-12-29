<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\CashDeposit;
use App\Models\Journal;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\AccountingService;
use App\Services\BusinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UnitUsahaTest extends TestCase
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
            'harga_beli' => 60000, 'harga_jual' => 70000, 'stok' => 10, 'stok_minimum' => 2, 'aktif' => true,
        ]);
    }

    public function test_kasir_mencatat_unit_dan_produk_lewat_halaman(): void
    {
        $kasir = $this->pengguna('kasir');

        $this->actingAs($kasir)->get('/unit-usaha')->assertOk()->assertSee('Toko Sembako');
        $this->actingAs($kasir)->get('/unit-usaha/baru')->assertOk();
        $this->actingAs($kasir)->post('/unit-usaha', [
            'kode' => 'UU-02', 'nama' => 'Unit Jasa Cetak', 'jenis' => 'jasa', 'aktif' => '1',
        ])->assertRedirect(route('business.index'));
        $this->assertDatabaseHas('business_units', ['kode' => 'UU-02']);

        $this->actingAs($kasir)->get('/unit-usaha/produk/baru')->assertOk();
        $this->actingAs($kasir)->post('/unit-usaha/produk', [
            'business_unit_id' => $this->unit->id, 'kode' => 'SBK-002', 'nama' => 'Gula 1 kg', 'satuan' => 'kg',
            'harga_beli' => 15000, 'harga_jual' => 17000, 'stok' => 20, 'stok_minimum' => 5, 'aktif' => '1',
        ])->assertRedirect(route('business.products.index'));
        $this->assertDatabaseHas('products', ['kode' => 'SBK-002', 'stok' => 20]);

        $this->actingAs($kasir)->get('/unit-usaha/produk')->assertOk()->assertSee('Beras 5 kg');
        $pengawas = $this->pengguna('pengawas');
        $this->actingAs($pengawas)->get('/unit-usaha/penjualan/baru')->assertForbidden();
        $this->actingAs($pengawas)->get('/unit-usaha/pembelian/baru')->assertForbidden();
    }

    public function test_penjualan_memotong_stok_menghitung_kembalian_dan_membuat_jurnal_seimbang(): void
    {
        $kasir = $this->pengguna('kasir');
        $layanan = app(BusinessService::class);

        $sale = $layanan->buatPenjualan([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-10',
            'nama_pembeli' => 'Ibu Sri',
            'bayar' => 200000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 2]],
        ], $kasir->id);

        $this->assertMatchesRegularExpression('/^JUAL-2024-\d{6}$/', $sale->nomor);
        $this->assertEqualsWithDelta(140000, $sale->total, 0.01);
        $this->assertEqualsWithDelta(200000, $sale->bayar, 0.01);
        $this->assertEqualsWithDelta(60000, $sale->kembalian, 0.01);
        $this->assertEqualsWithDelta(8, $this->produk->fresh()->stok, 0.01);

        $jurnal = Journal::with('lines.account')->where('sumber', 'unit_usaha')->where('referensi', $sale->nomor)->firstOrFail();
        $this->assertEqualsWithDelta(140000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(140000, $jurnal->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::PENDAPATAN_UNIT_USAHA && (float) $l->kredit === 140000.0));

        // Nota transaksi kedua memakai nomor berikutnya.
        $sale2 = $layanan->buatPenjualan([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-11',
            'bayar' => 70000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 1]],
        ], $kasir->id);
        $this->assertSame('JUAL-2024-000002', $sale2->nomor);
        $this->assertEqualsWithDelta(7, $this->produk->fresh()->stok, 0.01);
    }

    public function test_penjualan_menolak_stok_kurang_dan_bayar_kurang(): void
    {
        $kasir = $this->pengguna('kasir');
        $layanan = app(BusinessService::class);

        try {
            $layanan->buatPenjualan([
                'business_unit_id' => $this->unit->id,
                'tanggal' => '2024-07-10',
                'bayar' => 10000000,
                'items' => [['product_id' => $this->produk->id, 'qty' => 11]],
            ], $kasir->id);
            $this->fail('Stok kurang seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        try {
            $layanan->buatPenjualan([
                'business_unit_id' => $this->unit->id,
                'tanggal' => '2024-07-10',
                'bayar' => 50000,
                'items' => [['product_id' => $this->produk->id, 'qty' => 1]],
            ], $kasir->id);
            $this->fail('Bayar kurang seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bayar', $e->errors());
        }

        $this->assertSame(0, Sale::count());
        $this->assertEqualsWithDelta(10, $this->produk->fresh()->stok, 0.01);
        $this->assertSame(0, Journal::count());

        // Lewat halaman penjualan: stok kurang mengembalikan error validasi.
        $this->actingAs($kasir)->from('/unit-usaha/penjualan/baru')->post('/unit-usaha/penjualan', [
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-10',
            'bayar' => 1000000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 99]],
        ])->assertSessionHasErrors('items');
    }

    public function test_halaman_penjualan_struk_32_kolom_dan_nota_a4(): void
    {
        $kasir = $this->pengguna('kasir');
        $sale = app(BusinessService::class)->buatPenjualan([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-10',
            'nama_pembeli' => 'Bapak Budi',
            'bayar' => 150000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 2]],
        ], $kasir->id);

        $this->actingAs($kasir)->get('/unit-usaha/penjualan/baru')->assertOk();

        // Simpan penjualan lewat halaman: redirect ke detail dan tercatat di log aktivitas.
        $this->actingAs($kasir)->post('/unit-usaha/penjualan', [
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-12',
            'nama_pembeli' => 'Ibu Rina',
            'bayar' => 80000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 1]],
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseHas('sales', ['nama_pembeli' => 'Ibu Rina', 'total' => 70000, 'kembalian' => 10000]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'penjualan_unit_usaha']);

        $this->actingAs($kasir)->get('/unit-usaha/penjualan')->assertOk()->assertSee($sale->nomor);
        $this->actingAs($kasir)->get('/unit-usaha/penjualan/'.$sale->id)->assertOk()->assertSee('Kembalian');

        // Struk thermal: teks polos dengan lebar maksimal 32 karakter per baris.
        $respon = $this->actingAs($kasir)->get('/unit-usaha/penjualan/'.$sale->id.'/struk');
        $respon->assertOk();
        $this->assertStringContainsString('text/plain', $respon->headers->get('Content-Type'));
        $teks = $respon->getContent();
        $this->assertStringContainsString('TOTAL', $teks);
        $this->assertStringContainsString('KEMBALI', $teks);
        $this->assertStringContainsString($sale->nomor, $teks);
        foreach (explode("\n", rtrim($teks)) as $baris) {
            $this->assertLessThanOrEqual(32, mb_strlen($baris), 'Baris struk melebihi 32 karakter: '.$baris);
        }

        // Nota A4: memakai layout cetak berkop.
        $this->actingAs($kasir)->get('/unit-usaha/penjualan/'.$sale->id.'/nota')
            ->assertOk()
            ->assertSee('NOTA PENJUALAN')
            ->assertSee('Cetak / Simpan PDF');
    }

    public function test_void_oleh_bendahara_mengembalikan_stok_dan_jurnal_penjualan_dibalik(): void
    {
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $sale = app(BusinessService::class)->buatPenjualan([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-10',
            'bayar' => 140000,
            'items' => [['product_id' => $this->produk->id, 'qty' => 2]],
        ], $kasir->id);
        $this->assertEqualsWithDelta(8, $this->produk->fresh()->stok, 0.01);

        $this->actingAs($kasir)->post('/unit-usaha/penjualan/'.$sale->id.'/void', ['alasan' => 'Coba void kasir'])
            ->assertForbidden();

        $this->actingAs($bendahara)->post('/unit-usaha/penjualan/'.$sale->id.'/void', ['alasan' => 'Salah input jumlah'])
            ->assertRedirect(route('business.sales.show', $sale))
            ->assertSessionHas('status');

        $sale->refresh();
        $this->assertSame('void', $sale->status);
        $this->assertSame($bendahara->id, $sale->void_by);
        $this->assertEqualsWithDelta(10, $this->produk->fresh()->stok, 0.01);

        $asal = Journal::where('sumber', 'unit_usaha')->where('referensi', $sale->nomor)->firstOrFail();
        $balik = Journal::where('jurnal_asal_id', $asal->id)->firstOrFail();
        $this->assertEqualsWithDelta($balik->lines->sum('debit'), $balik->lines->sum('kredit'), 0.01);

        // Void kedua ditolak.
        $this->actingAs($bendahara)->post('/unit-usaha/penjualan/'.$sale->id.'/void', ['alasan' => 'Ulang void'])
            ->assertSessionHasErrors('sale');

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'void_penjualan']);
    }

    public function test_pembelian_menambah_stok_dan_pembuatan_jurnal_seimbang(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $layanan = app(BusinessService::class);

        $purchase = $layanan->buatPembelian([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-05',
            'supplier' => 'UD Pangan',
            'items' => [['product_id' => $this->produk->id, 'qty' => 5, 'harga' => 62000]],
        ], $bendahara->id);

        $this->assertMatchesRegularExpression('/^PBL-2024-\d{4}$/', $purchase->nomor);
        $this->assertEqualsWithDelta(310000, $purchase->total, 0.01);
        $this->assertEqualsWithDelta(15, $this->produk->fresh()->stok, 0.01);
        $this->assertEqualsWithDelta(62000, (float) $this->produk->fresh()->harga_beli, 0.01);

        $jurnal = Journal::with('lines.account')->where('sumber', 'unit_usaha')->where('referensi', $purchase->nomor)->firstOrFail();
        $this->assertEqualsWithDelta(310000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(310000, $jurnal->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::PERSEDIAAN && (float) $l->debit === 310000.0));
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::KAS && (float) $l->kredit === 310000.0));

        $this->actingAs($bendahara)->get('/unit-usaha/pembelian')->assertOk()->assertSee($purchase->nomor);
        $this->actingAs($bendahara)->get('/unit-usaha/pembelian/baru')->assertOk();
        $this->assertSame(1, Purchase::count());
    }

    public function test_setoran_dan_penyesuaian_stok(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $layanan = app(BusinessService::class);

        $deposit = $layanan->setoran([
            'business_unit_id' => $this->unit->id,
            'tanggal' => '2024-07-15',
            'jumlah' => 500000,
            'keterangan' => 'Setoran harian',
        ], $bendahara->id);

        $this->assertMatchesRegularExpression('/^STU-2024-\d{4}$/', $deposit->nomor);
        $jurnal = Journal::with('lines.account')->where('sumber', 'unit_usaha')->where('referensi', $deposit->nomor)->firstOrFail();
        $this->assertEqualsWithDelta(500000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(500000, $jurnal->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::BANK && (float) $l->debit === 500000.0));

        $this->actingAs($bendahara)->post('/unit-usaha/setoran', [
            'business_unit_id' => $this->unit->id, 'tanggal' => '2024-07-16', 'jumlah' => 100000, 'keterangan' => 'Setoran kedua',
        ])->assertRedirect(route('business.deposits.index'));
        $this->assertSame(2, CashDeposit::count());

        // Penyesuaian stok keluar dan masuk.
        $this->actingAs($bendahara)->post('/unit-usaha/stok', [
            'business_unit_id' => $this->unit->id, 'product_id' => $this->produk->id,
            'tanggal' => '2024-07-17', 'jenis' => 'keluar', 'qty' => 3, 'alasan' => 'Beras rusak',
        ])->assertRedirect(route('business.adjustments.index'));
        $this->assertEqualsWithDelta(7, $this->produk->fresh()->stok, 0.01);

        $this->actingAs($bendahara)->from('/unit-usaha/stok')->post('/unit-usaha/stok', [
            'business_unit_id' => $this->unit->id, 'product_id' => $this->produk->id,
            'tanggal' => '2024-07-18', 'jenis' => 'keluar', 'qty' => 99, 'alasan' => 'Tidak cukup',
        ])->assertSessionHasErrors('qty');

        $this->actingAs($bendahara)->get('/unit-usaha/stok')->assertOk()->assertSee('Beras rusak');
        $this->actingAs($bendahara)->get('/unit-usaha/setoran')->assertOk()->assertSee($deposit->nomor);
    }
}
