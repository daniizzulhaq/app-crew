<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['crew_documents', 'crew_certificates', 'crew_medicals'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('verification_status', 20)->default('pending')->index();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->text('verification_notes')->nullable();
            });
        }
        Schema::create('crew_record_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('record_type', 20);
            $table->unsignedBigInteger('record_id');
            $table->string('status', 20);
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->json('snapshot');
            $table->timestamps();
            $table->index(['record_type', 'record_id']);
        });
        Schema::create('operation_runs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index();
            $table->string('status', 20);
            $table->string('message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
        $permission = Permission::findOrCreate('crews.verify', 'web');
        Role::where('name', 'Manager')->where('guard_name', 'web')->first()?->givePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_record_reviews');
        Schema::dropIfExists('operation_runs');
        foreach (['crew_documents', 'crew_certificates', 'crew_medicals'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('verified_by');
                $table->dropColumn(['verification_status', 'verified_at', 'verification_notes']);
            });
        }
        Permission::where('name', 'crews.verify')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
