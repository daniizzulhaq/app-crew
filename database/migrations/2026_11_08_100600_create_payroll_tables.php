<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAHAP 9 - PAYROLL
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wage_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rank_id')->constrained()->restrictOnDelete();
            $table->foreignId('principal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vessel_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->decimal('basic_wage', 14, 2);
            $table->decimal('fixed_overtime', 14, 2)->default(0);
            $table->decimal('leave_pay', 14, 2)->default(0);
            $table->decimal('other_allowance', 14, 2)->default(0);
            $table->date('effective_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('allotments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_name', 150);
            $table->string('relationship', 50)->nullable();
            $table->foreignId('bank_id')->constrained()->restrictOnDelete();
            $table->string('account_number', 50);
            $table->string('account_name', 150);
            $table->enum('type', ['fixed', 'percentage']);
            $table->decimal('value', 14, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();
            $table->string('advance_no', 30)->unique();
            $table->foreignId('crew_id')->constrained()->restrictOnDelete();
            $table->date('advance_date');
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('reason');
            $table->enum('status', ['unpaid', 'partial', 'settled'])->default('unpaid')->index();
            $table->timestamps();
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->enum('status', ['draft', 'approved', 'paid'])->default('draft');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['year', 'month']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crew_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('vessel_id')->constrained()->restrictOnDelete();
            $table->foreignId('rank_id')->constrained()->restrictOnDelete();
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedTinyInteger('days_onboard');
            $table->unsignedTinyInteger('days_in_month');
            $table->decimal('basic_wage', 14, 2)->default(0);
            $table->decimal('fixed_overtime', 14, 2)->default(0);
            $table->decimal('leave_pay', 14, 2)->default(0);
            $table->decimal('other_allowance', 14, 2)->default(0);
            $table->decimal('gross_pay', 14, 2)->default(0);
            $table->decimal('total_additions', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('net_pay', 14, 2)->default(0);
            $table->decimal('allotment_amount', 14, 2)->default(0);
            $table->decimal('cash_to_crew', 14, 2)->default(0);
            $table->timestamps();
            $table->unique(['payroll_period_id', 'assignment_id']);
        });

        Schema::create('payroll_item_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['addition', 'deduction']);
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->foreignId('cash_advance_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['payroll_item_lines', 'payroll_items', 'payroll_periods', 'cash_advances', 'allotments', 'wage_scales'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
