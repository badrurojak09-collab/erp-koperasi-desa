<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Journal;
use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\UmkmPayment;
use App\Models\UmkmProduct;
use App\Services\AccountingService;
use App\Services\UmkmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UmkmTest extends TestCase
{
    use RefreshDatabase;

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
    }

    protected function mitra(array $data = []): UmkmPartner
    {
        return UmkmPartner::create(array_merge([
            'nama_umkm' => 'Kripik Bu Siti',
            'nama_pemilik' => 'Siti Rohmah',
            'alamat' => 'Dusun Krajan No. 12',
            'desa' => 'Sukamaju',
            'rt' => '001',
            'rw' => '002',
            'no_hp' => '081234500101',
            'jenis_usaha' => 'Makanan Ringan',
            'keterangan' => 'Produksi rumahan',
            'aktif' => true,
        ], $data));
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataBarangMasuk(int $umkmId, array $ubah = []): array
    {
        return array_merge([
            'umkm_id' => $umkmId,
            'tanggal' => '2026-03-10',
            'bayar_langsung' => 0,
            'metode_bayar' => '',
            'catatan' => 'Pasokan awal',
            'items' => [
                ['nama_barang' => 'Kripik Singkong', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 10, 'harga_modal' => 9000, 'harga_jual' => 12000],
                ['nama_barang' => 'Kripik Pisang', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 5, 'harga_modal' => 10000, 'harga_jual' => 15000],
            ],
        ], $ubah);
    }

    public function test_kelola_umkm_pencarian_filter_dan_nonaktifkan(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/umkm')->assertOk()->assertSee('UMKM Binaan');
        $this->actingAs($bendahara)->get('/umkm/mitra/baru')->assertOk()->assertSee('Tambah UMKM Binaan');

        $this->actingAs($bendahara)->post('/umkm/mitra', [
            'nama_umkm' => 'Kripik Bu Siti', 'nama_pemilik' => 'Siti Rohmah',
            'alamat' => 'Dusun Krajan No. 12', 'desa' => 'Sukamaju', 'rt' => '001', 'rw' => '002',
            'no_hp' => '081234500101', 'jenis_usaha' => 'Makanan Ringan', 'keterangan' => 'Produksi rumahan',
            'aktif' => '1',
        ])->assertRedirect(route('umkm.index'));
        $this->assertDatabaseHas('umkm_partners', ['nama_umkm' => 'Kripik Bu Siti', 'aktif' => 1]);

        $this->mitra(['nama_umkm' => 'Kopi Lereng', 'nama_pemilik' => 'Agus Setiawan', 'jenis_usaha' => 'Kopi']);
        $kripik = UmkmPartner::where('nama_umkm', 'Kripik Bu Siti')->firstOrFail();

        $this->actingAs($bendahara)->get('/umkm?q=Kripik')->assertOk()->assertSee('Kripik Bu Siti')->assertDontSee('Kopi Lereng');
        $this->actingAs($bendahara)->get('/umkm?jenis=Kopi')->assertOk()->assertSee('Kopi Lereng')->assertDontSee('Kripik Bu Siti');

        $this->actingAs($bendahara)->get('/umkm/mitra/'.$kripik->id.'/ubah')->assertOk()->assertSee('Ubah UMKM Kripik Bu Siti');
        $this->actingAs($bendahara)->put('/umkm/mitra/'.$kripik->id, [
            'nama_umkm' => 'Kripik Bu Siti', 'nama_pemilik' => 'Siti Rohmah', 'desa' => 'Sukamaju',
            'jenis_usaha' => 'Makanan Ringan', 'no_hp' => '081299999999', 'aktif' => '1',
        ])->assertRedirect(route('umkm.index'));
        $this->assertSame('081299999999', $kripik->fresh()->no_hp);

        $this->actingAs($bendahara)->post('/umkm/mitra/'.$kripik->id.'/status')->assertRedirect();
        $this->assertFalse($kripik->fresh()->aktif);
        $this->actingAs($bendahara)->get('/umkm?status=nonaktif')->assertOk()->assertSee('Kripik Bu Siti')->assertDontSee('Kopi Lereng');
        $this->actingAs($bendahara)->get('/umkm?status=aktif')->assertOk()->assertSee('Kopi Lereng')->assertDontSee('Kripik Bu Siti');

        $this->actingAs($bendahara)->post('/umkm/mitra/'.$kripik->id.'/status');
        $this->assertTrue($kripik->fresh()->aktif);
    }

    public function test_barang_masuk_nomor_otomatis_total_stok_harga_modal_dan_jurnal_seimbang(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $umkm = $this->mitra();

        $this->actingAs($bendahara)->get('/umkm/barang-masuk/baru')->assertOk()->assertSee('Barang Masuk dari UMKM');

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'bayar_langsung' => 100000, 'metode_bayar' => 'tunai',
        ]))->assertRedirect();

        $receipt = UmkmGoodsReceipt::with('items', 'payments')->firstOrFail();
        $this->assertSame('BM-2026-000001', $receipt->nomor);
        $this->assertEqualsWithDelta(140000, $receipt->total, 0.01);
        $this->assertEqualsWithDelta(100000, $receipt->bayar_langsung, 0.01);
        $this->assertEqualsWithDelta(40000, $receipt->sisa(), 0.01);
        $this->assertSame('sebagian', $receipt->status());
        $this->assertCount(2, $receipt->items);
        $this->assertEqualsWithDelta(90000, $receipt->items[0]->subtotal, 0.01);
        $this->assertEqualsWithDelta(50000, $receipt->items[1]->subtotal, 0.01);

        $kripik = UmkmProduct::where('nama', 'Kripik Singkong')->firstOrFail();
        $this->assertEqualsWithDelta(10, $kripik->stok, 0.01);
        $this->assertEqualsWithDelta(9000, $kripik->harga_modal_terakhir, 0.01);
        $this->assertEqualsWithDelta(9000, $kripik->harga_modal_rata, 0.01);
        $this->assertEqualsWithDelta(12000, $kripik->harga_jual, 0.01);

        // Jurnal barang masuk: Persediaan (debit) = Kas (kredit) + Utang Usaha (kredit).
        $jurnal = Journal::with('lines.account')->where('sumber', 'umkm')->where('referensi', $receipt->nomor)->firstOrFail();
        $this->assertEqualsWithDelta(140000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(140000, $jurnal->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::PERSEDIAAN && (float) $l->debit === 140000.0));
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::KAS && (float) $l->kredit === 100000.0));
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::UTANG_USAHA && (float) $l->kredit === 40000.0));

        // Barang masuk kedua: stok bertambah, harga modal rata-rata tertimbang, harga terakhir berganti.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk', [
            'umkm_id' => $umkm->id, 'tanggal' => '2026-03-15', 'bayar_langsung' => 0, 'metode_bayar' => '',
            'items' => [
                ['nama_barang' => 'kripik singkong', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 10, 'harga_modal' => 11000, 'harga_jual' => 14000],
                ['nama_barang' => 'Kopi Bubuk 200g', 'kategori' => 'Kopi', 'satuan' => 'bungkus', 'qty' => 2, 'harga_modal' => 20000, 'harga_jual' => 30000],
            ],
        ])->assertRedirect();

        $receipt2 = UmkmGoodsReceipt::where('nomor', 'BM-2026-000002')->firstOrFail();
        $this->assertEqualsWithDelta(150000, $receipt2->total, 0.01);
        $this->assertSame('belum_bayar', $receipt2->status());

        $kripik->refresh();
        $this->assertEqualsWithDelta(20, $kripik->stok, 0.01);
        $this->assertEqualsWithDelta(11000, $kripik->harga_modal_terakhir, 0.01);
        $this->assertEqualsWithDelta(10000, $kripik->harga_modal_rata, 0.01);
        $this->assertEqualsWithDelta(14000, $kripik->harga_jual, 0.01);
        $this->assertEqualsWithDelta(4000, $kripik->margin(), 0.01);
        $this->assertEqualsWithDelta(40, $kripik->marginPersen(), 0.01);

        $jurnal2 = Journal::with('lines.account')->where('sumber', 'umkm')->where('referensi', $receipt2->nomor)->firstOrFail();
        $this->assertEqualsWithDelta(150000, $jurnal2->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(150000, $jurnal2->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal2->lines->contains(fn ($l) => $l->account->kode === AccountingService::UTANG_USAHA && (float) $l->kredit === 150000.0));

        // Bayar langsung penuh via transfer: Bank (kredit) dan tanpa utang.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk', [
            'umkm_id' => $umkm->id, 'tanggal' => '2026-03-16', 'bayar_langsung' => 45000, 'metode_bayar' => 'transfer',
            'items' => [
                ['nama_barang' => 'Madu Hutan 250ml', 'kategori' => 'Madu', 'satuan' => 'botol', 'qty' => 1, 'harga_modal' => 45000, 'harga_jual' => 60000],
            ],
        ])->assertRedirect();
        $receipt3 = UmkmGoodsReceipt::where('nomor', 'BM-2026-000003')->firstOrFail();
        $this->assertSame('lunas', $receipt3->status());
        $jurnal3 = Journal::with('lines.account')->where('sumber', 'umkm')->where('referensi', $receipt3->nomor)->firstOrFail();
        $this->assertTrue($jurnal3->lines->contains(fn ($l) => $l->account->kode === AccountingService::BANK && (float) $l->kredit === 45000.0));
        $this->assertFalse($jurnal3->lines->contains(fn ($l) => $l->account->kode === AccountingService::UTANG_USAHA));

        foreach (Journal::with('lines')->get() as $j) {
            $this->assertEqualsWithDelta($j->lines->sum('debit'), $j->lines->sum('kredit'), 0.01);
        }
    }

    public function test_validasi_harga_modal_dan_harga_jual_wajib_positif(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $umkm = $this->mitra();

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'items' => [
                ['nama_barang' => 'Kripik Singkong', 'kategori' => '', 'satuan' => 'bungkus', 'qty' => 10, 'harga_modal' => 0, 'harga_jual' => 12000],
            ],
        ]))->assertSessionHasErrors('items.0.harga_modal');

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'items' => [
                ['nama_barang' => 'Kripik Singkong', 'kategori' => '', 'satuan' => 'bungkus', 'qty' => 10, 'harga_modal' => 9000, 'harga_jual' => 0],
            ],
        ]))->assertSessionHasErrors('items.0.harga_jual');

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'items' => [
                ['nama_barang' => 'Kripik Singkong', 'kategori' => '', 'satuan' => 'bungkus', 'qty' => 0, 'harga_modal' => 9000, 'harga_jual' => 12000],
            ],
        ]))->assertSessionHasErrors('items.0.qty');

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'items' => [
                ['nama_barang' => '', 'kategori' => '', 'satuan' => '', 'qty' => 10, 'harga_modal' => 9000, 'harga_jual' => 12000],
            ],
        ]))->assertSessionHasErrors('items.0.nama_barang');

        // Bayar langsung melebihi total ditolak.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'bayar_langsung' => 999999, 'metode_bayar' => 'tunai',
        ]))->assertSessionHasErrors('bayar_langsung');

        // Bayar langsung tanpa metode ditolak.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'bayar_langsung' => 50000, 'metode_bayar' => '',
        ]))->assertSessionHasErrors('metode_bayar');

        // UMKM nonaktif ditolak.
        $nonaktif = $this->mitra(['nama_umkm' => 'UMKM Nonaktif', 'aktif' => false]);
        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($nonaktif->id))
            ->assertSessionHasErrors('umkm_id');

        $this->assertSame(0, UmkmGoodsReceipt::count());
        $this->assertSame(0, UmkmProduct::count());
        $this->assertSame(0, Journal::where('sumber', 'umkm')->count());
    }

    public function test_pembayaran_sebagian_penuh_tolak_lebih_bayar_dan_jurnal(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $umkm = $this->mitra();

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', [
            'umkm_id' => $umkm->id, 'tanggal' => '2026-04-01', 'bayar_langsung' => 0, 'metode_bayar' => '',
            'items' => [
                ['nama_barang' => 'Batik Tulis 2m', 'kategori' => 'Batik', 'satuan' => 'kain', 'qty' => 10, 'harga_modal' => 50000, 'harga_jual' => 75000],
                ['nama_barang' => 'Kemeja Batik', 'kategori' => 'Batik', 'satuan' => 'pcs', 'qty' => 10, 'harga_modal' => 50000, 'harga_jual' => 80000],
            ],
        ])->assertRedirect();
        $receipt = UmkmGoodsReceipt::firstOrFail();
        $this->assertEqualsWithDelta(1000000, $receipt->total, 0.01);
        $this->assertSame('belum_bayar', $receipt->status());

        $this->actingAs($bendahara)->get('/umkm/barang-masuk/'.$receipt->id)->assertOk()->assertSee('Belum Bayar')->assertSee('Catat Pembayaran ke UMKM');

        // Bayar sebagian 400.000 tunai.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk/'.$receipt->id.'/bayar', [
            'tanggal' => '2026-04-05', 'jumlah' => 400000, 'metode' => 'tunai', 'catatan' => 'Angsuran pertama',
        ])->assertRedirect(route('umkm.receipts.show', $receipt));

        $payment1 = UmkmPayment::firstOrFail();
        $this->assertSame('KWT-2026-000001', $payment1->nomor_kwitansi);
        $this->assertEqualsWithDelta(400000, $payment1->jumlah, 0.01);
        $this->assertEqualsWithDelta(600000, $receipt->fresh()->sisa(), 0.01);
        $this->assertSame('sebagian', $receipt->fresh()->status());

        $jurnal1 = Journal::with('lines.account')->where('sumber', 'umkm')->where('referensi', 'KWT-2026-000001')->firstOrFail();
        $this->assertEqualsWithDelta(400000, $jurnal1->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(400000, $jurnal1->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal1->lines->contains(fn ($l) => $l->account->kode === AccountingService::UTANG_USAHA && (float) $l->debit === 400000.0));
        $this->assertTrue($jurnal1->lines->contains(fn ($l) => $l->account->kode === AccountingService::KAS && (float) $l->kredit === 400000.0));

        // Tolak bayar lebih dari sisa utang.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk/'.$receipt->id.'/bayar', [
            'tanggal' => '2026-04-06', 'jumlah' => 700000, 'metode' => 'tunai',
        ])->assertSessionHasErrors('jumlah');
        $this->assertSame(1, UmkmPayment::count());
        $this->assertEqualsWithDelta(600000, $receipt->fresh()->sisa(), 0.01);

        // Pelunasan 600.000 transfer.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk/'.$receipt->id.'/bayar', [
            'tanggal' => '2026-04-10', 'jumlah' => 600000, 'metode' => 'transfer', 'catatan' => 'Pelunasan',
        ])->assertRedirect(route('umkm.receipts.show', $receipt));

        $payment2 = UmkmPayment::where('nomor_kwitansi', 'KWT-2026-000002')->firstOrFail();
        $this->assertEqualsWithDelta(600000, $payment2->jumlah, 0.01);
        $this->assertEqualsWithDelta(0, $receipt->fresh()->sisa(), 0.01);
        $this->assertSame('lunas', $receipt->fresh()->status());

        $jurnal2 = Journal::with('lines.account')->where('sumber', 'umkm')->where('referensi', 'KWT-2026-000002')->firstOrFail();
        $this->assertTrue($jurnal2->lines->contains(fn ($l) => $l->account->kode === AccountingService::UTANG_USAHA && (float) $l->debit === 600000.0));
        $this->assertTrue($jurnal2->lines->contains(fn ($l) => $l->account->kode === AccountingService::BANK && (float) $l->kredit === 600000.0));

        // Transaksi lunas tidak dapat dibayar lagi.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk/'.$receipt->id.'/bayar', [
            'tanggal' => '2026-04-11', 'jumlah' => 1000, 'metode' => 'tunai',
        ])->assertSessionHasErrors('receipt');
        $this->assertSame(2, UmkmPayment::count());

        // Tolak jumlah negatif/nol lewat validasi controller.
        $this->actingAs($bendahara)->post('/umkm/barang-masuk/'.$receipt->id.'/bayar', [
            'tanggal' => '2026-04-11', 'jumlah' => 0, 'metode' => 'tunai',
        ])->assertSessionHasErrors('jumlah');

        // Sisa utang per UMKM nol setelah lunas, dan halaman pembayaran menampilkan riwayat.
        $this->assertEqualsWithDelta(0, $umkm->fresh()->totalUtang(), 0.01);
        $this->actingAs($bendahara)->get('/umkm/pembayaran')->assertOk()->assertSee('KWT-2026-000001')->assertSee('KWT-2026-000002')->assertSee('Kripik Bu Siti');
        $this->actingAs($bendahara)->get('/umkm/barang-masuk?status=lunas')->assertOk()->assertSee($receipt->nomor);
    }

    public function test_cetak_tanda_terima_dan_kwitansi_berkop(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $umkm = $this->mitra();

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', [
            'umkm_id' => $umkm->id, 'tanggal' => '2026-05-10', 'bayar_langsung' => 0, 'metode_bayar' => '',
            'catatan' => 'Titip jual',
            'items' => [
                ['nama_barang' => 'Kripik Singkong', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 50, 'harga_modal' => 9000, 'harga_jual' => 12000],
                ['nama_barang' => 'Kripik Pisang', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 5, 'harga_modal' => 10000, 'harga_jual' => 15000],
            ],
        ])->assertRedirect();
        $receipt = UmkmGoodsReceipt::firstOrFail();

        $this->actingAs($bendahara)->post('/umkm/barang-masuk/'.$receipt->id.'/bayar', [
            'tanggal' => '2026-05-12', 'jumlah' => 400000, 'metode' => 'tunai', 'catatan' => 'Angsuran',
        ])->assertRedirect();
        $payment = UmkmPayment::firstOrFail();

        $tanda = $this->actingAs($bendahara)->get('/umkm/barang-masuk/'.$receipt->id.'/tanda-terima');
        $tanda->assertOk()
            ->assertSee('TANDA TERIMA BARANG MASUK')
            ->assertSee($receipt->nomor)
            ->assertSee('Kripik Bu Siti')
            ->assertSee('Siti Rohmah')
            ->assertSee('Kripik Singkong')
            ->assertSee('Rp 500.000')
            ->assertSee('Lima ratus ribu rupiah')
            ->assertSee('Penerima, Koperasi')
            ->assertSee('Penyerah, UMKM')
            ->assertSee('ttd-wilayah', false)
            ->assertSee('doc-title', false)
            ->assertSee('Cetak / Simpan PDF');
        $htmlTanda = $tanda->getContent();
        $this->assertStringContainsString('print-toolbar', $htmlTanda);
        $this->assertStringContainsString('KOPERASI DESA SUKAMAJU SEJAHTERA', strtoupper($htmlTanda));

        $kwitansi = $this->actingAs($bendahara)->get('/umkm/pembayaran/'.$payment->id.'/kwitansi');
        $kwitansi->assertOk()
            ->assertSee('KWITANSI PEMBAYARAN PEMASOK UMKM')
            ->assertSee('KWT-2026-000001')
            ->assertSee('KWITANSI', false)
            ->assertSee('Rp 400.000')
            ->assertSee('Empat ratus ribu rupiah')
            ->assertSee('Barang masuk dari UMKM nomor '.$receipt->nomor)
            ->assertSee('Bendahara Koperasi')
            ->assertSee('Penerima, UMKM')
            ->assertSee('Siti Rohmah')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('doc-title', false)
            ->assertSee('ttd-wilayah', false);
        $htmlKwitansi = $kwitansi->getContent();
        $this->assertStringContainsString('print-toolbar', $htmlKwitansi);
        $this->assertStringContainsString('KOPERASI DESA SUKAMAJU SEJAHTERA', strtoupper($htmlKwitansi));
    }

    public function test_harga_jual_dan_stok_opname_barang_umkm(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $umkm = $this->mitra();
        $layanan = app(UmkmService::class);

        $receipt = $layanan->buatBarangMasuk(array_merge($this->dataBarangMasuk($umkm->id), [
            'items' => [
                ['nama_barang' => 'Kripik Singkong', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'qty' => 10, 'harga_modal' => 9000, 'harga_jual' => 12000],
            ],
        ]), $bendahara->id);
        $produk = UmkmProduct::where('nama', 'Kripik Singkong')->firstOrFail();

        $this->actingAs($bendahara)->get('/umkm/barang')->assertOk()
            ->assertSee('Kripik Singkong')
            ->assertSee('Rp 9.000')
            ->assertSee('Rp 12.000');

        $this->actingAs($bendahara)->get('/umkm/barang/'.$produk->id.'/ubah')->assertOk()->assertSee('Ubah Harga Jual')->assertSee('Stok Opname');

        $this->actingAs($bendahara)->put('/umkm/barang/'.$produk->id, ['harga_jual' => 15000])->assertRedirect(route('umkm.products.index'));
        $this->assertEqualsWithDelta(15000, $produk->fresh()->harga_jual, 0.01);

        $this->actingAs($bendahara)->put('/umkm/barang/'.$produk->id, ['harga_jual' => 0])->assertSessionHasErrors('harga_jual');
        $this->actingAs($bendahara)->put('/umkm/barang/'.$produk->id, ['harga_jual' => -100])->assertSessionHasErrors('harga_jual');
        $this->assertEqualsWithDelta(15000, $produk->fresh()->harga_jual, 0.01);

        // Stok opname: stok sistem 10, fisik 8, selisih -2.
        $this->actingAs($bendahara)->post('/umkm/barang/'.$produk->id.'/opname', [
            'tanggal' => '2026-03-20', 'stok_fisik' => 8, 'catatan' => 'Dua bungkus rusak',
        ])->assertRedirect(route('umkm.products.edit', $produk));
        $this->assertEqualsWithDelta(8, $produk->fresh()->stok, 0.01);
        $this->assertDatabaseHas('umkm_stock_opnames', ['product_id' => $produk->id, 'stok_sebelum' => 10, 'stok_fisik' => 8, 'selisih' => -2]);
        $this->actingAs($bendahara)->get('/umkm/barang/'.$produk->id.'/ubah')->assertOk()->assertSee('Riwayat Stok Opname')->assertSee('Dua bungkus rusak');

        $this->actingAs($bendahara)->post('/umkm/barang/'.$produk->id.'/opname', [
            'tanggal' => '2026-03-21', 'stok_fisik' => -1, 'catatan' => '',
        ])->assertSessionHasErrors('stok_fisik');

        // Service menolak stok opname negatif juga saat dipanggil langsung.
        try {
            $layanan->opname($produk, ['tanggal' => '2026-03-21', 'stok_fisik' => -5], $bendahara->id);
            $this->fail('Stok opname negatif seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stok_fisik', $e->errors());
        }
        $this->assertEqualsWithDelta(8, $produk->fresh()->stok, 0.01);
        $this->assertSame(0, $receipt->payments()->count());
    }

    public function test_laporan_umkm_filter_periode_dan_cetak_berkop(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $umkm = $this->mitra();

        $this->actingAs($bendahara)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, [
            'tanggal' => '2026-03-10', 'bayar_langsung' => 40000, 'metode_bayar' => 'tunai',
        ]))->assertRedirect();
        $receipt = UmkmGoodsReceipt::firstOrFail();
        $this->actingAs($bendahara)->post('/umkm/barang-masuk/'.$receipt->id.'/bayar', [
            'tanggal' => '2026-03-20', 'jumlah' => 50000, 'metode' => 'tunai',
        ])->assertRedirect();

        $this->actingAs($bendahara)->get('/umkm/laporan?dari=2026-01-01&sampai=2026-12-31')->assertOk()
            ->assertSee('Laporan UMKM')
            ->assertSee('Daftar UMKM')
            ->assertSee('Rekap Barang Masuk per Periode')
            ->assertSee('Rekap Utang dan Pembayaran ke Pemasok')
            ->assertSee('Kripik Bu Siti')
            ->assertSee($receipt->nomor)
            ->assertSee('KWT-2026-000001');

        // Filter periode yang tidak memuat transaksi menyembunyikan rekap barang masuk & pembayaran.
        $this->actingAs($bendahara)->get('/umkm/laporan?dari=2025-01-01&sampai=2025-01-31')->assertOk()
            ->assertSee('Kripik Bu Siti')
            ->assertDontSee($receipt->nomor);

        // Filter per UMKM.
        $lain = $this->mitra(['nama_umkm' => 'Kopi Lereng', 'nama_pemilik' => 'Agus Setiawan']);
        $this->actingAs($bendahara)->get('/umkm/laporan?umkm='.$lain->id.'&dari=2026-01-01&sampai=2026-12-31')->assertOk()->assertSee('Kopi Lereng')->assertDontSee($receipt->nomor);

        $cetak = $this->actingAs($bendahara)->get('/umkm/laporan/cetak?dari=2026-01-01&sampai=2026-12-31');
        $cetak->assertOk()
            ->assertSee('LAPORAN UMKM BINAAN')
            ->assertSee('Kripik Bu Siti')
            ->assertSee('KWT-2026-000001')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('doc-title', false)
            ->assertSee('ttd-wilayah', false);
        $html = $cetak->getContent();
        $this->assertStringContainsString('print-toolbar', $html);
        $this->assertStringContainsString('KOPERASI DESA SUKAMAJU SEJAHTERA', strtoupper($html));

        $ketua = $this->pengguna('ketua');
        $this->actingAs($ketua)->get('/umkm/laporan')->assertOk();
        $this->actingAs($ketua)->get('/umkm/laporan/cetak')->assertOk();
        $pengawas = $this->pengguna('pengawas');
        $this->actingAs($pengawas)->get('/umkm/laporan')->assertOk();
        $this->actingAs($pengawas)->get('/umkm/laporan/cetak')->assertOk();
    }

    public function test_hak_akses_modul_umkm(): void
    {
        $umkm = $this->mitra();

        // Pengurus dan kasir: lihat data UMKM dan tambah barang masuk.
        foreach (['pengurus', 'kasir'] as $role) {
            $user = $this->pengguna($role);
            $this->actingAs($user)->get('/umkm')->assertOk();
            $this->actingAs($user)->get('/umkm/barang')->assertOk();
            $this->actingAs($user)->get('/umkm/barang-masuk')->assertOk();
            $this->actingAs($user)->get('/umkm/barang-masuk/baru')->assertOk();
            $this->actingAs($user)->get('/umkm/pembayaran')->assertOk();

            $this->actingAs($user)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id, ['tanggal' => '2026-03-11']))->assertRedirect();

            $this->actingAs($user)->get('/umkm/mitra/baru')->assertForbidden();
            $this->actingAs($user)->post('/umkm/mitra', ['nama_umkm' => 'X', 'nama_pemilik' => 'Y'])->assertForbidden();
            $this->actingAs($user)->post('/umkm/barang-masuk/'.UmkmGoodsReceipt::firstOrFail()->id.'/bayar', [
                'tanggal' => '2026-03-12', 'jumlah' => 10000, 'metode' => 'tunai',
            ])->assertForbidden();
            $this->actingAs($user)->get('/umkm/laporan')->assertForbidden();
            $this->actingAs($user)->get('/umkm/laporan/cetak')->assertForbidden();
        }

        // Pengawas dan ketua: lihat laporan dan cetak, tidak boleh kelola.
        $ketua = $this->pengguna('ketua');
        $pengawas = $this->pengguna('pengawas');
        foreach ([$ketua, $pengawas] as $user) {
            $this->actingAs($user)->get('/umkm/laporan')->assertOk();
            $this->actingAs($user)->get('/umkm/laporan/cetak')->assertOk();
            $this->actingAs($user)->get('/umkm')->assertForbidden();
            $this->actingAs($user)->get('/umkm/barang-masuk/baru')->assertForbidden();
            $this->actingAs($user)->post('/umkm/barang-masuk', $this->dataBarangMasuk($umkm->id))->assertForbidden();
            $this->actingAs($user)->post('/umkm/mitra', ['nama_umkm' => 'X', 'nama_pemilik' => 'Y'])->assertForbidden();
        }

        // Bendahara tidak boleh membuat/mengelola? Bendahara kelola semua.
        $bendahara = $this->pengguna('bendahara');
        $this->actingAs($bendahara)->get('/umkm/mitra/baru')->assertOk();
        $this->actingAs($bendahara)->get('/umkm/laporan')->assertOk();

        // Super admin semua.
        $admin = $this->pengguna('super_admin');
        $this->actingAs($admin)->get('/umkm')->assertOk();
        $this->actingAs($admin)->get('/umkm/mitra/baru')->assertOk();
        $this->actingAs($admin)->get('/umkm/barang-masuk/baru')->assertOk();
        $this->actingAs($admin)->get('/umkm/laporan')->assertOk();

        // Menu sidebar UMKM mengikuti izin.
        $kasir = $this->pengguna('kasir');
        $this->actingAs($kasir)->get('/dasbor')->assertOk()->assertSee('UMKM')->assertSee('Daftar UMKM')->assertSee('Barang Masuk UMKM')->assertDontSee('Laporan UMKM');
        $this->actingAs($ketua)->get('/dasbor')->assertOk()->assertSee('Laporan UMKM')->assertDontSee('Daftar UMKM');
        $this->actingAs($pengawas)->get('/dasbor')->assertOk()->assertSee('Laporan UMKM');
    }
}
