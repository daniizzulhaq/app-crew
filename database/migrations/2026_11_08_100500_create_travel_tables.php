<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAHAP 8 - TRAVEL TICKETING
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 30)->unique();
            $table->foreignId('crew_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('purpose', ['join', 'sign_off', 'training', 'medical', 'other']);
            $table->string('origin', 150);
            $table->string('destination', 150);
            $table->date('travel_date');
            $table->enum('status', ['submitted', 'booked', 'completed', 'cancelled'])->default('submitted')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('travel_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('travel_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();     // travel agent
            $table->enum('transport_type', ['flight', 'ship', 'train', 'bus', 'other'])->default('flight');
            $table->string('carrier', 100);
            $table->string('flight_number', 30)->nullable();
            $table->string('booking_code', 30)->nullable();
            $table->string('departure_place', 150);
            $table->string('arrival_place', 150);
            $table->dateTime('departure_at');
            $table->dateTime('arrival_at')->nullable();
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->decimal('price', 14, 2)->default(0);
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('travel_hotels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('travel_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('hotel_name', 150);
            $table->date('check_in');
            $table->date('check_out');
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->decimal('cost', 14, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('travel_visas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('travel_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crew_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->restrictOnDelete();
            $table->string('visa_type', 50)->nullable();
            $table->string('visa_number', 50);
            $table->date('issue_date')->nullable();
            $table->date('expiry_date');
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->decimal('cost', 14, 2)->default(0);
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_visas');
        Schema::dropIfExists('travel_hotels');
        Schema::dropIfExists('travel_tickets');
        Schema::dropIfExists('travel_requests');
    }
};
