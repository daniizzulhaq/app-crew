<?php

namespace Tests\Fixtures\Seeders;

use Database\Seeders\CompanySettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder dijalankan tanpa mencatat activity log
        activity()->withoutLogging(function () {
            $this->call([
                RolePermissionSeeder::class,
                UserSeeder::class,
                CompanySettingSeeder::class,
                MasterDataSeeder::class,
            ]);

            // Skenario lengkap khusus pengujian, terpisah dari opsi hosting.
            $this->call(DemoDataSeeder::class);
            $this->call(FleetSeeder::class);
        });
    }
}
