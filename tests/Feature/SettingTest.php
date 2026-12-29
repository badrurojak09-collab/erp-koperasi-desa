<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dapat_melihat_halaman_pengaturan(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee('Profil Koperasi')
            ->assertSee('Periode &amp; Tahun Buku', false)
            ->assertSee('Tarif &amp; Ketentuan Simpan Pinjam', false)
            ->assertSee('Logo, Kop Surat &amp; QRIS', false)
            ->assertSee('Tema & Warna Aksen')
            ->assertSee('Hijau Hutan');
    }

    public function test_pengaturan_dapat_diubah_dan_tersimpan(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->put('/pengaturan', $this->dataPengaturanValid([
                'nama_koperasi' => 'Koperasi Desa Makmur Sentosa',
                'ketua_nama' => 'Bapak Ketua Baru',
                'simpanan_pokok' => '150000',
                'simpanan_wajib' => '25000',
                'bunga_pinjaman_default' => '10.5',
                'denda_keterlambatan_persen' => '2',
                'tema' => 'terang',
                'warna_aksen' => 'laut',
            ]))
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('status');

        $this->assertSame('Koperasi Desa Makmur Sentosa', Pengaturan::get('nama_koperasi'));
        $this->assertSame('Bapak Ketua Baru', Pengaturan::get('ketua_nama'));
        $this->assertSame('150000', (string) Pengaturan::get('simpanan_pokok'));
        $this->assertSame('25000', (string) Pengaturan::get('simpanan_wajib'));
        $this->assertSame('10.5', (string) Pengaturan::get('bunga_pinjaman_default'));
        $this->assertSame('2', (string) Pengaturan::get('denda_keterlambatan_persen'));
        $this->assertSame('terang', Pengaturan::get('tema'));
        $this->assertSame('laut', Pengaturan::get('warna_aksen'));

        $this->assertDatabaseHas('settings', ['key' => 'nama_koperasi', 'value' => 'Koperasi Desa Makmur Sentosa']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_pengaturan']);

        // Variabel tampilan mengikuti tema & aksen baru
        $variabel = Pengaturan::variabelTampilan();
        $this->assertSame('#ffffff', $variabel['--surface']);
        $this->assertSame(config('koperasi.aksen.laut.primary'), $variabel['--accent']);
    }

    public function test_tema_tersimpan_dan_tampil_di_halaman(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)->put('/pengaturan', $this->dataPengaturanValid([
            'tema' => 'gelap',
            'warna_aksen' => 'marun',
        ]))->assertRedirect();

        $this->actingAs($admin)->get('/dasbor')
            ->assertOk()
            ->assertSee('--bg: #121a17;', false)
            ->assertSee('--accent: '.config('koperasi.aksen.marun.primary').';', false);
    }

    public function test_validasi_pengaturan(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->from('/pengaturan')
            ->put('/pengaturan', $this->dataPengaturanValid([
                'nama_koperasi' => '',
                'tahun_buku' => '1800',
                'periode_mulai' => '2026-12-31',
                'periode_selesai' => '2026-01-01',
                'simpanan_pokok' => '-500',
                'bunga_pinjaman_default' => '150',
                'denda_keterlambatan_persen' => '-1',
                'tema' => 'tidak-ada',
                'warna_aksen' => 'pelangi',
            ]))
            ->assertSessionHasErrors([
                'nama_koperasi', 'tahun_buku', 'periode_selesai', 'simpanan_pokok',
                'bunga_pinjaman_default', 'denda_keterlambatan_persen', 'tema', 'warna_aksen',
            ]);

        $this->assertSame(0, Setting::count());
    }

    public function test_upload_logo_lalu_hapus(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->put('/pengaturan', $this->dataPengaturanValid([
                'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
            ]))
            ->assertRedirect(route('settings.index'));

        $path = Pengaturan::get('logo_path');
        $this->assertNotEmpty($path);
        $this->assertFileExists(public_path($path));

        $this->actingAs($admin)
            ->put('/pengaturan', $this->dataPengaturanValid(['hapus_logo' => '1']))
            ->assertRedirect(route('settings.index'));

        $this->assertSame('', Pengaturan::get('logo_path'));
        $this->assertFileDoesNotExist(public_path($path));
    }

    public function test_logo_harus_berupa_gambar(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->from('/pengaturan')
            ->put('/pengaturan', $this->dataPengaturanValid([
                'logo' => UploadedFile::fake()->create('logo.pdf', 50, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('logo');
    }
}
