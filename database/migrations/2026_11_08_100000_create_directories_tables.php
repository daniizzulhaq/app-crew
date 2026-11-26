<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAHAP 2 - DIRECTORIES (master data)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique();          // ISO 3166 alpha-2
            $table->string('name', 100);
            $table->string('nationality', 100)->nullable();
            $table->string('phone_code', 10)->nullable();
            $table->timestamps();
        });

        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique();          // ISO 4217
            $table->string('name', 100);
            $table->string('symbol', 10)->nullable();
            $table->decimal('rate_to_idr', 15, 4)->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable();
            $table->string('name', 150);
            $table->string('swift_code', 20)->nullable();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ranks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->enum('department', ['deck', 'engine', 'catering']);
            $table->boolean('is_officer')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vessel_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('certificate_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->enum('category', ['coc', 'cop', 'endorsement', 'other'])->default('cop');
            $table->boolean('has_expiry')->default(true);
            $table->unsignedSmallInteger('validity_months')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->boolean('has_expiry')->default(true);
            $table->boolean('is_mandatory')->default(false);   // wajib dimiliki semua crew untuk penempatan
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('certificate_matrix', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rank_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vessel_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certificate_type_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['rank_id', 'vessel_type_id', 'certificate_type_id'], 'cert_matrix_unique');
        });

        Schema::create('principals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->text('address')->nullable();
            $table->string('contact_person', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ports', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();         // UN/LOCODE, mis. IDTPP
            $table->string('name', 100);
            $table->foreignId('country_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->enum('type', ['medical_clinic', 'travel_agent', 'hotel', 'training_center', 'other']);
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['vendors', 'ports', 'principals', 'certificate_matrix', 'document_types', 'certificate_types',
                     'vessel_types', 'ranks', 'banks', 'currencies', 'countries'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
