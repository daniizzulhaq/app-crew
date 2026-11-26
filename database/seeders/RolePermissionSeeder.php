<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    protected array $descriptions = [
        'Super Admin' => 'Akses penuh ke seluruh sistem',
        'Staff Crewing' => 'Mengelola crew, penempatan, kapal, training dan master data',
        'Staff Payroll' => 'Mengelola payroll, allotment, kasbon dan slip gaji',
        'Staff Travel' => 'Mengelola tiket, hotel dan visa perjalanan crew',
        'Manager' => 'Melihat semua data, approve penempatan dan payroll',
        'Crew Operator' => 'Staf crewing yang memegang kapal tertentu (hanya melihat kapal tanggung jawabnya)',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionRegistry::allPermissions() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (array_keys(config('crewing.roles')) as $roleName) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->update(['description' => $this->descriptions[$roleName] ?? null]);

            if ($roleName !== Role::SUPER_ADMIN) {
                $role->syncPermissions(PermissionRegistry::defaultsForRole($roleName));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
