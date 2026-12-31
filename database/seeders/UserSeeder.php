<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun demo untuk setiap peran bawaan, satu akun dengan peran kustom, dan beberapa log aktivitas.
     * Semua memakai kata sandi: Koperasi123!
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $akun = [
            ['name' => 'Administrator Sistem', 'username' => 'admin', 'email' => 'superadmin@koperasi.test', 'no_hp' => '081200000001', 'role' => 'super_admin'],
            ['name' => 'H. Slamet Riyadi', 'username' => 'ketua', 'email' => 'ketua@koperasi.test', 'no_hp' => '081200000002', 'role' => 'ketua'],
            ['name' => 'Rudi Hartono', 'username' => 'sekretaris', 'email' => 'sekretaris@koperasi.test', 'no_hp' => '081200000003', 'role' => 'sekretaris'],
            ['name' => 'Siti Aminah', 'username' => 'bendahara', 'email' => 'bendahara@koperasi.test', 'no_hp' => '081200000004', 'role' => 'bendahara'],
            ['name' => 'Dewi Lestari', 'username' => 'kasir', 'email' => 'kasir@koperasi.test', 'no_hp' => '081200000005', 'role' => 'kasir'],
            ['name' => 'Budi Santoso', 'username' => 'pengurus', 'email' => 'pengurus@koperasi.test', 'no_hp' => '081200000006', 'role' => 'pengurus'],
            ['name' => 'Hj. Endang Wahyuni', 'username' => 'pengawas', 'email' => 'pengawas@koperasi.test', 'no_hp' => '081200000007', 'role' => 'pengawas'],
            ['name' => 'Ahmad Fauzi', 'username' => 'anggota', 'email' => 'anggota@koperasi.test', 'no_hp' => '081200000008', 'role' => 'anggota'],
            ['name' => 'Andi Firmansyah', 'username' => 'petugas', 'email' => 'petugas@koperasi.test', 'no_hp' => '081200000009', 'role' => 'pengurus', 'tambahan' => ['petugas_unit_usaha']],
        ];

        $peran = Role::query()->pluck('id', 'slug');
        $users = [];

        foreach ($akun as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'no_hp' => $data['no_hp'],
                    'role' => $data['role'],
                    'password' => 'Koperasi123!',
                    'is_active' => true,
                    'must_change_password' => false,
                ],
            );

            $slugPeran = array_merge([$data['role']], $data['tambahan'] ?? []);
            $idPeran = [];
            foreach ($slugPeran as $slug) {
                if (isset($peran[$slug])) {
                    $idPeran[] = $peran[$slug];
                }
            }
            $user->roles()->sync(array_values(array_unique($idPeran)));
            $users[$data['username']] = $user;
        }

        $logDemo = [
            ['user_id' => $users['admin']->id, 'aksi' => 'login', 'modul' => 'auth', 'deskripsi' => 'Masuk ke aplikasi (data demo)'],
            ['user_id' => $users['admin']->id, 'aksi' => 'tambah_pengguna', 'modul' => 'pengguna', 'deskripsi' => 'Menambah pengguna demo petugas unit usaha'],
            ['user_id' => $users['admin']->id, 'aksi' => 'ubah_peran_pengguna', 'modul' => 'pengguna', 'deskripsi' => 'Mengubah peran pengguna demo menjadi Petugas Unit Usaha'],
            ['user_id' => $users['pengurus']->id, 'aksi' => 'login', 'modul' => 'auth', 'deskripsi' => 'Masuk ke aplikasi untuk pendataan anggota (data demo)'],
            ['user_id' => $users['petugas']->id, 'aksi' => 'gagal_login', 'modul' => 'auth', 'deskripsi' => 'Gagal masuk karena kata sandi salah (data demo)'],
        ];

        foreach ($logDemo as $row) {
            ActivityLog::query()->firstOrCreate(
                [
                    'user_id' => $row['user_id'],
                    'aksi' => $row['aksi'],
                    'deskripsi' => $row['deskripsi'],
                ],
                ['modul' => $row['modul']],
            );
        }
    }
}
