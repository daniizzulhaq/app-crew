<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('short_name', 50)->nullable();
            $table->string('logo')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('npwp', 50)->nullable();
            $table->string('siuppak_number', 100)->nullable(); // izin usaha keagenan awak kapal
            $table->text('notification_emails')->nullable();   // dipisah koma
            $table->unsignedSmallInteger('reminder_days_critical')->default(30);
            $table->unsignedSmallInteger('reminder_days_warning')->default(90);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
