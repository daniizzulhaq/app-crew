<?php

namespace Database\Seeders;

use App\Models\Fleet;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselPic;
use Illuminate\Database\Seeder;

class FleetSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('seeding.demo')) {
            return;
        }

        $manager = User::where('email', 'manager@crewing.test')->firstOrFail();
        $operator = User::where('email', 'operator@crewing.test')->firstOrFail();
        $vessel = Vessel::where('imo_number', '9612345')->first();
        if (! $vessel) {
            return;
        }

        $fleet = Fleet::firstOrCreate(['code' => 'FLT-01'], [
            'name' => 'Fleet Contoh', 'manager_id' => $manager->id, 'is_active' => true,
        ]);
        if (! $vessel->fleet_id) {
            $vessel->update(['fleet_id' => $fleet->id]);
        }
        VesselPic::firstOrCreate([
            'vessel_id' => $vessel->id, 'user_id' => $operator->id, 'role' => 'crew_operator',
        ], ['is_primary' => true, 'assigned_at' => today()]);
    }
}
