<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Member;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_demo_berjalan_lengkap_tanpa_faker(): void
    {
        $this->seed();

        // Pengguna untuk setiap peran
        $this->assertSame(6, User::count());
        foreach (array_keys(config('akses.roles')) as $role) {
            $this->assertDatabaseHas('users', ['role' => $role, 'is_active' => true]);
        }

        // Akun demo superadmin
        $admin = User::where('email', 'superadmin@koperasi.test')->firstOrFail();
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue(Hash::check('Koperasi123!', $admin->password));
        $this->assertDatabaseHas('users', ['email' => 'pengawas@koperasi.test', 'role' => 'pengawas']);

        // Anggota puluhan dengan nomor sesuai format
        $this->assertSame(48, Member::count());
        $this->assertSame(0, Member::where('status', 'aktif')->count() === 0 ? 1 : 0);
        $this->assertGreaterThan(30, Member::where('status', 'aktif')->count());

        foreach (Member::pluck('nomor_anggota') as $nomor) {
            $this->assertMatchesRegularExpression('/^ANG-\d{4}-\d{4}$/', $nomor);
        }
        $this->assertSame(48, Member::distinct()->count('nik'));
        $this->assertSame(1, Member::where('nomor_anggota', 'ANG-2022-0001')->count());
        $this->assertSame(1, Member::where('nomor_anggota', 'ANG-2022-0014')->count());

        // Pengaturan koperasi
        $this->assertSame('Koperasi Desa Sukamaju Sejahtera', Pengaturan::get('nama_koperasi'));
        $this->assertSame('Sukamaju', Pengaturan::get('desa'));
        $this->assertNotEmpty(Pengaturan::get('badan_hukum_nomor'));
        $this->assertSame('krem', Pengaturan::get('tema'));
        $this->assertSame('hutan', Pengaturan::get('warna_aksen'));
        $this->assertDatabaseHas('settings', ['key' => 'ketua_nama']);
        $this->assertDatabaseHas('settings', ['key' => 'qris_path']);

        // Data dasar simpanan, pinjaman, dan aktivitas
        $this->assertGreaterThan(400, SavingsTransaction::count());
        $this->assertGreaterThan(0, SavingsTransaction::where('jenis', 'pokok')->count());
        $this->assertGreaterThan(0, SavingsTransaction::where('jenis', 'wajib')->count());
        $this->assertGreaterThan(5, Loan::count());
        $this->assertGreaterThan(0, Loan::where('status', 'berjalan')->count());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_pengaturan']);
    }
}
