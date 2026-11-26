<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Super Admin', 'email' => config('seeding.admin_email'), 'position' => 'IT Administrator', 'role' => Role::SUPER_ADMIN],
            ['name' => 'Rina Crewing', 'email' => 'crewing@crewing.test', 'position' => 'Crewing Officer', 'role' => 'Staff Crewing'],
            ['name' => 'Budi Payroll', 'email' => 'payroll@crewing.test', 'position' => 'Payroll Officer', 'role' => 'Staff Payroll'],
            ['name' => 'Sari Travel', 'email' => 'travel@crewing.test', 'position' => 'Travel Officer', 'role' => 'Staff Travel'],
            ['name' => 'Hendra Manager', 'email' => 'manager@crewing.test', 'position' => 'Fleet Manager', 'role' => 'Manager'],
            ['name' => 'Dewi Operator', 'email' => 'operator@crewing.test', 'position' => 'Crew Operator', 'role' => 'Crew Operator'],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(['email' => $data['email']], [
                'name' => $data['name'],
                'position' => $data['position'],
                'password' => config($data['role'] === Role::SUPER_ADMIN ? 'seeding.admin_password' : 'seeding.user_password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            if ($user->wasRecentlyCreated) {
                $user->syncRoles([$data['role']]);
            }
        }
    }
}
