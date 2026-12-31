<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function peran(string $slug, array $izin = [], array $atribut = []): Role
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            array_merge([
                'nama' => ucwords(str_replace('_', ' ', $slug)),
                'keterangan' => 'Peran uji '.$slug,
                'is_builtin' => false,
            ], $atribut),
        );
        $role->sinkronIzin($izin);

        return $role->fresh();
    }

    public function test_crud_pengguna_lengkap_dengan_email_opsional_multi_peran_dan_pegawai(): void
    {
        $admin = $this->pengguna('super_admin');
        $kasir = Role::where('slug', 'kasir')->firstOrFail();
        $kustom = $this->peran('operator_uji', ['members.view', 'reports.view']);
        $pegawai = Employee::create([
            'nama' => 'Pegawai Uji Pengguna',
            'jabatan' => 'karyawan',
            'unit' => 'Kantor Pusat',
            'tanggal_masuk' => '2025-01-02',
            'status' => 'aktif',
            'gaji_pokok' => 1500000,
        ]);

        $this->actingAs($admin)->post('/pengguna', [
            'name' => 'Pengguna Multi',
            'username' => 'penggunamulti',
            'no_hp' => '081299990000',
            'roles' => [$kasir->id, $kustom->id],
            'employee_id' => $pegawai->id,
            'is_active' => '1',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ])->assertRedirect(route('users.index'))->assertSessionHas('status');

        $user = User::where('username', 'penggunamulti')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertSame('081299990000', $user->no_hp);
        $this->assertSame('kasir', $user->role);
        $this->assertSame(2, $user->roles()->count());
        $this->assertSame($user->id, $pegawai->fresh()->user_id);
        $this->assertTrue(Hash::check('Rahasia123!', $user->password));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_pengguna', 'subject_id' => $user->id]);

        $this->actingAs($admin)->get('/pengguna?q=081299990000')
            ->assertOk()->assertSee('Pengguna Multi');

        $this->actingAs($admin)->get('/pengguna?role=operator_uji')
            ->assertOk()->assertSee('Pengguna Multi');

        $this->actingAs($admin)->put('/pengguna/'.$user->id, [
            'name' => 'Pengguna Multi Diubah',
            'username' => 'penggunamulti',
            'no_hp' => '081299990001',
            'roles' => [$kasir->id],
            'employee_id' => $pegawai->id,
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Pengguna Multi Diubah', $user->name);
        $this->assertSame(1, $user->roles()->count());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_peran_pengguna', 'subject_id' => $user->id]);

        $this->actingAs($admin)->post('/pengguna/'.$user->id.'/reset-sandi', [
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('SandiBaru123!', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'reset_sandi_pengguna', 'subject_id' => $user->id]);

        $this->actingAs($admin)->delete('/pengguna/'.$user->id)->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hapus_pengguna']);
    }

    public function test_ganti_sandi_sendiri_dan_validasi_panjang_minimum(): void
    {
        $admin = $this->pengguna('super_admin');
        $user = $this->pengguna('pengurus');

        $this->actingAs($admin)->put('/pengaturan/pengguna', [
            'users_password_min' => 10,
            'users_session_idle_minutes' => 45,
            'users_force_password_change' => '0',
            'users_protected_permissions' => ['users.manage', 'roles.manage'],
        ])->assertRedirect(route('settings.users.index'));

        $this->assertSame('10', (string) Pengaturan::get('users_password_min'));
        $this->assertSame('45', (string) Pengaturan::get('users_session_idle_minutes'));
        $this->assertSame('users.manage,roles.manage', Pengaturan::get('users_protected_permissions'));

        $this->actingAs($user)->put('/ganti-sandi', [
            'current_password' => 'Koperasi123!',
            'password' => 'Pendek123',
            'password_confirmation' => 'Pendek123',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put('/ganti-sandi', [
            'current_password' => 'SalahSekali!',
            'password' => 'SandiPanjang123',
            'password_confirmation' => 'SandiPanjang123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/ganti-sandi', [
            'current_password' => 'Koperasi123!',
            'password' => 'SandiPanjang123',
            'password_confirmation' => 'SandiPanjang123',
        ])->assertRedirect(route('password.edit'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('SandiPanjang123', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ganti_sandi', 'user_id' => $user->id]);

        // Validasi pengaturan pengguna.
        $this->actingAs($admin)->from('/pengaturan/pengguna')->put('/pengaturan/pengguna', [
            'users_password_min' => 3,
            'users_session_idle_minutes' => -1,
        ])->assertSessionHasErrors(['users_password_min', 'users_session_idle_minutes']);
    }

    public function test_paksa_ganti_sandi_saat_login_pertama_dan_sesi_menganggur(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)->put('/pengaturan/pengguna', [
            'users_password_min' => 8,
            'users_session_idle_minutes' => 30,
            'users_force_password_change' => '1',
            'users_protected_permissions' => ['users.manage', 'roles.manage'],
        ])->assertRedirect(route('settings.users.index'));

        $kasir = Role::where('slug', 'kasir')->firstOrFail();
        $this->actingAs($admin)->post('/pengguna', [
            'name' => 'Kasir Wajib Sandi',
            'username' => 'kasirwajib',
            'email' => 'kasirwajib@koperasi.test',
            'roles' => [$kasir->id],
            'is_active' => '1',
            'password' => 'SandiAwal123!',
            'password_confirmation' => 'SandiAwal123!',
        ])->assertRedirect(route('users.index'));

        $user = User::where('username', 'kasirwajib')->firstOrFail();
        $this->assertTrue($user->must_change_password);

        auth()->logout();
        $this->post('/login', [
            'login' => 'kasirwajib',
            'password' => 'SandiAwal123!',
        ])->assertRedirect(route('password.edit'));

        $this->actingAs($user)->get('/dasbor')->assertRedirect(route('password.edit'));

        $this->actingAs($user)->put('/ganti-sandi', [
            'current_password' => 'SandiAwal123!',
            'password' => 'SandiGanti123!',
            'password_confirmation' => 'SandiGanti123!',
        ])->assertRedirect(route('password.edit'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get('/dasbor')->assertOk();

        // Sesi menganggur: bila aktivitas terakhir melewati batas menit, pengguna dikeluarkan.
        $this->actingAs($admin)->get('/dasbor')->assertOk();
        $this->withSession(['auth.terakhir_aktif' => time() - (31 * 60)]);
        $this->actingAs($admin)->get('/dasbor')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_peran_kustom_crud_salin_izin_dan_tidak_bisa_dihapus_saat_dipakai(): void
    {
        $admin = $this->pengguna('super_admin');
        $ketua = Role::where('slug', 'ketua')->firstOrFail();

        $this->actingAs($admin)->post('/peran', [
            'nama' => 'Auditor Internal',
            'slug' => 'auditor_internal',
            'keterangan' => 'Memeriksa laporan.',
            'salin_dari' => $ketua->id,
            'izin' => ['members.view', 'reports.view'],
        ])->assertRedirect(route('roles.index'))->assertSessionHas('status');

        $role = Role::where('slug', 'auditor_internal')->firstOrFail();
        $this->assertFalse($role->is_builtin);
        $this->assertTrue($role->permissions()->where('izin', 'members.view')->exists());
        $this->assertTrue($role->permissions()->where('izin', 'settings.manage')->exists(), 'Salin izin dari peran ketua.');
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_peran', 'subject_id' => $role->id]);

        $this->actingAs($admin)->put('/peran/'.$role->id, [
            'nama' => 'Auditor Internal Senior',
            'slug' => 'auditor_internal',
            'keterangan' => 'Diperbarui.',
            'izin' => ['reports.view'],
        ])->assertRedirect(route('roles.index'));

        $role->refresh();
        $this->assertSame('Auditor Internal Senior', $role->nama);
        $this->assertSame(['reports.view'], $role->izinList());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_peran', 'subject_id' => $role->id]);

        $user = $this->pengguna('kasir');
        $user->roles()->sync([$role->id]);

        $this->actingAs($admin)->delete('/peran/'.$role->id)->assertSessionHasErrors('umum');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);

        $user->roles()->detach();
        $this->actingAs($admin)->delete('/peran/'.$role->id)->assertRedirect(route('roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hapus_peran']);
    }

    public function test_peran_bawaan_tidak_bisa_dihapus_dan_super_admin_tidak_bisa_dicabut(): void
    {
        $admin = $this->pengguna('super_admin');
        $admin2 = $this->pengguna('super_admin');
        $ketuaRole = Role::where('slug', 'ketua')->firstOrFail();
        $superRole = Role::where('slug', 'super_admin')->firstOrFail();

        $this->actingAs($admin)->delete('/peran/'.$ketuaRole->id)->assertSessionHasErrors('umum');
        $this->actingAs($admin)->delete('/peran/'.$superRole->id)->assertSessionHasErrors('umum');
        $this->assertDatabaseHas('roles', ['id' => $ketuaRole->id]);

        // Super admin tidak bisa dicabut meskipun masih ada super admin aktif lain.
        $this->actingAs($admin)->from('/pengguna/'.$admin2->id.'/ubah')->put('/pengguna/'.$admin2->id, [
            'name' => $admin2->name,
            'username' => $admin2->username,
            'email' => $admin2->email,
            'roles' => [$ketuaRole->id],
            'is_active' => '1',
        ])->assertSessionHasErrors('role');
        $this->assertSame('super_admin', $admin2->fresh()->role);

        // Mengubah atau menyimpan matriks untuk super_admin tidak mencabut izinnya.
        $this->actingAs($admin)->put('/peran/'.$superRole->id, [
            'nama' => 'Super Admin',
            'izin' => [],
        ])->assertRedirect(route('roles.index'));
        $this->actingAs($admin)->put('/matriks-izin', [
            'izin' => [$superRole->id => []],
        ])->assertRedirect(route('roles.matrix'));
        $this->assertTrue($admin->fresh()->hasPermission('settings.manage'));
        $this->assertSame(['*'], $superRole->fresh()->izinList());

        // Semua peran bawaan ada di database.
        foreach (array_keys(config('akses.roles')) as $slug) {
            $this->assertDatabaseHas('roles', ['slug' => $slug, 'is_builtin' => true]);
        }
    }

    public function test_penggabungan_izin_multi_peran_dan_middleware_menolak_tanpa_izin(): void
    {
        $peranA = $this->peran('role_a', ['members.view']);
        $peranB = $this->peran('role_b', ['reports.view']);

        $user = $this->pengguna('pengawas');
        $user->roles()->sync([$peranA->id, $peranB->id]);
        $user->refresh();

        $this->assertTrue($user->hasPermission('members.view'));
        $this->assertTrue($user->hasPermission('reports.view'));
        $this->assertFalse($user->hasPermission('members.create'));

        $this->actingAs($user)->get('/anggota')->assertOk();
        $this->actingAs($user)->get('/laporan')->assertOk();
        $this->actingAs($user)->get('/pengguna')->assertForbidden();
        $this->actingAs($user)->get('/peran')->assertForbidden();
        $this->actingAs($user)->get('/pengaturan/pengguna')->assertForbidden();

        // Peran kustom dengan users.manage boleh mengelola pengguna dan peran.
        $pengelola = $this->peran('pengelola_pengguna', ['users.manage']);
        $operator = $this->pengguna('kasir');
        $operator->roles()->sync([$pengelola->id]);
        $operator->refresh();

        $this->assertTrue($operator->hasPermission('users.view'));
        $this->assertTrue($operator->hasPermission('roles.manage'));
        $this->actingAs($operator)->get('/pengguna')->assertOk();
        $this->actingAs($operator)->get('/peran')->assertOk();
        $this->actingAs($operator)->get('/matriks-izin')->assertOk();
        $this->actingAs($operator)->get('/pengaturan/pengguna')->assertOk();

        // Peran biasa tanpa izin ditolak.
        $kasir = $this->pengguna('kasir');
        $this->actingAs($kasir)->get('/pengguna')->assertForbidden();
        $this->actingAs($kasir)->get('/pengguna/tambah')->assertForbidden();
        $this->actingAs($kasir)->get('/peran')->assertForbidden();
        $this->actingAs($kasir)->get('/matriks-izin')->assertForbidden();
        $this->actingAs($kasir)->get('/pengaturan/pengguna')->assertForbidden();
    }

    public function test_matriks_izin_tersimpan_dan_izin_terlindungi_tidak_tercabut(): void
    {
        $admin = $this->pengguna('super_admin');
        $ketua = Role::where('slug', 'ketua')->firstOrFail();
        $bendahara = Role::where('slug', 'bendahara')->firstOrFail();

        $this->actingAs($admin)->put('/pengaturan/pengguna', [
            'users_password_min' => 8,
            'users_session_idle_minutes' => 30,
            'users_protected_permissions' => ['roles.manage'],
        ])->assertRedirect(route('settings.users.index'));

        $this->actingAs($admin)->get('/matriks-izin')
            ->assertOk()
            ->assertSee('Anggota')
            ->assertSee('Penggajian')
            ->assertSee('Pengguna');

        // Simpan matriks untuk ketua saja; bendahara tidak berubah.
        $this->actingAs($admin)->put('/matriks-izin', [
            'izin' => [
                $ketua->id => ['members.view', 'reports.view', 'roles.manage'],
            ],
        ])->assertRedirect(route('roles.matrix'))->assertSessionHas('status');

        $this->assertEqualsCanonicalizing(['members.view', 'reports.view', 'roles.manage'], $ketua->fresh()->izinList());
        $this->assertTrue($bendahara->fresh()->hasPermission('payroll.manage'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_matriks_izin']);

        // Izin yang dilindungi tidak boleh dicabut dari peran yang sudah memilikinya.
        $this->actingAs($admin)->put('/matriks-izin', [
            'izin' => [
                $ketua->id => ['members.view'],
            ],
        ])->assertRedirect(route('roles.matrix'));

        $this->assertEqualsCanonicalizing(['members.view', 'roles.manage'], $ketua->fresh()->izinList());
    }

    public function test_log_aktivitas_pengguna_filter_aksi_dan_hapus_hanya_super_admin(): void
    {
        $admin = $this->pengguna('super_admin');
        $kasir = $this->pengguna('kasir');

        // Gagal login tercatat.
        $this->post('/login', [
            'login' => $kasir->username,
            'password' => 'SandiSalah123!',
        ])->assertSessionHasErrors('login');
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'gagal_login', 'modul' => 'auth']);

        // Login dan logout tercatat.
        $this->post('/login', [
            'login' => $kasir->username,
            'password' => 'Koperasi123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'login', 'user_id' => $kasir->id]);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'logout', 'user_id' => $kasir->id]);

        $logLama = ActivityLogger::catat('login', 'Log lama untuk dibersihkan', null, $kasir->id);
        $logLama->forceFill(['created_at' => '2025-12-01 08:00:00', 'updated_at' => '2025-12-01 08:00:00'])->save();
        $logBaru = ActivityLogger::catat('ubah_pengguna', 'Log baru tetap disimpan', null, $admin->id);

        $this->actingAs($admin)->get('/log-aktivitas?aksi=login')
            ->assertOk()->assertSee('Log lama untuk dibersihkan');
        $this->actingAs($admin)->get('/log-aktivitas?aksi=ubah_pengguna')
            ->assertOk()->assertSee('Log baru tetap disimpan')
            ->assertDontSee('Log lama untuk dibersihkan');

        $this->actingAs($kasir)->delete('/log-aktivitas/bersihkan')->assertForbidden();

        $this->actingAs($admin)->delete('/log-aktivitas/bersihkan', ['sebelum' => '2026-01-01'])
            ->assertRedirect(route('logs.index'))->assertSessionHas('status');
        $this->assertDatabaseMissing('activity_logs', ['id' => $logLama->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $logBaru->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'bersihkan_log', 'modul' => 'log']);
    }

    public function test_ketua_tidak_melihat_menu_pengguna_dan_peran_tetapi_tetap_bisa_melihat_daftar_pengguna(): void
    {
        $ketua = $this->pengguna('ketua');
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)->get('/dasbor')->assertOk()->assertSee('/pengguna', false)->assertSee('/peran', false);
        $this->actingAs($ketua)->get('/dasbor')->assertOk()->assertDontSee('/pengguna', false)->assertDontSee('/peran', false);
        $this->actingAs($ketua)->get('/pengguna')->assertOk();
        $this->actingAs($ketua)->get('/pengguna/tambah')->assertForbidden();
        $this->actingAs($ketua)->get('/peran')->assertForbidden();
        $this->actingAs($ketua)->get('/pengaturan/pengguna')->assertForbidden();
    }
}
