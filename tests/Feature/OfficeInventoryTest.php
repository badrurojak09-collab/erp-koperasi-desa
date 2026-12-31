<?php

namespace Tests\Feature;

use App\Models\OfficeIssue;
use App\Models\OfficeItem;
use App\Models\OfficeReceipt;
use App\Models\OfficeRequest;
use App\Models\OfficeStockAdjustment;
use App\Models\OfficeStockMovement;
use App\Services\OfficeInventoryService;
use Database\Seeders\OfficeInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function barang(array $ubah = []): OfficeItem
    {
        return app(OfficeInventoryService::class)->buatBarang(array_merge([
            'nama' => 'Kertas HVS A4',
            'kategori' => 'atk',
            'satuan' => 'rim',
            'stok_minimum' => 5,
            'stok' => 20,
            'lokasi' => 'Lemari ATK',
        ], $ubah));
    }

    protected function permintaan(OfficeItem $item, float $jumlah = 3, string $unit = 'Unit Simpan Pinjam'): OfficeRequest
    {
        $pengurus = $this->pengguna('pengurus');

        return app(OfficeInventoryService::class)->ajukanPermintaan([
            'tanggal' => '2026-06-10',
            'unit' => $unit,
            'item_id' => $item->id,
            'jumlah' => $jumlah,
            'keperluan' => 'Kebutuhan pelayanan anggota',
        ], $pengurus->id);
    }

    public function test_crud_barang_kode_otomatis_unik_filter_dan_penanda_stok_minimum(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/inventaris/barang/baru')->assertOk()->assertSee('Tambah Barang Kantor');

        $this->actingAs($bendahara)->post('/inventaris/barang', [
            'nama' => 'Spidol Whiteboard',
            'kategori' => 'atk',
            'satuan' => 'buah',
            'stok_minimum' => 8,
            'stok' => 3,
            'lokasi' => 'Meja sekretariat',
        ])->assertRedirect(route('inventory.items.index'))->assertSessionHas('status');

        $item = OfficeItem::firstOrFail();
        $this->assertSame('BRG-0001', $item->kode);
        $this->assertSame('3.00', $item->stok);
        $this->assertTrue($item->stokRendah());
        $this->assertDatabaseHas('office_stock_movements', ['item_id' => $item->id, 'nomor' => 'SALDO-AWAL', 'jenis' => 'masuk']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_barang_kantor']);

        // Kode berikutnya otomatis berurutan.
        $this->actingAs($bendahara)->post('/inventaris/barang', [
            'nama' => 'Map Plastik',
            'kategori' => 'perlengkapan',
            'satuan' => 'buah',
            'stok_minimum' => 2,
            'stok' => 10,
        ])->assertRedirect();
        $this->assertDatabaseHas('office_items', ['kode' => 'BRG-0002', 'nama' => 'Map Plastik']);

        // Kode unik: kode yang sudah dipakai ditolak.
        $this->actingAs($bendahara)->post('/inventaris/barang', [
            'kode' => 'BRG-0001',
            'nama' => 'Barang Duplikat',
            'kategori' => 'atk',
            'satuan' => 'buah',
            'stok_minimum' => 1,
        ])->assertSessionHasErrors('kode');
        $this->assertSame(2, OfficeItem::count());

        // Validasi kategori dan angka.
        $this->actingAs($bendahara)->post('/inventaris/barang', [
            'nama' => '',
            'kategori' => 'tidak-ada',
            'satuan' => '',
            'stok_minimum' => -1,
            'stok' => -5,
        ])->assertSessionHasErrors(['nama', 'kategori', 'satuan', 'stok_minimum', 'stok']);

        // Filter kategori, pencarian, dan penanda stok di bawah minimum.
        $this->actingAs($bendahara)->get('/inventaris/barang?kategori=atk')->assertOk()
            ->assertSee('Spidol Whiteboard')->assertDontSee('Map Plastik');
        $this->actingAs($bendahara)->get('/inventaris/barang?q=spidol')->assertOk()
            ->assertSee('Spidol Whiteboard')->assertDontSee('Map Plastik');
        $this->actingAs($bendahara)->get('/inventaris/barang?rendah=1')->assertOk()
            ->assertSee('Spidol Whiteboard')->assertDontSee('Map Plastik');
        $this->actingAs($bendahara)->get('/inventaris/barang')->assertOk()->assertSee('Stok Menipis');

        // Edit dan hapus.
        $this->actingAs($bendahara)->put('/inventaris/barang/'.$item->id, [
            'kode' => 'BRG-0001',
            'nama' => 'Spidol Whiteboard Baru',
            'kategori' => 'atk',
            'satuan' => 'buah',
            'stok_minimum' => 9,
            'lokasi' => 'Ruang rapat',
            'is_active' => '1',
        ])->assertRedirect(route('inventory.items.index'))->assertSessionHas('status');
        $this->assertDatabaseHas('office_items', ['id' => $item->id, 'nama' => 'Spidol Whiteboard Baru', 'lokasi' => 'Ruang rapat']);

        $baru = $this->barang(['nama' => 'Barang Baru Dihapus', 'stok' => 0]);
        $this->actingAs($bendahara)->delete('/inventaris/barang/'.$baru->id)->assertRedirect(route('inventory.items.index'));
        $this->assertDatabaseMissing('office_items', ['id' => $baru->id]);

        // Barang dengan riwayat stok tidak dapat dihapus.
        $this->actingAs($bendahara)->delete('/inventaris/barang/'.$item->id)->assertSessionHasErrors('barang');
        $this->assertDatabaseHas('office_items', ['id' => $item->id]);
    }

    public function test_penerimaan_barang_menambah_stok_dan_mencatat_mutasi(): void
    {
        $item = $this->barang(['stok' => 10]);
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/inventaris/penerimaan/baru')->assertOk()->assertSee('Catat Penerimaan Barang');

        $this->actingAs($bendahara)->post('/inventaris/penerimaan', [
            'tanggal' => '2026-06-05',
            'item_id' => $item->id,
            'jumlah' => 15,
            'harga_satuan' => 55000,
            'pemasok' => 'Toko ATK Sumber Rejeki',
            'nomor_dokumen' => 'INV-001',
            'keterangan' => 'Pembelian barang',
        ])->assertRedirect(route('inventory.receipts.index'))->assertSessionHas('status');

        $receipt = OfficeReceipt::firstOrFail();
        $this->assertSame('TRM-202606-0001', $receipt->nomor);
        $this->assertSame('25.00', $item->fresh()->stok);
        $this->assertDatabaseHas('office_stock_movements', [
            'item_id' => $item->id,
            'jenis' => 'masuk',
            'nomor' => $receipt->nomor,
            'jumlah_masuk' => 15,
            'stok_sebelum' => 10,
            'stok_sesudah' => 25,
        ]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_penerimaan_barang']);

        // Validasi jumlah <= 0.
        $this->actingAs($bendahara)->post('/inventaris/penerimaan', [
            'tanggal' => '2026-06-05',
            'item_id' => $item->id,
            'jumlah' => 0,
        ])->assertSessionHasErrors('jumlah');
        $this->assertSame(1, OfficeReceipt::count());

        $this->actingAs($bendahara)->get('/inventaris/penerimaan?item_id='.$item->id)->assertOk()
            ->assertSee($receipt->nomor)->assertSee('Toko ATK Sumber Rejeki');
        $this->actingAs($bendahara)->get('/inventaris/barang/'.$item->id)->assertOk()
            ->assertSee('Riwayat Mutasi Stok')->assertSee($receipt->nomor);
    }

    public function test_permintaan_alur_persetujuan_penolakan_dan_penyerahan_mengurangi_stok(): void
    {
        $item = $this->barang(['stok' => 10]);
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengurus = $this->pengguna('pengurus');

        $this->actingAs($pengurus)->get('/inventaris/permintaan/baru')->assertOk();
        $this->actingAs($pengurus)->post('/inventaris/permintaan', [
            'tanggal' => '2026-06-10',
            'unit' => 'Unit Simpan Pinjam',
            'item_id' => $item->id,
            'jumlah' => 4,
            'keperluan' => 'Kebutuhan pencatatan anggota',
        ])->assertRedirect()->assertSessionHas('status');

        $req = OfficeRequest::firstOrFail();
        $this->assertSame('PRM-202606-0001', $req->nomor);
        $this->assertSame('diajukan', $req->status);
        $this->assertSame('10.00', $item->fresh()->stok, 'Permintaan diajukan belum mengurangi stok.');
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ajukan_permintaan_barang']);

        // Bendahara tidak bisa menyerahkan sebelum disetujui.
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req->id.'/serahkan', ['penerima' => 'Budi'])->assertSessionHasErrors('status');

        // Ketua menyetujui.
        $this->actingAs($ketua)->post('/inventaris/permintaan/'.$req->id.'/setujui')->assertRedirect()->assertSessionHas('status');
        $req->refresh();
        $this->assertSame('disetujui', $req->status);
        $this->assertNotNull($req->disetujui_at);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'setujui_permintaan_barang']);

        // Tidak bisa disetujui dua kali.
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req->id.'/setujui')->assertSessionHasErrors('status');

        // Bendahara menyerahkan barang, stok berkurang, penerima tercatat.
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req->id.'/serahkan', [
            'penerima' => 'Rina Kusumawati',
        ])->assertRedirect()->assertSessionHas('status');
        $req->refresh();
        $this->assertSame('diserahkan', $req->status);
        $this->assertSame('Rina Kusumawati', $req->nama_penerima);
        $this->assertSame('6.00', $item->fresh()->stok);
        $this->assertDatabaseHas('office_stock_movements', [
            'item_id' => $item->id,
            'jenis' => 'keluar',
            'nomor' => $req->nomor,
            'jumlah_keluar' => 4,
            'stok_sebelum' => 10,
            'stok_sesudah' => 6,
        ]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'serahkan_permintaan_barang']);

        // Penolakan wajib alasan dan tidak mengurangi stok.
        $req2 = $this->permintaan($item, 2, 'Unit Usaha Toko');
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req2->id.'/tolak', ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req2->id.'/tolak', ['alasan' => 'Stok terbatas untuk kebutuhan lain'])->assertRedirect()->assertSessionHas('status');
        $req2->refresh();
        $this->assertSame('ditolak', $req2->status);
        $this->assertSame('Stok terbatas untuk kebutuhan lain', $req2->alasan_penolakan);
        $this->assertSame('6.00', $item->fresh()->stok);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tolak_permintaan_barang']);

        // Stok tidak boleh minus saat penyerahan.
        $req3 = $this->permintaan($item, 50, 'Unit Lain');
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req3->id.'/setujui')->assertRedirect();
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req3->id.'/serahkan', ['penerima' => 'Budi'])->assertSessionHasErrors('jumlah');
        $this->assertSame('disetujui', $req3->fresh()->status);
        $this->assertSame('6.00', $item->fresh()->stok);

        // Filter status dan pencarian.
        $this->actingAs($bendahara)->get('/inventaris/permintaan?status=diserahkan')->assertOk()
            ->assertSee($req->nomor)->assertDontSee($req2->nomor);
        $this->actingAs($bendahara)->get('/inventaris/permintaan?q=Unit+Usaha+Toko')->assertOk()
            ->assertSee($req2->nomor)->assertDontSee($req->nomor);
    }

    public function test_pengeluaran_langsung_mengurangi_stok_dan_menolak_stok_tidak_cukup(): void
    {
        $item = $this->barang(['stok' => 8]);
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/inventaris/pengeluaran/baru')->assertOk();

        $this->actingAs($bendahara)->post('/inventaris/pengeluaran', [
            'tanggal' => '2026-06-15',
            'item_id' => $item->id,
            'jumlah' => 3,
            'penerima' => 'Budi Santoso',
            'keperluan' => 'Rapat mendadak dengan mitra',
            'keterangan' => 'Mendesak',
        ])->assertRedirect(route('inventory.issues.index'))->assertSessionHas('status');

        $issue = OfficeIssue::firstOrFail();
        $this->assertSame('KLR-202606-0001', $issue->nomor);
        $this->assertSame('5.00', $item->fresh()->stok);
        $this->assertDatabaseHas('office_stock_movements', [
            'item_id' => $item->id,
            'jenis' => 'keluar',
            'nomor' => $issue->nomor,
            'jumlah_keluar' => 3,
            'stok_sebelum' => 8,
            'stok_sesudah' => 5,
        ]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_pengeluaran_barang']);

        // Jumlah melebihi stok ditolak dan stok tetap.
        $this->actingAs($bendahara)->post('/inventaris/pengeluaran', [
            'tanggal' => '2026-06-16',
            'item_id' => $item->id,
            'jumlah' => 6,
            'penerima' => 'Rina',
            'keperluan' => 'Keperluan lain',
        ])->assertSessionHasErrors('jumlah');
        $this->assertSame('5.00', $item->fresh()->stok);
        $this->assertSame(1, OfficeIssue::count());

        // Jumlah 0 / negatif ditolak.
        $this->actingAs($bendahara)->post('/inventaris/pengeluaran', [
            'tanggal' => '2026-06-16',
            'item_id' => $item->id,
            'jumlah' => 0,
            'penerima' => 'Rina',
            'keperluan' => 'Keperluan lain',
        ])->assertSessionHasErrors('jumlah');

        $this->actingAs($bendahara)->get('/inventaris/pengeluaran')->assertOk()->assertSee($issue->nomor)->assertSee('Budi Santoso');
        $this->actingAs($bendahara)->get('/inventaris/barang/'.$item->id)->assertOk()->assertSee($issue->nomor);
    }

    public function test_koreksi_stok_menghitung_selisih_dan_wajib_alasan(): void
    {
        $item = $this->barang(['stok' => 12]);
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/inventaris/koreksi/baru')->assertOk();

        // Alasan wajib dan stok fisik tidak boleh negatif.
        $this->actingAs($bendahara)->post('/inventaris/koreksi', [
            'tanggal' => '2026-06-30',
            'item_id' => $item->id,
            'stok_fisik' => 9,
            'alasan' => '',
        ])->assertSessionHasErrors('alasan');
        $this->actingAs($bendahara)->post('/inventaris/koreksi', [
            'tanggal' => '2026-06-30',
            'item_id' => $item->id,
            'stok_fisik' => -1,
            'alasan' => 'Salah hitung',
        ])->assertSessionHasErrors('stok_fisik');
        $this->assertSame(0, OfficeStockAdjustment::count());
        $this->assertSame('12.00', $item->fresh()->stok);

        // Koreksi kurang: selisih negatif.
        $this->actingAs($bendahara)->post('/inventaris/koreksi', [
            'tanggal' => '2026-06-30',
            'item_id' => $item->id,
            'stok_fisik' => 9,
            'alasan' => '2 rim rusak dan 1 rim hilang saat pemakaian',
        ])->assertRedirect(route('inventory.adjustments.index'))->assertSessionHas('status');

        $adj = OfficeStockAdjustment::firstOrFail();
        $this->assertSame('ADJ-202606-0001', $adj->nomor);
        $this->assertSame('12.00', $adj->stok_sistem);
        $this->assertSame('9.00', $adj->stok_fisik);
        $this->assertSame('-3.00', $adj->selisih);
        $this->assertSame('9.00', $item->fresh()->stok);
        $this->assertDatabaseHas('office_stock_movements', [
            'item_id' => $item->id,
            'jenis' => 'penyesuaian',
            'nomor' => $adj->nomor,
            'jumlah_keluar' => 3,
            'stok_sebelum' => 12,
            'stok_sesudah' => 9,
            'keterangan' => 'Koreksi stok: 2 rim rusak dan 1 rim hilang saat pemakaian',
        ]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'koreksi_stok_barang']);

        // Koreksi lebih: selisih positif, stok bertambah.
        $this->actingAs($bendahara)->post('/inventaris/koreksi', [
            'tanggal' => '2026-07-01',
            'item_id' => $item->id,
            'stok_fisik' => 11,
            'alasan' => 'Ditemukan stok belum tercatat',
        ])->assertRedirect();
        $adj2 = OfficeStockAdjustment::where('nomor', 'ADJ-202607-0001')->firstOrFail();
        $this->assertSame('2.00', $adj2->selisih);
        $this->assertSame('11.00', $item->fresh()->stok);
        $this->assertDatabaseHas('office_stock_movements', [
            'item_id' => $item->id,
            'nomor' => $adj2->nomor,
            'jumlah_masuk' => 2,
        ]);

        $this->actingAs($bendahara)->get('/inventaris/koreksi?item_id='.$item->id)->assertOk()
            ->assertSee($adj->nomor)->assertSee('2 rim rusak')->assertSee('-3');
    }

    public function test_laporan_stok_mutasi_ekspor_csv_dan_cetak_berkop(): void
    {
        $item = $this->barang(['nama' => 'Kertas HVS A4', 'kategori' => 'atk', 'stok' => 10, 'stok_minimum' => 5]);
        $item2 = $this->barang(['nama' => 'Spidol Whiteboard', 'kategori' => 'atk', 'stok' => 2, 'stok_minimum' => 8]);
        $item3 = $this->barang(['nama' => 'Kabel HDMI', 'kategori' => 'elektronik', 'stok' => 4, 'stok_minimum' => 2]);
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');

        app(OfficeInventoryService::class)->terimaBarang([
            'tanggal' => '2026-06-05',
            'item_id' => $item->id,
            'jumlah' => 5,
            'pemasok' => 'Toko ATK',
        ], $bendahara->id);
        app(OfficeInventoryService::class)->keluarkanBarangLangsung([
            'tanggal' => '2026-06-10',
            'item_id' => $item->id,
            'jumlah' => 4,
            'penerima' => 'Budi',
            'keperluan' => 'Rapat',
        ], $bendahara->id);

        // Laporan stok dan filter.
        $this->actingAs($bendahara)->get('/inventaris/laporan/stok')->assertOk()
            ->assertSee('Kertas HVS A4')->assertSee('Spidol Whiteboard')->assertSee('Kabel HDMI');
        $this->actingAs($bendahara)->get('/inventaris/laporan/stok?kategori=elektronik')->assertOk()
            ->assertSee('Kabel HDMI')->assertDontSee('Kertas HVS A4');
        $this->actingAs($bendahara)->get('/inventaris/laporan/stok?rendah=1')->assertOk()
            ->assertSee('Spidol Whiteboard')->assertDontSee('Kertas HVS A4');

        // Cetak laporan stok berkop dengan tanda tangan.
        $this->actingAs($bendahara)->get('/inventaris/laporan/stok/cetak')->assertOk()
            ->assertSee('LAPORAN STOK BARANG KANTOR')
            ->assertSee('Bendahara')
            ->assertSee('Mengetahui, Ketua')
            ->assertSee('Spidol Whiteboard');

        // Laporan mutasi periode dan filter.
        $this->actingAs($bendahara)->get('/inventaris/laporan/mutasi?dari=2026-06-01&sampai=2026-06-30')->assertOk()
            ->assertSee('Laporan Mutasi Barang Kantor')
            ->assertSee('Kertas HVS A4')
            ->assertSee('Toko ATK')
            ->assertSee('Rapat');
        $this->actingAs($bendahara)->get('/inventaris/laporan/mutasi?dari=2026-06-01&sampai=2026-06-30&kategori=elektronik')->assertOk()
            ->assertSee('Kabel HDMI')->assertDontSee('Kertas HVS A4');
        $this->actingAs($bendahara)->get('/inventaris/laporan/mutasi/cetak?dari=2026-06-01&sampai=2026-06-30')->assertOk()
            ->assertSee('LAPORAN MUTASI BARANG KANTOR')
            ->assertSee('Bendahara')
            ->assertSee('Mengetahui, Ketua');

        // Ekspor CSV laporan stok.
        $res = $this->actingAs($bendahara)->get('/inventaris/laporan/stok/ekspor');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Kode', $csv);
        $this->assertStringContainsString('Nama Barang', $csv);
        $this->assertStringContainsString('Stok Minimum', $csv);
        $this->assertStringContainsString('Status Stok', $csv);
        $this->assertStringContainsString('Kertas HVS A4', $csv);
        $this->assertStringContainsString('Di Bawah Minimum', $csv);
        $this->assertStringContainsString('Spidol Whiteboard', $csv);
        $this->assertStringContainsString('Kabel HDMI', $csv);

        // Ekspor CSV laporan mutasi.
        $res = $this->actingAs($bendahara)->get('/inventaris/laporan/mutasi/ekspor?dari=2026-06-01&sampai=2026-06-30');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Tanggal', $csv);
        $this->assertStringContainsString('Kode Barang', $csv);
        $this->assertStringContainsString('Jenis Mutasi', $csv);
        $this->assertStringContainsString('Stok Sesudah', $csv);
        $this->assertStringContainsString('Penerimaan', $csv);
        $this->assertStringContainsString('Pengeluaran', $csv);
        $this->assertStringContainsString('Toko ATK', $csv);
        $this->assertStringContainsString('Rapat', $csv);

        // Cetak bukti permintaan dan bukti terima.
        $pengurus = $this->pengguna('pengurus');
        $req = $this->permintaan($item, 2, 'Kantor Pusat');
        app(OfficeInventoryService::class)->setujuiPermintaan($req, $ketua->id);
        app(OfficeInventoryService::class)->serahkanPermintaan($req, 'Rina Kusumawati', $bendahara->id);

        $this->actingAs($bendahara)->get('/inventaris/permintaan/'.$req->id.'/cetak')->assertOk()
            ->assertSee('BUKTI PERMINTAAN BARANG')
            ->assertSee($req->nomor)
            ->assertSee('Pemohon')
            ->assertSee('Pemberi')
            ->assertSee('Penerima Barang')
            ->assertSee('Rina Kusumawati');
        $this->actingAs($bendahara)->get('/inventaris/permintaan/'.$req->id.'/terima')->assertOk()
            ->assertSee('BUKTI TERIMA BARANG')
            ->assertSee($req->nomor)
            ->assertSee('Rina Kusumawati')
            ->assertSee('Kantor Pusat');
    }

    public function test_hak_akses_tiap_peran_dan_pengaturan_inventaris(): void
    {
        $item = $this->barang(['stok' => 20]);
        $superAdmin = $this->pengguna('super_admin');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengurus = $this->pengguna('pengurus');
        $kasir = $this->pengguna('kasir');
        $pengawas = $this->pengguna('pengawas');

        foreach ([$superAdmin, $bendahara, $ketua, $pengurus, $kasir, $pengawas] as $user) {
            $this->actingAs($user)->get('/inventaris')->assertOk();
            $this->actingAs($user)->get('/inventaris/barang')->assertOk();
            $this->actingAs($user)->get('/inventaris/barang/'.$item->id)->assertOk();
            $this->actingAs($user)->get('/inventaris/penerimaan')->assertOk();
            $this->actingAs($user)->get('/inventaris/permintaan')->assertOk();
            $this->actingAs($user)->get('/inventaris/pengeluaran')->assertOk();
            $this->actingAs($user)->get('/inventaris/koreksi')->assertOk();
            $this->actingAs($user)->get('/inventaris/laporan/stok')->assertOk();
            $this->actingAs($user)->get('/inventaris/laporan/mutasi')->assertOk();
            $this->actingAs($user)->get('/inventaris/laporan/stok/cetak')->assertOk();
            $this->actingAs($user)->get('/inventaris/laporan/mutasi/cetak')->assertOk();
        }

        // Hanya super admin dan bendahara yang kelola master, penerimaan, pengeluaran, koreksi.
        foreach ([$superAdmin, $bendahara] as $user) {
            $this->actingAs($user)->get('/inventaris/barang/baru')->assertOk();
            $this->actingAs($user)->get('/inventaris/penerimaan/baru')->assertOk();
            $this->actingAs($user)->get('/inventaris/pengeluaran/baru')->assertOk();
            $this->actingAs($user)->get('/inventaris/koreksi/baru')->assertOk();
        }
        foreach ([$ketua, $pengurus, $kasir, $pengawas] as $user) {
            $this->actingAs($user)->get('/inventaris/barang/baru')->assertForbidden();
            $this->actingAs($user)->post('/inventaris/barang', [])->assertForbidden();
            $this->actingAs($user)->get('/inventaris/penerimaan/baru')->assertForbidden();
            $this->actingAs($user)->post('/inventaris/penerimaan', [])->assertForbidden();
            $this->actingAs($user)->get('/inventaris/pengeluaran/baru')->assertForbidden();
            $this->actingAs($user)->post('/inventaris/pengeluaran', [])->assertForbidden();
            $this->actingAs($user)->get('/inventaris/koreksi/baru')->assertForbidden();
            $this->actingAs($user)->post('/inventaris/koreksi', [])->assertForbidden();
        }

        // Pengurus dan kasir boleh mengajukan permintaan.
        foreach ([$pengurus, $kasir] as $user) {
            $this->actingAs($user)->get('/inventaris/permintaan/baru')->assertOk();
            $jml = OfficeRequest::count();
            $this->actingAs($user)->post('/inventaris/permintaan', [
                'tanggal' => '2026-06-10',
                'unit' => 'Unit Uji',
                'item_id' => $item->id,
                'jumlah' => 1,
                'keperluan' => 'Uji pengajuan',
            ])->assertRedirect();
            $this->assertSame($jml + 1, OfficeRequest::count());
        }

        // Pengawas dan ketua tidak boleh mengajukan permintaan.
        $this->actingAs($pengawas)->get('/inventaris/permintaan/baru')->assertForbidden();
        $this->actingAs($pengawas)->post('/inventaris/permintaan', [])->assertForbidden();
        $this->actingAs($ketua)->get('/inventaris/permintaan/baru')->assertForbidden();

        // Persetujuan: super_admin, bendahara, ketua boleh; pengurus, kasir, pengawas tidak.
        $req = $this->permintaan($item, 1);
        $this->actingAs($pengurus)->post('/inventaris/permintaan/'.$req->id.'/setujui')->assertForbidden();
        $this->actingAs($kasir)->post('/inventaris/permintaan/'.$req->id.'/setujui')->assertForbidden();
        $this->actingAs($pengawas)->post('/inventaris/permintaan/'.$req->id.'/setujui')->assertForbidden();
        $this->actingAs($pengawas)->post('/inventaris/permintaan/'.$req->id.'/tolak', ['alasan' => 'X'])->assertForbidden();

        // Bendahara boleh menyerahkan; ketua/pengurus tidak.
        $this->actingAs($ketua)->post('/inventaris/permintaan/'.$req->id.'/setujui')->assertRedirect();
        $this->actingAs($pengurus)->post('/inventaris/permintaan/'.$req->id.'/serahkan', ['penerima' => 'Budi'])->assertForbidden();
        $this->actingAs($ketua)->post('/inventaris/permintaan/'.$req->id.'/serahkan', ['penerima' => 'Budi'])->assertForbidden();
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req->id.'/serahkan', ['penerima' => 'Budi'])->assertRedirect();
        $this->assertSame('19.00', $item->fresh()->stok);

        // Aturan penyetuju di Pengaturan: hanya ketua.
        $this->actingAs($pengawas)->get('/pengaturan/inventaris')->assertForbidden();
        $this->actingAs($pengurus)->get('/pengaturan/inventaris')->assertForbidden();
        $this->actingAs($superAdmin)->get('/pengaturan/inventaris')->assertOk()->assertSee('Pengaturan Inventaris Kantor');

        $this->actingAs($superAdmin)->put('/pengaturan/inventaris', [
            'inventaris_prefix_barang' => 'ATK-',
            'inventaris_prefix_permintaan' => 'REQ-',
            'inventaris_prefix_penerimaan' => 'TRM-',
            'inventaris_prefix_pengeluaran' => 'KLR-',
            'inventaris_prefix_koreksi' => 'ADJ-',
            'inventaris_penyetuju' => ['ketua'],
            'inventaris_judul_permintaan' => 'FORM PERMINTAAN BARANG KANTOR',
            'inventaris_judul_terima' => 'TANDA TERIMA BARANG KANTOR',
            'inventaris_judul_laporan_stok' => 'LAPORAN STOK KANTOR DESA',
            'inventaris_judul_laporan_mutasi' => 'LAPORAN MUTASI KANTOR DESA',
            'inventaris_bendahara_nama' => 'Siti Aminah',
            'inventaris_ketua_nama' => 'H. Slamet Riyadi',
        ])->assertRedirect(route('settings.inventory.index'))->assertSessionHas('status');
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_pengaturan_inventaris']);

        // Setelah aturan diubah ke ketua saja: bendahara ditolak, ketua boleh.
        $req2 = $this->permintaan($item, 1);
        $this->actingAs($bendahara)->post('/inventaris/permintaan/'.$req2->id.'/setujui')->assertForbidden();
        $this->actingAs($ketua)->post('/inventaris/permintaan/'.$req2->id.'/setujui')->assertRedirect();

        // Pengaturan prefix dan judul berlaku di transaksi dan cetak.
        $baru = $this->barang(['nama' => 'Barang Prefix Uji', 'stok' => 1]);
        $this->assertStringStartsWith('ATK-', $baru->kode);
        $req3 = $this->permintaan($item, 1);
        $this->assertStringStartsWith('REQ-', $req3->nomor);
        $this->actingAs($bendahara)->get('/inventaris/permintaan/'.$req2->id.'/cetak')->assertOk()
            ->assertSee('FORM PERMINTAAN BARANG KANTOR');
        $this->actingAs($bendahara)->get('/inventaris/permintaan/'.$req2->id.'/terima')->assertOk()
            ->assertSee('TANDA TERIMA BARANG KANTOR');
        $this->actingAs($bendahara)->get('/inventaris/laporan/stok/cetak')->assertOk()
            ->assertSee('LAPORAN STOK KANTOR DESA')
            ->assertSee('Siti Aminah')
            ->assertSee('H. Slamet Riyadi');
        $this->actingAs($bendahara)->get('/inventaris/laporan/mutasi/cetak')->assertOk()
            ->assertSee('LAPORAN MUTASI KANTOR DESA');
    }

    public function test_seeder_inventaris_kantor_menyiapkan_data_contoh(): void
    {
        $this->seed();
        $jumlahBarang = OfficeItem::count();
        $jumlahPenerimaan = OfficeReceipt::count();
        $jumlahPermintaan = OfficeRequest::count();
        $jumlahPengeluaran = OfficeIssue::count();
        $jumlahKoreksi = OfficeStockAdjustment::count();

        $this->assertSame(12, $jumlahBarang);
        $this->assertSame(4, $jumlahPenerimaan);
        $this->assertSame(5, $jumlahPermintaan);
        $this->assertSame(2, $jumlahPengeluaran);
        $this->assertSame(1, $jumlahKoreksi);

        $this->assertGreaterThanOrEqual(1, OfficeRequest::where('status', 'diajukan')->count());
        $this->assertGreaterThanOrEqual(1, OfficeRequest::where('status', 'disetujui')->count());
        $this->assertGreaterThanOrEqual(1, OfficeRequest::where('status', 'ditolak')->count());
        $this->assertGreaterThanOrEqual(1, OfficeRequest::where('status', 'diserahkan')->count());

        $this->assertGreaterThanOrEqual(2, OfficeItem::all()->filter(fn (OfficeItem $i) => $i->stokRendah())->count(), 'Harus ada beberapa barang di bawah stok minimum.');
        $this->assertSame(count(OfficeItem::daftarKategori()), OfficeItem::distinct()->count('kategori'));

        foreach (OfficeItem::all() as $item) {
            $this->assertGreaterThanOrEqual(0, (float) $item->stok);
        }
        foreach (OfficeReceipt::pluck('nomor') as $nomor) {
            $this->assertMatchesRegularExpression('/^TRM-\d{6}-\d{4}$/', (string) $nomor);
        }
        foreach (OfficeRequest::pluck('nomor') as $nomor) {
            $this->assertMatchesRegularExpression('/^PRM-\d{6}-\d{4}$/', (string) $nomor);
        }
        foreach (OfficeIssue::pluck('nomor') as $nomor) {
            $this->assertMatchesRegularExpression('/^KLR-\d{6}-\d{4}$/', (string) $nomor);
        }
        foreach (OfficeStockAdjustment::pluck('nomor') as $nomor) {
            $this->assertMatchesRegularExpression('/^ADJ-\d{6}-\d{4}$/', (string) $nomor);
        }
        $this->assertGreaterThan(0, OfficeStockMovement::count());

        // Seeder idempoten.
        $this->seed(OfficeInventorySeeder::class);
        $this->assertSame($jumlahBarang, OfficeItem::count());
        $this->assertSame($jumlahPenerimaan, OfficeReceipt::count());
        $this->assertSame($jumlahPermintaan, OfficeRequest::count());
        $this->assertSame($jumlahPengeluaran, OfficeIssue::count());
        $this->assertSame($jumlahKoreksi, OfficeStockAdjustment::count());
    }
}
