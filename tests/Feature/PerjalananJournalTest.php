<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetTrip;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerjalananJournalTest extends TestCase
{
    use RefreshDatabase;

    protected Asset $kendaraan;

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

        $kategori = AssetCategory::create([
            'kode' => 'AST-KND', 'nama' => 'Kendaraan', 'umur_ekonomis' => 8, 'metode' => 'saldo_menurun',
        ]);
        $this->kendaraan = Asset::create([
            'asset_category_id' => $kategori->id, 'kode' => 'AST-2025-0001', 'nama' => 'Sepeda Motor Operasional',
            'merek_tipe' => 'Honda Supra X 125', 'nomor_polisi' => 'R 4567 AB',
            'tanggal_perolehan' => '2025-03-01', 'harga_perolehan' => 18000000, 'nilai_sisa' => 2000000,
            'umur_ekonomis' => 8, 'metode' => 'saldo_menurun', 'status' => 'aktif', 'lokasi' => 'Kantor Koperasi',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataPerjalanan(array $ubah = []): array
    {
        return array_merge([
            'asset_id' => $this->kendaraan->id,
            'tanggal_keluar' => '2026-06-10',
            'jam_keluar' => '08:00',
            'tanggal_kembali' => '',
            'jam_kembali' => '',
            'tujuan' => 'Cilacap Kota',
            'keperluan' => 'Antar barang pesanan anggota',
            'driver_nama' => 'Budi Santoso',
            'km_berangkat' => 12480,
            'km_kembali' => '',
            'biaya' => 25000,
            'keterangan' => 'Perjalanan dinas',
            'ketua_nama' => '',
            'manager_nama' => 'Siti Aminah',
        ], $ubah);
    }

    public function test_perjalanan_selesai_dengan_biaya_membuat_jurnal_sekali_tidak_dobel(): void
    {
        $kasir = $this->pengguna('kasir');

        // Perjalanan langsung selesai dengan biaya 25.000.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_kembali' => '2026-06-10', 'jam_kembali' => '11:00', 'km_kembali' => 12500,
        ]))->assertRedirect();

        $trip = AssetTrip::firstOrFail();
        $jurnal = Journal::with('lines.account')->where('sumber', 'perjalanan')->where('referensi', $trip->nomor)->get();
        $this->assertCount(1, $jurnal);
        $this->assertTrue($jurnal->first()->lines->contains(fn ($l) => $l->account->kode === AccountingService::BEBAN_TRANSPORT && (float) $l->debit === 25000.0));
        $this->assertTrue($jurnal->first()->lines->contains(fn ($l) => $l->account->kode === AccountingService::KAS && (float) $l->kredit === 25000.0));

        // Panggil ulang jurnal otomatis tidak membuat jurnal baru.
        $this->assertNull(app(AccountingService::class)->dariBiayaPerjalanan($trip));
        $this->assertSame(1, Journal::where('sumber', 'perjalanan')->where('referensi', $trip->nomor)->count());

        // Perjalanan di jalan dilengkapi dengan biaya 50.000: jurnal dibuat sekali.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_keluar' => '2026-06-11', 'biaya' => '',
        ]))->assertRedirect();
        $tripJalan = AssetTrip::whereDate('tanggal_keluar', '2026-06-11')->firstOrFail();
        $this->assertSame('jalan', $tripJalan->status);
        $this->assertSame(0, Journal::where('sumber', 'perjalanan')->where('referensi', $tripJalan->nomor)->count());

        $this->actingAs($kasir)->post('/aset/perjalanan/'.$tripJalan->id.'/selesai', [
            'tanggal_kembali' => '2026-06-11', 'jam_kembali' => '15:00', 'km_kembali' => 12520, 'biaya' => 50000,
        ])->assertRedirect(route('assets.trips.show', $tripJalan));

        $jurnalJalan = Journal::with('lines.account')->where('sumber', 'perjalanan')->where('referensi', $tripJalan->nomor)->get();
        $this->assertCount(1, $jurnalJalan);
        $this->assertEqualsWithDelta(50000, $jurnalJalan->first()->lines->sum('debit'), 0.01);

        // Selesaikan ulang ditolak dan tidak menambah jurnal.
        $this->actingAs($kasir)->post('/aset/perjalanan/'.$tripJalan->id.'/selesai', [
            'tanggal_kembali' => '2026-06-11', 'jam_kembali' => '16:00', 'km_kembali' => 12530, 'biaya' => 50000,
        ])->assertSessionHasErrors('trip');
        $this->assertSame(1, Journal::where('sumber', 'perjalanan')->where('referensi', $tripJalan->nomor)->count());

        // Biaya 0 tidak membuat jurnal.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_keluar' => '2026-06-12', 'tanggal_kembali' => '2026-06-12', 'jam_kembali' => '10:00',
            'km_kembali' => 12490, 'biaya' => 0,
        ]))->assertRedirect();
        $tripNol = AssetTrip::whereDate('tanggal_keluar', '2026-06-12')->firstOrFail();
        $this->assertSame(0, Journal::where('sumber', 'perjalanan')->where('referensi', $tripNol->nomor)->count());

        // Laporan aset dan riwayat perjalanan menampilkan total biaya perjalanan.
        $this->actingAs($kasir)->get('/aset/perjalanan')->assertOk()
            ->assertSee('Total Biaya Perjalanan')
            ->assertSee('Rp 75.000');

        // Akun beban belum ada: dibuat otomatis dengan aman.
        JournalLine::query()->delete();
        Journal::query()->delete();
        Account::where('kode', AccountingService::BEBAN_TRANSPORT)->delete();
        app(AccountingService::class)->lupakanCache();
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_keluar' => '2026-06-13', 'tanggal_kembali' => '2026-06-13', 'jam_kembali' => '10:00',
            'km_kembali' => 12490, 'biaya' => 20000,
        ]))->assertRedirect();
        $this->assertDatabaseHas('accounts', ['kode' => AccountingService::BEBAN_TRANSPORT]);
        $tripAkhir = AssetTrip::whereDate('tanggal_keluar', '2026-06-13')->firstOrFail();
        $this->assertSame(1, Journal::where('sumber', 'perjalanan')->where('referensi', $tripAkhir->nomor)->count());

        // Laporan aset menampilkan total biaya perjalanan.
        $bendahara = $this->pengguna('bendahara');
        $this->actingAs($bendahara)->get('/aset/laporan')->assertOk()
            ->assertSee('Biaya Perjalanan Kendaraan')
            ->assertSee('Total Biaya Perjalanan')
            ->assertSee('Rp 95.000');
    }
}
