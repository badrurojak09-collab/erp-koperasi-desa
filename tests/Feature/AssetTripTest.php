<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetTrip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetTripTest extends TestCase
{
    use RefreshDatabase;

    protected AssetCategory $kategoriKendaraan;

    protected AssetCategory $kategoriPeralatan;

    protected Asset $motor;

    protected Asset $mobil;

    protected Asset $laptop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategoriKendaraan = AssetCategory::create([
            'kode' => 'AST-KND', 'nama' => 'Kendaraan', 'umur_ekonomis' => 8, 'metode' => 'saldo_menurun',
        ]);
        $this->kategoriPeralatan = AssetCategory::create([
            'kode' => 'AST-PRL', 'nama' => 'Peralatan Kantor', 'umur_ekonomis' => 5, 'metode' => 'garis_lurus',
        ]);

        $this->motor = Asset::create([
            'asset_category_id' => $this->kategoriKendaraan->id, 'kode' => 'AST-2025-0001',
            'nama' => 'Sepeda Motor Operasional', 'merek_tipe' => 'Honda Supra X 125', 'nomor_polisi' => 'R 4567 AB',
            'tanggal_perolehan' => '2025-03-01', 'harga_perolehan' => 18000000, 'nilai_sisa' => 2000000,
            'umur_ekonomis' => 8, 'metode' => 'saldo_menurun', 'status' => 'aktif', 'lokasi' => 'Kantor Koperasi',
        ]);
        $this->mobil = Asset::create([
            'asset_category_id' => $this->kategoriKendaraan->id, 'kode' => 'AST-2025-0002',
            'nama' => 'Mobil Pick Up Operasional', 'merek_tipe' => 'Suzuki Carry', 'nomor_polisi' => 'R 8899 CD',
            'tanggal_perolehan' => '2025-04-01', 'harga_perolehan' => 85000000, 'nilai_sisa' => 10000000,
            'umur_ekonomis' => 8, 'metode' => 'saldo_menurun', 'status' => 'aktif', 'lokasi' => 'Kantor Koperasi',
        ]);
        $this->laptop = Asset::create([
            'asset_category_id' => $this->kategoriPeralatan->id, 'kode' => 'AST-2025-0003',
            'nama' => 'Laptop Kasir', 'tanggal_perolehan' => '2025-01-10', 'harga_perolehan' => 8500000,
            'nilai_sisa' => 500000, 'umur_ekonomis' => 5, 'metode' => 'garis_lurus', 'status' => 'aktif',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataPerjalanan(array $ubah = []): array
    {
        return array_merge([
            'asset_id' => $this->motor->id,
            'tanggal_keluar' => '2026-05-10',
            'jam_keluar' => '08:00',
            'tanggal_kembali' => '',
            'jam_kembali' => '',
            'tujuan' => 'Cilacap Kota',
            'keperluan' => 'Antar barang pesanan anggota',
            'driver_nama' => 'Budi Santoso',
            'km_berangkat' => 12480,
            'km_kembali' => '',
            'biaya' => 25000,
            'keterangan' => 'Barang pesanan anggota',
            'ketua_nama' => '',
            'manager_nama' => 'Siti Aminah',
        ], $ubah);
    }

    public function test_catat_perjalanan_nomor_otomatis_dan_surat_jalan_berkop(): void
    {
        $kasir = $this->pengguna('kasir');

        $this->actingAs($kasir)->get('/aset/perjalanan/baru')->assertOk()
            ->assertSee('Catat Perjalanan Kendaraan')
            ->assertSee('Sepeda Motor Operasional');

        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan())->assertRedirect();
        $trip = AssetTrip::firstOrFail();
        $this->assertMatchesRegularExpression('/^SJ-2026-\d{6}$/', $trip->nomor);
        $this->assertSame('SJ-2026-000001', $trip->nomor);
        $this->assertSame('jalan', $trip->status);
        $this->assertNull($trip->tanggal_kembali);
        $this->assertNull($trip->jarak_tempuh);
        $this->assertSame('H. Slamet Riyadi', $trip->ketua_nama);
        $this->assertSame('Siti Aminah', $trip->manager_nama);
        $this->assertSame('Budi Santoso', $trip->driver_nama);

        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_keluar' => '2026-05-11', 'tujuan' => 'Pasar Wage', 'driver_nama' => 'Dewi Lestari',
        ]))->assertRedirect();
        $trip2 = AssetTrip::where('nomor', 'SJ-2026-000002')->firstOrFail();
        $this->assertSame('jalan', $trip2->status);

        $this->actingAs($kasir)->get('/aset/perjalanan')->assertOk()
            ->assertSee('Riwayat Perjalanan Kendaraan')
            ->assertSee('SJ-2026-000001')
            ->assertSee('SJ-2026-000002')
            ->assertSee('Budi Santoso')
            ->assertSee('Di Jalan');

        // Surat jalan berkop memakai layout print.
        $surat = $this->actingAs($kasir)->get('/aset/perjalanan/'.$trip->id.'/surat-jalan');
        $surat->assertOk()
            ->assertSee('SURAT JALAN')
            ->assertSee('SJ-2026-000001')
            ->assertSee('Sepeda Motor Operasional')
            ->assertSee('Honda Supra X 125')
            ->assertSee('R 4567 AB')
            ->assertSee('Budi Santoso')
            ->assertSee('Cilacap Kota')
            ->assertSee('Antar barang pesanan anggota')
            ->assertSee('08:00')
            ->assertSee('12.480')
            ->assertSee('Mengetahui')
            ->assertSee('Ketua Koperasi')
            ->assertSee('H. Slamet Riyadi')
            ->assertSee('Manager')
            ->assertSee('Siti Aminah')
            ->assertSee('Driver')
            ->assertSee('ttd-grid--3', false)
            ->assertSee('ttd-wilayah', false)
            ->assertSee('doc-title', false)
            ->assertSee('Cetak / Simpan PDF');
        $html = $surat->getContent();
        $this->assertStringContainsString('print-toolbar', $html);
        $this->assertStringContainsString('KOPERASI DESA SUKAMAJU SEJAHTERA', strtoupper($html));

        $pengawas = $this->pengguna('pengawas');
        $this->actingAs($pengawas)->get('/aset/perjalanan/'.$trip->id.'/surat-jalan')->assertOk()->assertSee('SURAT JALAN');
    }

    public function test_validasi_km_jarak_tempuh_dan_tujuan_penggunaan(): void
    {
        $kasir = $this->pengguna('kasir');

        // KM setelah sampai lebih kecil dari KM sebelum berangkat ditolak.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'km_berangkat' => 12500, 'km_kembali' => 12400,
        ]))->assertSessionHasErrors('km_kembali');
        $this->assertSame(0, AssetTrip::count());

        // Tujuan penggunaan wajib diisi.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'keperluan' => '',
        ]))->assertSessionHasErrors('keperluan');

        // Tujuan wajib diisi dan driver wajib diisi.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan(['tujuan' => '']))->assertSessionHasErrors('tujuan');
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan(['driver_nama' => '']))->assertSessionHasErrors('driver_nama');

        // Tanggal kembali tanpa jam kembali ditolak.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_kembali' => '2026-05-10', 'jam_kembali' => '',
        ]))->assertSessionHasErrors('jam_kembali');

        // Jam kembali lebih awal dari jam keluar pada hari yang sama ditolak.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_kembali' => '2026-05-10', 'jam_kembali' => '07:00',
        ]))->assertSessionHasErrors('jam_kembali');

        // Tanggal kembali sebelum tanggal keluar ditolak.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_kembali' => '2026-05-09', 'jam_kembali' => '10:00',
        ]))->assertSessionHasErrors('tanggal_kembali');

        $this->assertSame(0, AssetTrip::count());

        // Dua KM terisi: jarak tempuh dihitung otomatis.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'km_berangkat' => 12500, 'km_kembali' => 12548,
            'tanggal_kembali' => '2026-05-10', 'jam_kembali' => '11:30',
        ]))->assertRedirect();
        $trip = AssetTrip::firstOrFail();
        $this->assertEqualsWithDelta(48, $trip->jarak_tempuh, 0.01);
        $this->assertEqualsWithDelta(12548, $trip->km_kembali, 0.01);
        $this->assertSame('selesai', $trip->status);
        $this->assertNotNull($trip->selesai_at);

        // Tanpa KM: jarak tempuh tetap kosong, tidak error.
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan([
            'km_berangkat' => '', 'km_kembali' => '',
        ]))->assertRedirect();
        $trip2 = AssetTrip::where('id', '!=', $trip->id)->firstOrFail();
        $this->assertNull($trip2->jarak_tempuh);
        $this->assertNull($trip2->km_berangkat);
    }

    public function test_lengkapi_perjalanan_menandai_selesai_dengan_validasi_km(): void
    {
        $kasir = $this->pengguna('kasir');
        $this->actingAs($kasir)->post('/aset/perjalanan', $this->dataPerjalanan())->assertRedirect();
        $trip = AssetTrip::firstOrFail();
        $this->assertSame('jalan', $trip->status);

        $this->actingAs($kasir)->get('/aset/perjalanan/'.$trip->id)->assertOk()
            ->assertSee('Lengkapi Perjalanan')
            ->assertSee('Di Jalan');

        // KM setelah sampai lebih kecil dari KM berangkat ditolak.
        $this->actingAs($kasir)->post('/aset/perjalanan/'.$trip->id.'/selesai', [
            'tanggal_kembali' => '2026-05-12', 'jam_kembali' => '16:30', 'km_kembali' => 12400, 'biaya' => 50000,
        ])->assertSessionHasErrors('km_kembali');
        $this->assertSame('jalan', $trip->fresh()->status);

        // Tanggal kembali sebelum tanggal keluar ditolak.
        $this->actingAs($kasir)->post('/aset/perjalanan/'.$trip->id.'/selesai', [
            'tanggal_kembali' => '2026-05-09', 'jam_kembali' => '16:30', 'km_kembali' => 12500,
        ])->assertSessionHasErrors('tanggal_kembali');

        // Tanggal kembali wajib diisi.
        $this->actingAs($kasir)->post('/aset/perjalanan/'.$trip->id.'/selesai', [
            'tanggal_kembali' => '', 'jam_kembali' => '16:30', 'km_kembali' => 12500,
        ])->assertSessionHasErrors('tanggal_kembali');

        // Lengkapi dengan data benar: jarak 48 km.
        $this->actingAs($kasir)->post('/aset/perjalanan/'.$trip->id.'/selesai', [
            'tanggal_kembali' => '2026-05-12', 'jam_kembali' => '16:30', 'km_kembali' => 12528,
            'biaya' => 50000, 'keterangan' => 'Sudah tiba di kantor',
        ])->assertRedirect(route('assets.trips.show', $trip));

        $trip->refresh();
        $this->assertSame('selesai', $trip->status);
        $this->assertSame('2026-05-12', $trip->tanggal_kembali->toDateString());
        $this->assertSame('16:30', $trip->jam_kembali);
        $this->assertEqualsWithDelta(12528, $trip->km_kembali, 0.01);
        $this->assertEqualsWithDelta(48, $trip->jarak_tempuh, 0.01);
        $this->assertEqualsWithDelta(50000, $trip->biaya, 0.01);
        $this->assertSame('Sudah tiba di kantor', $trip->keterangan);
        $this->assertNotNull($trip->selesai_at);

        $this->actingAs($kasir)->get('/aset/perjalanan/'.$trip->id)->assertOk()
            ->assertSee('Perjalanan Selesai')
            ->assertDontSee('Lengkapi Perjalanan');

        // Perjalanan yang sudah selesai tidak dapat diselesaikan lagi.
        $this->actingAs($kasir)->post('/aset/perjalanan/'.$trip->id.'/selesai', [
            'tanggal_kembali' => '2026-05-12', 'jam_kembali' => '17:00', 'km_kembali' => 12550,
        ])->assertSessionHasErrors('trip');
        $this->assertEqualsWithDelta(48, $trip->fresh()->jarak_tempuh, 0.01);
    }

    public function test_riwayat_filter_dan_ringkasan_perjalanan_di_detail_kendaraan(): void
    {
        $bendahara = $this->pengguna('bendahara');

        // Motor: satu selesai (jarak 30), satu masih di jalan.
        $this->actingAs($bendahara)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_keluar' => '2026-05-01', 'km_berangkat' => 12480, 'km_kembali' => 12510,
            'tanggal_kembali' => '2026-05-01', 'jam_kembali' => '11:30', 'driver_nama' => 'Budi Santoso',
            'tujuan' => 'Cilacap Kota', 'biaya' => 50000,
        ]))->assertRedirect();
        $this->actingAs($bendahara)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_keluar' => '2026-05-05', 'km_berangkat' => 12510, 'km_kembali' => '',
            'driver_nama' => 'Budi Santoso', 'tujuan' => 'Pasar Wage', 'biaya' => '',
        ]))->assertRedirect();
        // Mobil: satu selesai oleh driver lain.
        $this->actingAs($bendahara)->post('/aset/perjalanan', $this->dataPerjalanan([
            'asset_id' => $this->mobil->id, 'tanggal_keluar' => '2026-05-03', 'km_berangkat' => 40000, 'km_kembali' => 40100,
            'tanggal_kembali' => '2026-05-03', 'jam_kembali' => '15:00', 'driver_nama' => 'Dewi Lestari',
            'tujuan' => 'Kantor Kecamatan', 'biaya' => 100000,
        ]))->assertRedirect();

        $tripMotorSelesai = AssetTrip::where('asset_id', $this->motor->id)->where('status', 'selesai')->firstOrFail();
        $tripMotorJalan = AssetTrip::where('asset_id', $this->motor->id)->where('status', 'jalan')->firstOrFail();
        $tripMobil = AssetTrip::where('asset_id', $this->mobil->id)->firstOrFail();

        // Bersihkan pesan flash dari aksi sebelumnya agar tidak ikut terhitung pada pencarian teks.
        $this->flushSession();

        // Filter kendaraan.
        $this->actingAs($bendahara)->get('/aset/perjalanan?asset='.$this->motor->id)->assertOk()
            ->assertSee($tripMotorSelesai->nomor)
            ->assertSee($tripMotorJalan->nomor)
            ->assertDontSee($tripMobil->nomor);
        // Filter status.
        $this->actingAs($bendahara)->get('/aset/perjalanan?status=jalan')->assertOk()
            ->assertSee($tripMotorJalan->nomor)
            ->assertDontSee($tripMotorSelesai->nomor)
            ->assertDontSee($tripMobil->nomor);
        $this->actingAs($bendahara)->get('/aset/perjalanan?status=selesai')->assertOk()
            ->assertSee($tripMotorSelesai->nomor)
            ->assertSee($tripMobil->nomor)
            ->assertDontSee($tripMotorJalan->nomor);
        // Filter driver.
        $this->actingAs($bendahara)->get('/aset/perjalanan?driver=Dewi+Lestari')->assertOk()
            ->assertSee($tripMobil->nomor)
            ->assertDontSee($tripMotorSelesai->nomor);
        // Filter tanggal.
        $this->actingAs($bendahara)->get('/aset/perjalanan?dari=2026-05-04&sampai=2026-05-06')->assertOk()
            ->assertSee($tripMotorJalan->nomor)
            ->assertDontSee($tripMotorSelesai->nomor)
            ->assertDontSee($tripMobil->nomor);

        // Ringkasan dan perjalanan terakhir di detail kendaraan.
        $this->actingAs($bendahara)->get('/aset/'.$this->motor->id)->assertOk()
            ->assertSee('Riwayat Perjalanan Kendaraan')
            ->assertSee('Total jarak tempuh 30,00 km dari 2 perjalanan tercatat')
            ->assertSee('Perjalanan terakhir')
            ->assertSee($tripMotorJalan->nomor)
            ->assertSee($tripMotorSelesai->nomor)
            ->assertSee('Honda Supra X 125')
            ->assertSee('R 4567 AB');

        // Halaman daftar aset menampilkan tombol riwayat perjalanan.
        $this->actingAs($bendahara)->get('/aset')->assertOk()->assertSee('Riwayat Perjalanan Kendaraan');
    }

    public function test_hak_akses_riwayat_perjalanan_kendaraan(): void
    {
        $this->actingAs($this->pengguna('bendahara'))->post('/aset/perjalanan', $this->dataPerjalanan())->assertRedirect();
        $trip = AssetTrip::firstOrFail();

        // Kasir dan pengurus boleh melihat dan mencatat perjalanan.
        foreach (['kasir', 'pengurus'] as $role) {
            $user = $this->pengguna($role);
            $this->actingAs($user)->get('/aset/perjalanan')->assertOk();
            $this->actingAs($user)->get('/aset/perjalanan/'.$trip->id)->assertOk();
            $this->actingAs($user)->get('/aset/perjalanan/'.$trip->id.'/surat-jalan')->assertOk();
            $this->actingAs($user)->get('/aset/perjalanan/baru')->assertOk();
            $this->actingAs($user)->get('/dasbor')->assertOk()->assertSee('Manajemen Aset')->assertSee('Riwayat Perjalanan');

            // Masih tidak boleh mengelola aset (daftar aset, tambah, mutasi).
            $this->actingAs($user)->get('/aset')->assertForbidden();
            $this->actingAs($user)->get('/aset/baru')->assertForbidden();
            $this->actingAs($user)->get('/aset/'.$this->motor->id)->assertForbidden();
        }

        $pengurus = $this->pengguna('pengurus');
        $this->actingAs($pengurus)->post('/aset/perjalanan', $this->dataPerjalanan([
            'tanggal_keluar' => '2026-06-01', 'tujuan' => 'Rapat Kecamatan',
        ]))->assertRedirect();
        $tripBaru = AssetTrip::where('tujuan', 'Rapat Kecamatan')->firstOrFail();
        $this->actingAs($pengurus)->post('/aset/perjalanan/'.$tripBaru->id.'/selesai', [
            'tanggal_kembali' => '2026-06-01', 'jam_kembali' => '12:00', 'km_kembali' => 12490,
        ])->assertRedirect(route('assets.trips.show', $tripBaru));
        $this->assertSame('selesai', $tripBaru->fresh()->status);

        // Ketua dan pengawas hanya lihat laporan & cetak, tidak boleh mencatat/mengubah.
        foreach (['ketua', 'pengawas'] as $role) {
            $user = $this->pengguna($role);
            $this->actingAs($user)->get('/aset/perjalanan')->assertOk();
            $this->actingAs($user)->get('/aset/perjalanan/'.$trip->id)->assertOk();
            $this->actingAs($user)->get('/aset/perjalanan/'.$trip->id.'/surat-jalan')->assertOk();
            $this->actingAs($user)->get('/dasbor')->assertOk()->assertSee('Daftar Aset')->assertSee('Riwayat Perjalanan');

            $this->actingAs($user)->get('/aset/perjalanan/baru')->assertForbidden();
            $this->actingAs($user)->post('/aset/perjalanan', $this->dataPerjalanan())->assertForbidden();
            $this->actingAs($user)->post('/aset/perjalanan/'.$trip->id.'/selesai', [
                'tanggal_kembali' => '2026-05-12', 'jam_kembali' => '12:00',
            ])->assertForbidden();
        }

        // Bendahara dan super_admin kelola semua.
        foreach (['bendahara', 'super_admin'] as $role) {
            $user = $this->pengguna($role);
            $this->actingAs($user)->get('/aset/perjalanan')->assertOk();
            $this->actingAs($user)->get('/aset/perjalanan/baru')->assertOk();
            $this->actingAs($user)->post('/aset/perjalanan', $this->dataPerjalanan([
                'tanggal_keluar' => '2026-07-01', 'tujuan' => 'Tujuan '.$role,
            ]))->assertRedirect();
            $baru = AssetTrip::where('tujuan', 'Tujuan '.$role)->firstOrFail();
            $this->actingAs($user)->post('/aset/perjalanan/'.$baru->id.'/selesai', [
                'tanggal_kembali' => '2026-07-02', 'jam_kembali' => '10:00', 'km_kembali' => 12500,
            ])->assertRedirect(route('assets.trips.show', $baru));
            $this->assertSame('selesai', $baru->fresh()->status);
            $this->assertEqualsWithDelta(20, $baru->fresh()->jarak_tempuh, 0.01);
        }

        // Tamu (belum login) diarahkan ke halaman login.
        auth()->logout();
        $this->get('/aset/perjalanan')->assertRedirect(route('login'));
    }
}
