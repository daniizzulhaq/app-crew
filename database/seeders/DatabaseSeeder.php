<?php

namespace Database\Seeders;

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

            // Data contoh (bisa dimatikan dengan SEED_DEMO=false di .env)
            if (config('seeding.demo')) {
                $this->call(DemoDataSeeder::class);
            }

            $this->call(FleetSeeder::class);
        });
    }
}
