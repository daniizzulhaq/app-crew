<?php

namespace Tests\Fixtures\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Super Admin',     'email' => 'admin@crewing.test',   'position' => 'IT Administrator',  'role' => 'Super Admin'],
            ['name' => 'Rina Crewing',    'email' => 'crewing@crewing.test', 'position' => 'Crewing Officer',   'role' => 'Staff Crewing'],
            ['name' => 'Budi Payroll',    'email' => 'payroll@crewing.test', 'position' => 'Payroll Officer',   'role' => 'Staff Payroll'],
            ['name' => 'Sari Travel',     'email' => 'travel@crewing.test',  'position' => 'Travel Officer',    'role' => 'Staff Travel'],
            ['name' => 'Hendra Manager',  'email' => 'manager@crewing.test', 'position' => 'Crewing Manager',   'role' => 'Manager'],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'position' => $data['position'],
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles([$data['role']]);
        }
    }
}
