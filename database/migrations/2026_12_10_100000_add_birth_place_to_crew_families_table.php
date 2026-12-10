<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crew_families', function (Blueprint $table) {
            $table->string('birth_place', 100)->nullable()->after('relationship');
        });
    }

    public function down(): void
    {
        Schema::table('crew_families', function (Blueprint $table) {
            $table->dropColumn('birth_place');
        });
    }
};
