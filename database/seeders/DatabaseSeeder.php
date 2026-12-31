<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            UserSeeder::class,
            AccountingSeeder::class,
            MemberSeeder::class,
            AccountingClosingSeeder::class,
            BusinessUnitSeeder::class,
            AssetSeeder::class,
            AssetTripSeeder::class,
            UmkmSeeder::class,
            UmkmUnitUsahaSeeder::class,
            PersuratanSeeder::class,
            PayrollSeeder::class,
            CashBankSeeder::class,
            OfficeInventorySeeder::class,
        ]);
    }
}
