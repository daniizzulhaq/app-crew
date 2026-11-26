<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAHAP 5 - SERVICES (penempatan, kontrak, sea service)  +  TAHAP 6 - APPRAISAL
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->string('assignment_no', 30)->unique();
            $table->foreignId('crew_id')->constrained()->restrictOnDelete();
            $table->foreignId('vessel_id')->constrained()->restrictOnDelete();
            $table->foreignId('rank_id')->constrained()->restrictOnDelete();
            $table->date('planned_sign_on');
            $table->date('planned_sign_off');
            $table->foreignId('relief_for_id')->nullable()->constrained('assignments')->nullOnDelete();
            $table->enum('status', ['proposed', 'approved', 'onboard', 'completed', 'cancelled'])->default('proposed')->index();
            $table->date('sign_on_date')->nullable();
            $table->foreignId('sign_on_port_id')->nullable()->constrained('ports')->nullOnDelete();
            $table->date('sign_off_date')->nullable();
            $table->foreignId('sign_off_port_id')->nullable()->constrained('ports')->nullOnDelete();
            $table->enum('sign_off_reason', ['contract_end', 'medical', 'family', 'dismissal', 'transfer', 'other'])->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->json('eligibility_snapshot')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('crew_id')->constrained()->restrictOnDelete();
            $table->string('contract_no', 40)->unique();
            $table->unsignedTinyInteger('duration_months');
            $table->date('start_date');
            $table->date('end_date')->index();
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->decimal('basic_wage', 14, 2)->default(0);
            $table->decimal('fixed_overtime', 14, 2)->default(0);
            $table->decimal('leave_pay', 14, 2)->default(0);
            $table->decimal('other_allowance', 14, 2)->default(0);
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sea_service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->enum('source', ['internal', 'external']);
            $table->string('vessel_name', 150);
            $table->foreignId('vessel_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('company_name', 150)->nullable();
            $table->string('flag', 100)->nullable();
            $table->unsignedInteger('gt')->nullable();
            $table->string('engine_type', 100)->nullable();
            $table->foreignId('rank_id')->nullable()->constrained()->nullOnDelete();
            $table->date('sign_on_date');
            $table->date('sign_off_date')->nullable();
            $table->string('sign_off_reason', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('appraisals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('appraiser_name', 150);
            $table->enum('appraiser_rank', ['master', 'chief_officer', 'chief_engineer', 'second_engineer', 'other']);
            $table->date('appraisal_date');
            $table->json('scores');
            $table->decimal('average_score', 3, 2);
            $table->boolean('rehire_recommended');
            $table->text('strengths')->nullable();
            $table->text('improvements')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appraisals');
        Schema::dropIfExists('sea_service_records');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('assignments');
    }
};
