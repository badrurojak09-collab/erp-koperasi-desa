<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_tambah_anggota_membuat_nomor_anggota_otomatis(): void
    {
        $admin = $this->pengguna('super_admin');
        $data = $this->dataAnggotaValid(['nik' => '3301011505900001', 'nama' => 'Slamet Uji', 'tanggal_masuk' => '2026-05-10']);

        $this->actingAs($admin)
            ->post('/anggota', $data)
            ->assertRedirect();

        $anggota = Member::where('nik', '3301011505900001')->firstOrFail();
        $this->assertSame('ANG-2026-0001', $anggota->nomor_anggota);
        $this->assertSame('Slamet Uji', $anggota->nama);
        $this->assertSame($admin->id, $anggota->created_by);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'tambah_anggota',
            'subject_id' => $anggota->id,
        ]);
    }

    public function test_nomor_anggota_berurutan_dan_kembali_ke_0001_di_tahun_baru(): void
    {
        $this->anggota(['tanggal_masuk' => '2026-02-01']);
        $this->anggota(['tanggal_masuk' => '2026-11-20']);
        $this->anggota(['tanggal_masuk' => '2027-01-05']);
        $this->anggota(['tanggal_masuk' => '2027-06-01']);
        $this->anggota(['tanggal_masuk' => '2025-12-31']);

        $nomor = Member::orderBy('id')->pluck('nomor_anggota')->all();

        $this->assertSame([
            'ANG-2026-0001',
            'ANG-2026-0002',
            'ANG-2027-0001',
            'ANG-2027-0002',
            'ANG-2025-0001',
        ], $nomor);
    }

    public function test_form_tambah_anggota_dapat_dibuka(): void
    {
        $pengurus = $this->pengguna('pengurus');

        $this->actingAs($pengurus)
            ->get('/anggota/tambah')
            ->assertOk()
            ->assertSee('Tambah Anggota')
            ->assertSee('ANG-');
    }

    public function test_validasi_data_anggota(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->from('/anggota/tambah')
            ->post('/anggota', ['nik' => '123', 'nama' => '', 'jenis_kelamin' => 'X', 'status' => 'entah'])
            ->assertSessionHasErrors(['nik', 'nama', 'jenis_kelamin', 'status', 'tanggal_masuk']);

        // NIK ganda ditolak
        $anggota = $this->anggota();

        $this->actingAs($admin)
            ->post('/anggota', $this->dataAnggotaValid(['nik' => $anggota->nik]))
            ->assertSessionHasErrors('nik');

        $this->assertSame(1, Member::count());
    }

    public function test_ubah_data_anggota_tanpa_mengubah_nomor(): void
    {
        $pengurus = $this->pengguna('pengurus');
        $anggota = $this->anggota();
        $anggota->forceFill(['nomor_anggota' => 'ANG-2026-0042'])->save();

        $this->actingAs($pengurus)->get('/anggota/'.$anggota->id.'/ubah')->assertOk();

        $this->actingAs($pengurus)
            ->put('/anggota/'.$anggota->id, $this->dataAnggotaValid([
                'nik' => $anggota->nik,
                'nama' => 'Nama Sudah Diubah',
                'status' => 'nonaktif',
            ]))
            ->assertRedirect(route('members.show', $anggota));

        $anggota->refresh();
        $this->assertSame('Nama Sudah Diubah', $anggota->nama);
        $this->assertSame('nonaktif', $anggota->status);
        $this->assertSame('ANG-2026-0042', $anggota->nomor_anggota);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_anggota', 'subject_id' => $anggota->id]);
    }

    public function test_hapus_anggota(): void
    {
        $admin = $this->pengguna('super_admin');
        $anggota = $this->anggota();

        $this->actingAs($admin)
            ->delete('/anggota/'.$anggota->id)
            ->assertRedirect(route('members.index'));

        $this->assertDatabaseMissing('members', ['id' => $anggota->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hapus_anggota']);
    }

    public function test_upload_dan_hapus_foto_anggota(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->post('/anggota', $this->dataAnggotaValid(['foto' => UploadedFile::fake()->image('foto.jpg', 300, 400)]))
            ->assertRedirect();

        $anggota = Member::firstOrFail();
        $this->assertNotNull($anggota->foto_path);
        $this->assertFileExists(public_path($anggota->foto_path));

        $path = $anggota->foto_path;

        $this->actingAs($admin)
            ->delete('/anggota/'.$anggota->id)
            ->assertRedirect(route('members.index'));

        $this->assertFileDoesNotExist(public_path($path));
    }

    public function test_detail_anggota_menampilkan_data(): void
    {
        $pengurus = $this->pengguna('pengurus');
        $anggota = $this->anggota(['nama' => 'Rudi Hartono Uji', 'nik' => '3301010101700009']);

        $this->actingAs($pengurus)
            ->get('/anggota/'.$anggota->id)
            ->assertOk()
            ->assertSee('Rudi Hartono Uji')
            ->assertSee('3301010101700009')
            ->assertSee($anggota->nomor_anggota);
    }

    public function test_pencarian_dan_filter_anggota(): void
    {
        $pengurus = $this->pengguna('pengurus');

        $budi = $this->anggota(['nama' => 'Budi Pencarian', 'status' => 'aktif', 'desa' => 'Sukamaju', 'jenis_kelamin' => 'L']);
        $siti = $this->anggota(['nama' => 'Siti Pencarian', 'status' => 'nonaktif', 'desa' => 'Mekarsari', 'jenis_kelamin' => 'P']);
        $this->anggota(['nama' => 'Andi Lain', 'status' => 'keluar', 'desa' => 'Sukamaju', 'jenis_kelamin' => 'L']);

        $this->actingAs($pengurus)
            ->get('/anggota?q=Pencarian')
            ->assertOk()
            ->assertSee('Budi Pencarian')
            ->assertSee('Siti Pencarian')
            ->assertDontSee('Andi Lain');

        $this->actingAs($pengurus)
            ->get('/anggota?status=nonaktif')
            ->assertOk()
            ->assertSee('Siti Pencarian')
            ->assertDontSee('Budi Pencarian');

        $this->actingAs($pengurus)
            ->get('/anggota?desa=Mekarsari')
            ->assertOk()
            ->assertSee('Siti Pencarian')
            ->assertDontSee('Budi Pencarian');

        $this->actingAs($pengurus)
            ->get('/anggota?jenis_kelamin=L&q=Pencarian')
            ->assertOk()
            ->assertSee('Budi Pencarian')
            ->assertDontSee('Siti Pencarian');

        $this->actingAs($pengurus)
            ->get('/anggota?q='.$budi->nik)
            ->assertOk()
            ->assertSee('Budi Pencarian');

        $this->assertInstanceOf(Member::class, $siti);
    }
}
