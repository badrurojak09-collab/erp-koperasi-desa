<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun demo untuk setiap peran. Semua memakai kata sandi: Koperasi123!
     */
    public function run(): void
    {
        $akun = [
            ['name' => 'Administrator Sistem', 'username' => 'admin', 'email' => 'superadmin@koperasi.test', 'role' => 'super_admin'],
            ['name' => 'H. Slamet Riyadi', 'username' => 'ketua', 'email' => 'ketua@koperasi.test', 'role' => 'ketua'],
            ['name' => 'Siti Aminah', 'username' => 'bendahara', 'email' => 'bendahara@koperasi.test', 'role' => 'bendahara'],
            ['name' => 'Dewi Lestari', 'username' => 'kasir', 'email' => 'kasir@koperasi.test', 'role' => 'kasir'],
            ['name' => 'Budi Santoso', 'username' => 'pengurus', 'email' => 'pengurus@koperasi.test', 'role' => 'pengurus'],
            ['name' => 'Hj. Endang Wahyuni', 'username' => 'pengawas', 'email' => 'pengawas@koperasi.test', 'role' => 'pengawas'],
        ];

        foreach ($akun as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'role' => $data['role'],
                    'password' => 'Koperasi123!',
                    'is_active' => true,
                ],
            );
        }
    }
}
