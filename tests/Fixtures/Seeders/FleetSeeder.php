<?php

namespace Tests\Fixtures\Seeders;

use App\Models\Fleet;
use App\Models\Role;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselPic;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Fleet Management (struktur ship management):
 *  - permission fleet.*, fleets.*, vessel-pics.* + role "Crew Operator"
 *  - data contoh: 2 fleet dengan Fleet Manager, Crew Operator & Superintendent per kapal
 * Aman dijalankan berulang: php artisan db:seed --class=FleetSeeder
 */
class FleetSeeder extends Seeder
{
    public function run(): void
    {
        $this->permissions();

        $this->demo();
    }

    protected function permissions(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        // Permission versi lama (1 manager per kapal) sudah tidak dipakai
        Permission::where('name', 'like', 'fleet-managers.%')->delete();

        $new = array_values(array_filter(PermissionRegistry::allPermissions(),
            fn ($p) => str_starts_with($p, 'fleet') || str_starts_with($p, 'vessel-pics')));
        foreach ($new as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (array_keys(config('crewing.roles')) as $roleName) {
            if ($roleName === Role::SUPER_ADMIN) {
                continue;
            }
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                // Role baru (mis. Crew Operator): beri permission default lengkap
                $role = Role::create(['name' => $roleName, 'guard_name' => 'web',
                    'description' => $roleName === 'Crew Operator' ? 'Staf crewing yang memegang kapal tertentu (hanya melihat kapal tanggung jawabnya)' : null]);
                foreach (PermissionRegistry::defaultsForRole($roleName) as $p) {
                    Permission::findOrCreate($p, 'web');
                }
                $role->syncPermissions(PermissionRegistry::defaultsForRole($roleName));

                continue;
            }
            // Role yang sudah ada: hanya tambahkan permission Fleet (tidak menimpa pengaturan lain)
            $grant = array_values(array_intersect($new, PermissionRegistry::defaultsForRole($roleName)));
            if ($grant) {
                $role->givePermissionTo($grant);
            }
        }
        $registrar->forgetCachedPermissions();
    }

    protected function demo(): void
    {
        $user = fn (string $email, string $name, string $position, string $role) => tap(
            User::updateOrCreate(['email' => $email], [
                'name' => $name, 'position' => $position, 'password' => 'password', 'is_active' => true, 'email_verified_at' => now(),
            ]),
            fn (User $u) => $u->roles->isEmpty() ? $u->syncRoles([$role]) : null
        );

        $fm1 = User::where('email', 'manager@crewing.test')->first();
        $fm2 = $user('manager2@crewing.test', 'Andi Manager', 'Fleet Manager', 'Manager');
        $op1 = $user('operator@crewing.test', 'Dewi Operator', 'Crew Operator', 'Crew Operator');
        $op2 = $user('operator2@crewing.test', 'Fajar Operator', 'Crew Operator', 'Crew Operator');
        $supt = $user('superintendent@crewing.test', 'Bayu Superintendent', 'Technical Superintendent', 'Manager');

        // Fleet: pakai fleet hasil migrasi (per manager) bila ada, rapikan namanya
        $fleet = function (string $code, string $name, ?User $manager) {
            $f = ($manager ? Fleet::where('manager_id', $manager->id)->first() : null) ?? Fleet::firstOrNew(['code' => $code]);
            if (! $f->exists || str_starts_with($f->name, 'Fleet '.$manager?->name)) {
                $f->fill(['code' => $code, 'name' => $name, 'manager_id' => $manager?->id, 'is_active' => true])->save();
            }

            return $f;
        };
        $dry = $fleet('FLT-01', 'Fleet Dry Cargo', $fm1);
        $wet = $fleet('FLT-02', 'Fleet Tanker & Offshore', $fm2);

        // Kapal tanpa fleet: tanker/offshore (MT, AHTS, TB) ke FLT-02, lainnya ke FLT-01
        foreach (Vessel::whereNull('fleet_id')->get() as $v) {
            $v->update(['fleet_id' => preg_match('/^(MT|AHTS|TB)\b/i', $v->name) ? $wet->id : $dry->id]);
        }

        if (VesselPic::exists()) {
            return;
        }

        $pic = fn (Vessel $v, ?User $u, string $role, bool $primary = true) => $u
            ? VesselPic::firstOrCreate(['vessel_id' => $v->id, 'user_id' => $u->id, 'role' => $role],
                ['is_primary' => $primary, 'assigned_at' => today()])
            : null;

        foreach (Vessel::orderBy('name')->get() as $i => $v) {
            // Crew Operator utama bergantian, + cadangan (backup) dari operator lain
            $main = $i % 2 === 0 ? $op1 : $op2;
            $pic($v, $main, 'crew_operator');
            if ($i < 2) {
                $pic($v, $main->is($op1) ? $op2 : $op1, 'crew_operator', false);
            }
            if ($v->fleet_id === $wet->id) {
                $pic($v, $supt, 'technical_superintendent');
            }
        }
    }
}
