<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * STRUKTUR SHIP MANAGEMENT
 *  - fleets      : kelompok kapal (Fleet / Vessel Group), dipimpin seorang Fleet Manager
 *  - vessel_pics : penanggung jawab per kapal (Crew Operator, Superintendent, dst), bisa lebih dari satu
 *  - vessels.manager_id (versi sebelumnya) dimigrasikan menjadi fleet per manager.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();   // Fleet Manager
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('vessels', function (Blueprint $table) {
            $table->foreignId('fleet_id')->nullable()->after('principal_id')->constrained()->nullOnDelete();
        });

        Schema::create('vessel_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['crew_operator', 'crewing_manager', 'technical_superintendent', 'marine_superintendent', 'other']);
            $table->boolean('is_primary')->default(false);   // PIC utama untuk peran tsb di kapal ini
            $table->date('assigned_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['vessel_id', 'user_id', 'role']);
        });

        // Migrasi data lama: satu fleet per manager
        if (Schema::hasColumn('vessels', 'manager_id')) {
            $managers = DB::table('vessels')->whereNotNull('manager_id')->distinct()->pluck('manager_id');
            foreach ($managers as $i => $managerId) {
                $name = DB::table('users')->where('id', $managerId)->value('name') ?? 'Manager';
                $fleetId = DB::table('fleets')->insertGetId([
                    'code' => 'FLT-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                    'name' => 'Fleet '.$name,
                    'manager_id' => $managerId,
                    'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('vessels')->where('manager_id', $managerId)->update(['fleet_id' => $fleetId]);
            }

            Schema::table('vessels', function (Blueprint $table) {
                $table->dropConstrainedForeignId('manager_id');
                $table->dropColumn('manager_assigned_at');
            });
        }
    }

    public function down(): void
    {
        Schema::table('vessels', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('principal_id')->constrained('users')->nullOnDelete();
            $table->timestamp('manager_assigned_at')->nullable()->after('manager_id');
        });
        foreach (DB::table('fleets')->whereNotNull('manager_id')->get() as $f) {
            DB::table('vessels')->where('fleet_id', $f->id)->update(['manager_id' => $f->manager_id]);
        }
        Schema::dropIfExists('vessel_pics');
        Schema::table('vessels', fn (Blueprint $table) => $table->dropConstrainedForeignId('fleet_id'));
        Schema::dropIfExists('fleets');
    }
};
