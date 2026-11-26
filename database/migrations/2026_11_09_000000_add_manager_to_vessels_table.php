<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FLEET MANAGEMENT - setiap kapal dikelola oleh satu manager (user).
 * Satu manager bisa mengelola banyak kapal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vessels', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('principal_id')->constrained('users')->nullOnDelete();
            $table->timestamp('manager_assigned_at')->nullable()->after('manager_id');
        });
    }

    public function down(): void
    {
        Schema::table('vessels', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropColumn('manager_assigned_at');
        });
    }
};
