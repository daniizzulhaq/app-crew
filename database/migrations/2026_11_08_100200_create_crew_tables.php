<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAHAP 4 - CREW
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crews', function (Blueprint $table) {
            $table->id();
            $table->string('crew_no', 20)->unique();
            $table->string('full_name', 150);
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->foreignId('nationality_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('religion', 30)->nullable();
            $table->enum('marital_status', ['single', 'married', 'divorced', 'widowed'])->nullable();
            $table->string('id_card_number', 30)->nullable();   // NIK
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('rank_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['standby', 'onboard', 'leave', 'inactive', 'blacklisted'])->default('standby')->index();
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->unsignedSmallInteger('weight_kg')->nullable();
            $table->string('boiler_suit_size', 10)->nullable();
            $table->string('shoe_size', 10)->nullable();
            $table->string('photo')->nullable();
            $table->date('joined_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->foreignId('applied_rank_id')->nullable()->constrained('ranks')->nullOnDelete();
            $table->foreignId('nationality_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->text('address')->nullable();
            $table->text('experience_summary')->nullable();
            $table->string('cv_path')->nullable();
            $table->date('applied_at');
            $table->enum('status', ['new', 'selection', 'interview', 'accepted', 'rejected'])->default('new')->index();
            $table->dateTime('interview_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('crew_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('crew_families', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->enum('relationship', ['spouse', 'father', 'mother', 'child', 'sibling', 'other']);
            $table->date('birth_date')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_next_of_kin')->default(false);
            $table->timestamps();
        });

        Schema::create('crew_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_id')->constrained()->restrictOnDelete();
            $table->foreignId('currency_id')->nullable()->constrained()->nullOnDelete();
            $table->string('account_number', 50);
            $table->string('account_name', 150);
            $table->string('branch', 100)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('crew_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();
            $table->string('number', 100);
            $table->string('issue_place', 100)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('crew_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certificate_type_id')->constrained()->restrictOnDelete();
            $table->string('number', 100);
            $table->string('issuer', 150)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('crew_medicals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();  // klinik
            $table->string('certificate_number', 100)->nullable();
            $table->date('exam_date');
            $table->date('expiry_date')->index();
            $table->enum('result', ['fit', 'fit_with_restriction', 'unfit'])->default('fit');
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('blacklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->date('blacklisted_at');
            $table->foreignId('blacklisted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 20)->nullable();
            $table->date('lifted_at')->nullable();
            $table->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('lift_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['blacklists', 'crew_medicals', 'crew_certificates', 'crew_documents', 'crew_bank_accounts',
                     'crew_families', 'applicants', 'crews'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
