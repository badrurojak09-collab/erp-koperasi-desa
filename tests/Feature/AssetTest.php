<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDepreciation;
use App\Models\AssetMutation;
use App\Models\Journal;
use App\Services\AccountingService;
use App\Services\AssetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    protected function siapkanAkun(): void
    {
        foreach (AccountingService::baganAkunStandar() as $row) {
            Account::create([
                'kode' => $row['kode'], 'nama' => $row['nama'], 'jenis' => $row['jenis'],
                'saldo_normal' => $row['saldo_normal'], 'is_kas' => (bool) ($row['is_kas'] ?? false),
                'is_active' => true,
            ]);
        }
        app(AccountingService::class)->lupakanCache();
    }

    protected function buatAset(array $data): Asset
    {
        $bendahara = $this->pengguna('bendahara');
        $this->actingAs($bendahara);

        $kategori = AssetCategory::firstOrCreate(
            ['kode' => $data['kategori_kode'] ?? 'AST-PRL'],
            [
                'nama' => $data['kategori_nama'] ?? 'Peralatan Kantor',
                'umur_ekonomis' => $data['umur'] ?? 4,
                'metode' => $data['metode'] ?? 'garis_lurus',
            ],
        );

        return Asset::create([
            'asset_category_id' => $kategori->id,
            'kode' => $data['kode'] ?? 'AST-2024-0001',
            'nama' => $data['nama'] ?? 'Laptop Kasir',
            'tanggal_perolehan' => $data['tanggal'] ?? '2024-01-15',
            'harga_perolehan' => $data['harga'] ?? 4800000,
            'nilai_sisa' => $data['sisa'] ?? 0,
            'umur_ekonomis' => $data['umur'] ?? 4,
            'metode' => $data['metode'] ?? 'garis_lurus',
            'status' => 'aktif',
            'created_by' => $bendahara->id,
        ]);
    }

    public function test_kategori_dan_aset_dapat_dikelola_lewat_halaman_dengan_jurnal_perolehan(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/aset')->assertOk()->assertSee('Manajemen Aset');

        $this->actingAs($bendahara)->post('/aset/kategori', [
            'kode' => 'AST-KND', 'nama' => 'Kendaraan', 'umur_ekonomis' => 8, 'metode' => 'saldo_menurun',
        ])->assertRedirect(route('assets.categories.index'));
        $kategori = AssetCategory::where('kode', 'AST-KND')->firstOrFail();

        $this->actingAs($bendahara)->get('/aset/baru')->assertOk()->assertSee('Tambah Aset Tetap');
        $this->actingAs($bendahara)->post('/aset', [
            'asset_category_id' => $kategori->id,
            'nama' => 'Sepeda Motor Operasional',
            'tanggal_perolehan' => '2024-02-01',
            'harga_perolehan' => 16000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 8,
            'metode' => 'saldo_menurun',
            'status' => 'aktif',
            'lokasi' => 'Kantor Koperasi',
        ])->assertRedirect();

        $aset = Asset::firstOrFail();
        $this->assertMatchesRegularExpression('/^AST-2024-\d{4}$/', $aset->kode);

        $jurnal = Journal::with('lines.account')->where('sumber', 'aset')->where('referensi', $aset->kode)->firstOrFail();
        $this->assertEqualsWithDelta(16000000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(16000000, $jurnal->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::ASET_TETAP && (float) $l->debit === 16000000.0));

        $this->actingAs($bendahara)->get('/aset/'.$aset->id)->assertOk()->assertSee('Sepeda Motor Operasional');
        $this->actingAs($bendahara)->get('/aset/kategori')->assertOk()->assertSee('Kendaraan');

        $pengawas = $this->pengguna('pengawas');
        $this->actingAs($pengawas)->get('/aset')->assertOk();
        $this->actingAs($pengawas)->get('/aset/baru')->assertForbidden();
        $this->actingAs($pengawas)->post('/aset/kategori', [])->assertForbidden();
    }

    public function test_penyusutan_garis_lurus_dan_saldo_menurun(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $lurus = $this->buatAset(['kode' => 'AST-2024-0001', 'metode' => 'garis_lurus', 'umur' => 4, 'harga' => 4800000, 'sisa' => 0, 'tanggal' => '2024-01-15']);

        $kategori = AssetCategory::create(['kode' => 'AST-KND', 'nama' => 'Kendaraan', 'umur_ekonomis' => 8, 'metode' => 'saldo_menurun']);
        $menurun = Asset::create([
            'asset_category_id' => $kategori->id, 'kode' => 'AST-2024-0002', 'nama' => 'Motor Operasional',
            'tanggal_perolehan' => '2024-01-10', 'harga_perolehan' => 10000000, 'nilai_sisa' => 0,
            'umur_ekonomis' => 8, 'metode' => 'saldo_menurun', 'status' => 'aktif', 'created_by' => $bendahara->id,
        ]);

        $layanan = app(AssetService::class);

        // Garis lurus: (4.800.000 - 0) / 48 bulan = 100.000 per bulan.
        $hasil = $layanan->jalankanPenyusutan('2024-01', $bendahara->id);
        $this->assertSame(2, $hasil['dibuat']);

        $depLurus = AssetDepreciation::where('asset_id', $lurus->id)->where('periode', '2024-01')->firstOrFail();
        $this->assertEqualsWithDelta(100000, $depLurus->beban, 0.01);
        $this->assertEqualsWithDelta(100000, $depLurus->akumulasi, 0.01);
        $this->assertEqualsWithDelta(4700000, $depLurus->nilai_buku, 0.01);
        $this->assertNotNull($depLurus->journal_id);

        // Saldo menurun: 10.000.000 x (2/8) / 12 = 208.333,33 pada bulan pertama.
        $depMenurun = AssetDepreciation::where('asset_id', $menurun->id)->where('periode', '2024-01')->firstOrFail();
        $this->assertEqualsWithDelta(208333.33, $depMenurun->beban, 0.02);

        $bulan2 = $layanan->jalankanPenyusutan('2024-02', $bendahara->id);
        $this->assertSame(2, $bulan2['dibuat']);

        $depMenurun2 = AssetDepreciation::where('asset_id', $menurun->id)->where('periode', '2024-02')->firstOrFail();
        $harapan = (10000000 - 208333.33) * 0.25 / 12;
        $this->assertEqualsWithDelta($harapan, $depMenurun2->beban, 0.05);
        $this->assertLessThan($depMenurun->beban, $depMenurun2->beban);
        $this->assertEqualsWithDelta($depMenurun->beban + $depMenurun2->beban, $depMenurun2->akumulasi, 0.02);

        $depLurus2 = AssetDepreciation::where('asset_id', $lurus->id)->where('periode', '2024-02')->firstOrFail();
        $this->assertEqualsWithDelta(100000, $depLurus2->beban, 0.01);
        $this->assertEqualsWithDelta(200000, $depLurus2->akumulasi, 0.01);

        // Jurnal penyusutan seimbang: debit Beban Penyusutan, kredit Akumulasi Penyusutan.
        $jurnal = Journal::with('lines.account')->findOrFail($depLurus2->journal_id);
        $this->assertEqualsWithDelta(100000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(100000, $jurnal->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::BEBAN_PENYUSUTAN && (float) $l->debit === 100000.0));
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::AKUM_PENYUSUTAN && (float) $l->kredit === 100000.0));

        // Pola biaya garis lurus konstan sampai habis umur.
        for ($i = 3; $i <= 48; $i++) {
            $layanan->jalankanPenyusutan(sprintf('2024-%02d', $i > 12 ? 12 : $i));
            if ($i === 12) {
                break;
            }
        }
        $total = (float) AssetDepreciation::where('asset_id', $lurus->id)->sum('beban');
        $this->assertEqualsWithDelta(1200000, $total, 0.01);
    }

    public function test_penyusutan_idempoten_termasuk_jurnal(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $this->buatAset(['kode' => 'AST-2024-0001']);

        $layanan = app(AssetService::class);
        $pertama = $layanan->jalankanPenyusutan('2024-01', $bendahara->id);
        $this->assertSame(1, $pertama['dibuat']);
        $this->assertEqualsWithDelta(100000, $pertama['total_beban'], 0.01);

        $jumlahDep = AssetDepreciation::count();
        $jumlahJurnal = Journal::where('sumber', 'aset')->count();
        $this->assertSame(1, $jumlahDep);
        $this->assertSame(1, $jumlahJurnal);

        $kedua = $layanan->jalankanPenyusutan('2024-01', $bendahara->id);
        $this->assertSame(0, $kedua['dibuat']);
        $this->assertSame(1, $kedua['dilewati']);
        $this->assertEqualsWithDelta(0, $kedua['total_beban'], 0.01);
        $this->assertSame($jumlahDep, AssetDepreciation::count());
        $this->assertSame($jumlahJurnal, Journal::where('sumber', 'aset')->count());

        // Lewat HTTP: jalankan periode yang sama dua kali tidak menambah data.
        $this->actingAs($bendahara)->post('/aset/penyusutan', ['periode' => '2024-01'])->assertRedirect()->assertSessionHas('status');
        $this->assertSame(1, AssetDepreciation::count());
        $this->assertSame(1, Journal::where('sumber', 'aset')->count());

        $this->actingAs($bendahara)->post('/aset/penyusutan', ['periode' => '2024-02'])->assertRedirect();
        $this->assertSame(2, AssetDepreciation::count());
        $this->assertSame(2, Journal::where('sumber', 'aset')->count());

        $this->actingAs($bendahara)->post('/aset/penyusutan', ['periode' => '2024-13'])->assertSessionHasErrors('periode');
    }

    public function test_perbaikan_pindah_lokasi_dan_disposal_aset_dengan_jurnal(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $aset = $this->buatAset(['kode' => 'AST-2024-0001', 'harga' => 4800000]);
        $layanan = app(AssetService::class);
        $layanan->jalankanPenyusutan('2024-01', $bendahara->id);
        $layanan->jalankanPenyusutan('2024-02', $bendahara->id);

        $this->actingAs($bendahara)->get('/aset/mutasi')->assertOk()->assertSee('Mutasi Aset');

        // Perbaikan 250.000: Beban Perbaikan (debit), Kas (kredit).
        $this->actingAs($bendahara)->post('/aset/mutasi', [
            'asset_id' => $aset->id, 'jenis' => 'perbaikan', 'tanggal' => '2024-03-05',
            'biaya' => 250000, 'keterangan' => 'Ganti keyboard',
        ])->assertRedirect(route('assets.show', $aset));

        $perbaikan = AssetMutation::where('jenis', 'perbaikan')->firstOrFail();
        $jurnal = Journal::with('lines.account')->findOrFail($perbaikan->journal_id);
        $this->assertEqualsWithDelta(250000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(250000, $jurnal->lines->sum('kredit'), 0.01);
        $this->assertTrue($jurnal->lines->contains(fn ($l) => $l->account->kode === AccountingService::BEBAN_PERBAIKAN && (float) $l->debit === 250000.0));

        // Pindah lokasi: tanpa jurnal, lokasi aset berubah.
        $this->actingAs($bendahara)->post('/aset/mutasi', [
            'asset_id' => $aset->id, 'jenis' => 'pindah_lokasi', 'tanggal' => '2024-03-06',
            'lokasi_baru' => 'Balai Desa', 'keterangan' => 'Dipindah ke balai desa',
        ])->assertRedirect(route('assets.show', $aset));
        $this->assertSame('Balai Desa', $aset->fresh()->lokasi);

        // Disposal: akumulasi 200.000, nilai buku 4.600.000, dijual 4.000.000 (rugi 600.000).
        $this->actingAs($bendahara)->post('/aset/mutasi', [
            'asset_id' => $aset->id, 'jenis' => 'disposal', 'tanggal' => '2024-03-10',
            'nilai_jual' => 4000000, 'keterangan' => 'Dijual ke karyawan',
        ])->assertRedirect(route('assets.show', $aset));

        $disposal = AssetMutation::where('jenis', 'disposal')->firstOrFail();
        $jurnalD = Journal::with('lines.account')->findOrFail($disposal->journal_id);
        $this->assertEqualsWithDelta($jurnalD->lines->sum('debit'), $jurnalD->lines->sum('kredit'), 0.01);
        $this->assertEqualsWithDelta(4800000, $jurnalD->lines->sum('debit'), 0.01);
        $this->assertTrue($jurnalD->lines->contains(fn ($l) => $l->account->kode === AccountingService::AKUM_PENYUSUTAN && (float) $l->debit === 200000.0));
        $this->assertTrue($jurnalD->lines->contains(fn ($l) => $l->account->kode === AccountingService::KAS && (float) $l->debit === 4000000.0));
        $this->assertTrue($jurnalD->lines->contains(fn ($l) => $l->account->kode === AccountingService::BEBAN_LAIN && (float) $l->debit === 600000.0));
        $this->assertTrue($jurnalD->lines->contains(fn ($l) => $l->account->kode === AccountingService::ASET_TETAP && (float) $l->kredit === 4800000.0));

        $this->assertSame('dijual', $aset->fresh()->status);

        // Aset yang sudah didisposal tidak bisa didisposal lagi.
        try {
            $layanan->disposal($aset->fresh(), ['tanggal' => '2024-03-11', 'nilai_jual' => 0], $bendahara->id);
            $this->fail('Disposal kedua seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('asset', $e->errors());
        }

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'perbaikan_aset']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'disposal_aset']);
    }

    public function test_laporan_aset_dicetak_berkop_memakai_layout_print(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $this->buatAset(['kode' => 'AST-2024-0001', 'nama' => 'Laptop Kasir']);
        app(AssetService::class)->jalankanPenyusutan('2024-01', $bendahara->id);

        $this->actingAs($bendahara)->get('/aset/laporan?sampai=2024-12-31')
            ->assertOk()
            ->assertSee('Laporan Aset Tetap')
            ->assertSee('Laptop Kasir')
            ->assertSee('Rp 4.800.000');

        $cetak = $this->actingAs($bendahara)->get('/aset/laporan/cetak?sampai=2024-12-31');
        $cetak->assertOk()
            ->assertSee('LAPORAN ASET TETAP')
            ->assertSee('Laptop Kasir')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('doc-title', false)
            ->assertSee('ttd-wilayah', false);
        // Memakai layout print berkop (bukan halaman window.print mandiri).
        $this->assertStringContainsString('print-toolbar', $cetak->getContent());
        $this->assertStringContainsString('KOPERASI DESA', strtoupper($cetak->getContent()));

        $this->actingAs($bendahara)->get('/aset/penyusutan?periode=2024-01')->assertOk()->assertSee('Laptop Kasir')->assertSee('Rp 100.000');
    }
}
