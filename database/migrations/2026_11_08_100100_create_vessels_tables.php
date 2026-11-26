<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAHAP 3 - VESSELS
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('imo_number', 10)->unique();
            $table->string('call_sign', 20)->nullable();
            $table->foreignId('vessel_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('principal_id')->constrained()->restrictOnDelete();
            $table->foreignId('flag_country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->unsignedInteger('gt')->nullable();
            $table->unsignedInteger('dwt')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->enum('status', ['active', 'docking', 'laid_up', 'sold'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('manning_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rank_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('required_count')->default(1);
            $table->timestamps();
            $table->unique(['vessel_id', 'rank_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manning_scales');
        Schema::dropIfExists('vessels');
    }
};
