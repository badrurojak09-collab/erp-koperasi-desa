<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::pastikanBawaan();

        $custom = Role::query()->firstOrCreate(
            ['slug' => 'petugas_unit_usaha'],
            [
                'nama' => 'Petugas Unit Usaha',
                'keterangan' => 'Contoh peran kustom untuk petugas yang mengelola unit usaha dan UMKM.',
                'is_builtin' => false,
            ],
        );

        if ($custom->wasRecentlyCreated) {
            $custom->sinkronIzin([
                'dashboard.view',
                'members.view',
                'business.view', 'business.manage',
                'umkm.view', 'umkm.manage', 'umkm.receipt',
                'assets.trips.view', 'assets.trips.manage',
                'reports.view',
            ]);
        }
    }
}
