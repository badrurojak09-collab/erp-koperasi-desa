<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_peran_punya_label_dan_izin_yang_terdaftar(): void
    {
        $roles = config('akses.roles');
        $izin = config('akses.izin');

        foreach (['super_admin', 'ketua', 'bendahara', 'kasir', 'pengurus', 'pengawas'] as $kode) {
            $this->assertArrayHasKey($kode, $roles, 'Peran '.$kode.' harus tersedia.');
            $this->assertNotEmpty($roles[$kode]['label']);
            $this->assertNotEmpty($roles[$kode]['izin']);

            foreach ($roles[$kode]['izin'] as $satu) {
                if ($satu === '*') {
                    continue;
                }
                $this->assertArrayHasKey($satu, $izin, 'Izin '.$satu.' pada peran '.$kode.' harus ada di daftar izin.');
            }
        }
    }

    public function test_super_admin_memiliki_semua_izin(): void
    {
        $admin = $this->pengguna('super_admin');

        foreach (array_keys(config('akses.izin')) as $izin) {
            $this->assertTrue($admin->hasPermission($izin), 'Super admin harus punya izin '.$izin);
            $this->assertTrue($admin->can($izin));
        }
    }

    public function test_pengawas_hanya_bisa_melihat_dan_tidak_bisa_mengubah_data(): void
    {
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota();

        $this->actingAs($pengawas)->get('/dasbor')->assertOk();
        $this->actingAs($pengawas)->get('/anggota')->assertOk()->assertSee($anggota->nama);
        $this->actingAs($pengawas)->get('/anggota/'.$anggota->id)->assertOk();
        $this->actingAs($pengawas)->get('/pengaturan')->assertOk();
        $this->actingAs($pengawas)->get('/laporan')->assertOk();
        $this->actingAs($pengawas)->get('/unit-usaha')->assertOk();
        $this->actingAs($pengawas)->get('/aset')->assertOk();
        $this->actingAs($pengawas)->get('/akuntansi')->assertOk();
        $this->actingAs($pengawas)->get('/simpanan')->assertOk();
        $this->actingAs($pengawas)->get('/simpanan/koreksi')->assertOk();
        $this->actingAs($pengawas)->get('/pinjaman')->assertOk();
        $this->actingAs($pengawas)->get('/pinjaman/angsuran')->assertOk();
        $this->actingAs($pengawas)->get('/pinjaman/simulasi')->assertOk();
        $this->actingAs($pengawas)->get('/anggota/ekspor?format=csv')->assertOk();

        // Tidak boleh menulis data
        $this->actingAs($pengawas)->get('/anggota/tambah')->assertForbidden();
        $this->actingAs($pengawas)->post('/anggota', $this->dataAnggotaValid())->assertForbidden();
        $this->actingAs($pengawas)->get('/anggota/'.$anggota->id.'/ubah')->assertForbidden();
        $this->actingAs($pengawas)->put('/anggota/'.$anggota->id, $this->dataAnggotaValid())->assertForbidden();
        $this->actingAs($pengawas)->delete('/anggota/'.$anggota->id)->assertForbidden();
        $this->actingAs($pengawas)->get('/anggota/impor')->assertForbidden();
        $this->actingAs($pengawas)->get('/pengguna')->assertForbidden();
        $this->actingAs($pengawas)->get('/simpanan/baru')->assertForbidden();
        $this->actingAs($pengawas)->get('/pinjaman/ajukan')->assertForbidden();
        $this->actingAs($pengawas)->get('/simpanan/wajib-massal')->assertForbidden();
        $this->actingAs($pengawas)->put('/pengaturan', $this->dataPengaturanValid())->assertForbidden();

        $this->assertDatabaseHas('members', ['id' => $anggota->id]);
    }

    public function test_kasir_bisa_menambah_anggota_tetapi_tidak_bisa_menghapus(): void
    {
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota();

        $this->actingAs($kasir)->get('/anggota/tambah')->assertOk();
        $this->actingAs($kasir)->post('/anggota', $this->dataAnggotaValid())->assertRedirect();

        $this->actingAs($kasir)->get('/anggota/'.$anggota->id.'/ubah')->assertOk();
        $this->actingAs($kasir)->delete('/anggota/'.$anggota->id)->assertForbidden();
        $this->actingAs($kasir)->get('/pengguna')->assertForbidden();
        $this->actingAs($kasir)->get('/pengaturan')->assertForbidden();
        $this->actingAs($kasir)->put('/pengaturan', $this->dataPengaturanValid())->assertForbidden();
        $this->actingAs($kasir)->get('/modul/kas-akuntansi')->assertNotFound();
        $this->actingAs($kasir)->get('/aset')->assertForbidden();
        $this->actingAs($kasir)->get('/akuntansi')->assertOk();
        $this->actingAs($kasir)->get('/akuntansi/kas/baru')->assertOk();
        $this->actingAs($kasir)->get('/simpanan')->assertOk();
        $this->actingAs($kasir)->get('/simpanan/baru')->assertOk();
        $this->actingAs($kasir)->get('/simpanan/'.$anggota->id.'/koreksi')->assertNotFound();
        $this->actingAs($kasir)->get('/modul/simpanan')->assertNotFound();
    }

    public function test_pengurus_bisa_mengelola_anggota_tetapi_tidak_bisa_menghapus_atau_mengelola_pengguna(): void
    {
        $pengurus = $this->pengguna('pengurus');
        $anggota = $this->anggota();

        $this->actingAs($pengurus)->get('/anggota/tambah')->assertOk();
        $this->actingAs($pengurus)->get('/anggota/impor')->assertOk();
        $this->actingAs($pengurus)->put('/anggota/'.$anggota->id, $this->dataAnggotaValid())->assertRedirect();

        $this->actingAs($pengurus)->delete('/anggota/'.$anggota->id)->assertForbidden();
        $this->actingAs($pengurus)->get('/pengguna')->assertForbidden();
        $this->actingAs($pengurus)->get('/pengguna/tambah')->assertForbidden();

        // Pengurus boleh mencatat simpanan dan mengajukan pinjaman, tetapi tidak memeriksa/menyetujui.
        $this->actingAs($pengurus)->get('/simpanan/baru')->assertOk();
        $this->actingAs($pengurus)->get('/pinjaman/ajukan')->assertOk();
        $this->actingAs($pengurus)->get('/simpanan/wajib-massal')->assertOk();
        $this->actingAs($pengurus)->get('/simpanan?jenis=sukarela')->assertOk();
    }

    public function test_bendahara_bisa_mengubah_pengaturan(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/pengaturan')->assertOk();

        $this->actingAs($bendahara)
            ->put('/pengaturan', $this->dataPengaturanValid(['simpanan_wajib' => '25000']))
            ->assertRedirect(route('settings.index'));

        $this->assertSame('25000', (string) Pengaturan::get('simpanan_wajib'));
    }

    public function test_ketua_bisa_melihat_pengguna_tetapi_tidak_bisa_menambah(): void
    {
        $ketua = $this->pengguna('ketua');

        $this->actingAs($ketua)->get('/pengguna')->assertOk()->assertSee('Manajemen Pengguna');
        $this->actingAs($ketua)->get('/pengguna/tambah')->assertForbidden();
        $this->actingAs($ketua)->post('/pengguna', [])->assertForbidden();
    }

    public function test_super_admin_bisa_mengakses_manajemen_pengguna(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)->get('/pengguna')->assertOk();
        $this->actingAs($admin)->get('/pengguna/tambah')->assertOk();
    }

    public function test_menu_modul_mengikuti_izin_pengguna(): void
    {
        $pengawas = $this->pengguna('pengawas');

        // Tidak ada lagi modul placeholder: semua modul sudah punya halaman nyata.
        $this->assertSame([], config('akses.modul'));

        $this->actingAs($pengawas)->get('/unit-usaha')->assertOk()->assertSee('Unit Usaha');
        $this->actingAs($pengawas)->get('/laporan')->assertOk()->assertSee('Rapat Anggota Tahunan');
        $this->actingAs($pengawas)->get('/aset')->assertOk()->assertSee('Manajemen Aset');
        $this->actingAs($pengawas)->get('/akuntansi')->assertOk()->assertSee('Buku Kas Harian');
        $this->actingAs($pengawas)->get('/modul/tidak-ada')->assertNotFound();
        $this->actingAs($pengawas)->get('/modul/unit-usaha')->assertNotFound();

        $kasir = $this->pengguna('kasir');
        $this->actingAs($kasir)->get('/modul/pinjaman')->assertNotFound();
        $this->actingAs($kasir)->get('/modul/unit-usaha')->assertNotFound();
        $this->actingAs($kasir)->get('/modul/simpanan')->assertNotFound();
        $this->actingAs($kasir)->get('/unit-usaha')->assertOk();
        $this->actingAs($kasir)->get('/akuntansi/jurnal/baru')->assertForbidden();
    }

    public function test_navigasi_menyembunyikan_menu_tanpa_izin(): void
    {
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota();

        $this->actingAs($kasir)->get('/dasbor')
            ->assertOk()
            ->assertSee('Data Anggota')
            ->assertDontSee('Manajemen Pengguna');
        $this->assertInstanceOf(Member::class, $anggota);
    }
}
