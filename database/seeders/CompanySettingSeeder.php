<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;

class CompanySettingSeeder extends Seeder
{
    public function run(): void
    {
        CompanySetting::query()->firstOrCreate([], [
            'company_name' => 'PT. Henota Prime Ocean',
            'short_name' => 'HPO',
            'address' => "Jl. Yos Sudarso No. 88\nTanjung Priok, Jakarta Utara 14310",
            'phone' => '+62 21 4300 1234',
            'email' => 'info@samudracrew.co.id',
            'website' => 'https://samudracrew.co.id',
            'notification_emails' => 'crewing@samudracrew.co.id, manager@samudracrew.co.id',
            'reminder_days_critical' => 30,
            'reminder_days_warning' => 90,
        ]);
    }
}
