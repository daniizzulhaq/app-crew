<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Status kapal "inactive": HPO sudah tidak mengelola/memasok kru ke kapal tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE vessels MODIFY status ENUM('active', 'docking', 'laid_up', 'sold', 'inactive') NOT NULL DEFAULT 'active'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            // Kapal inactive dikembalikan ke laid_up karena status itu tidak ada sebelum migration ini
            DB::table('vessels')->where('status', 'inactive')->update(['status' => 'laid_up']);
            DB::statement("ALTER TABLE vessels MODIFY status ENUM('active', 'docking', 'laid_up', 'sold') NOT NULL DEFAULT 'active'");
        }
    }
};
