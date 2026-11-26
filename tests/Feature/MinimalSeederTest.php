<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Crew;
use App\Models\PayrollItem;
use App\Models\TrainingSchedule;
use App\Models\TravelRequest;
use App\Models\User;
use App\Models\Vessel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MinimalSeederTest extends TestCase
{
    use RefreshDatabase;

    private const EXAMPLE_TABLES = [
        'company_settings', 'countries', 'currencies', 'banks', 'ranks',
        'vessel_types', 'certificate_types', 'document_types', 'certificate_matrix',
        'principals', 'ports', 'vendors', 'vessels', 'manning_scales', 'wage_scales',
        'crews', 'crew_families', 'crew_bank_accounts', 'crew_documents', 'crew_certificates',
        'crew_medicals', 'applicants', 'assignments', 'contracts', 'sea_service_records',
        'appraisals', 'blacklists', 'training_courses', 'training_schedules', 'training_participants',
        'travel_requests', 'travel_tickets', 'travel_hotels', 'travel_visas', 'allotments',
        'cash_advances', 'payroll_periods', 'payroll_items', 'payroll_item_lines', 'fleets', 'vessel_pics',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['seeding.demo' => true, 'seeding.admin_email' => 'admin@crewing.test',
            'seeding.admin_password' => 'initial-example-secret', 'seeding.user_password' => 'initial-staff-secret']);
    }

    public function test_satu_contoh_setiap_jenis_data_dengan_relasi_dan_payroll_yang_sesuai(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (self::EXAMPLE_TABLES as $table) {
            $this->assertDatabaseCount($table, 1);
        }
        $this->assertDatabaseCount('roles', count(config('crewing.roles')));
        $this->assertOneUserPerRole();
        $this->assertDatabaseCount('activity_log', 0);
        $this->assertTrue(User::first()->isSuperAdmin());
        $this->assertTrue(Hash::check('initial-example-secret', User::first()->password));
        foreach (User::where('email', '!=', config('seeding.admin_email'))->get() as $staff) {
            $this->assertTrue(Hash::check('initial-staff-secret', $staff->password));
            $this->actingAs($staff)->get('/dashboard')->assertOk();
        }
        $this->assertSame('manager@crewing.test', Vessel::first()->fleet->manager->email);
        $operator = User::where('email', 'operator@crewing.test')->firstOrFail();
        $this->assertTrue(Vessel::first()->isVisibleTo($operator));
        $this->actingAs($operator)->get(route('fleet.vessel', Vessel::first()))->assertOk();
        $this->actingAs(User::where('email', 'payroll@crewing.test')->firstOrFail())
            ->get(route('payroll.payrolls.index'))->assertOk();
        $this->actingAs(User::where('email', 'travel@crewing.test')->firstOrFail())
            ->get(route('payroll.payrolls.index'))->assertForbidden();
        $this->assertSame(Crew::first()->id, Vessel::first()->assignments()->first()->crew_id);
        $this->assertFalse(Blacklist::first()->isActive());
        $this->assertSame('onboard', Crew::first()->status);
        $item = PayrollItem::first();
        $this->assertSame(14500000.0, (float) $item->net_pay);
        $this->assertSame(11500000.0, (float) $item->cash_to_crew);
        $this->actingAs(User::first());
        foreach (['dashboard', 'crew.crews.index', 'crew.applicants.index', 'crew.eligible.index',
            'crew.expiry.index', 'crew.appraisals.index', 'crew.blacklist.index',
            'vessels.vessels.index', 'vessels.manning-scales.index', 'vessels.crew.index',
            'services.assignments.index', 'services.contracts.index', 'services.sea-services.index',
            'services.crew-change.index', 'training.courses.index', 'training.schedules.index',
            'training.participants.index', 'travel.requests.index', 'travel.tickets.index',
            'travel.hotels.index', 'travel.visas.index', 'travel.reports.index',
            'payroll.wage-scales.index', 'payroll.payrolls.index', 'payroll.allotments.index',
            'payroll.cash-advances.index', 'payroll.payslips.index', 'payroll.reports.index',
            'directories.certificate-matrix.index', 'fleet.index', 'fleet.groups.index',
            'fleet.pics.index', 'crew.verification.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        foreach ([route('crew.crews.show', Crew::first()),
            route('vessels.vessels.show', Vessel::first()),
            route('services.assignments.show', $item->assignment_id),
            route('payroll.payrolls.show', $item->payroll_period_id),
            route('payroll.payrolls.item', $item),
            route('travel.requests.show', TravelRequest::first()),
            route('training.schedules.show', TrainingSchedule::first())] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_seeder_ulang_tidak_menggandakan_data_atau_menimpa_perubahan(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::first()->update(['password' => 'changed-admin-secret']);
        User::where('email', 'payroll@crewing.test')->firstOrFail()->update(['password' => 'changed-payroll-secret']);
        Vessel::first()->update(['name' => 'Kapal Milik Pengguna']);
        $originalSignOn = Crew::first()->activeAssignment->sign_on_date->toDateString();
        $this->travelTo(now()->addMonths(2));

        $this->seed(DatabaseSeeder::class);

        foreach (self::EXAMPLE_TABLES as $table) {
            $this->assertDatabaseCount($table, 1);
        }
        $this->assertTrue(Hash::check('changed-admin-secret', User::first()->password));
        $this->assertOneUserPerRole();
        $this->assertTrue(Hash::check('changed-payroll-secret', User::where('email', 'payroll@crewing.test')->firstOrFail()->password));
        $this->assertSame('Kapal Milik Pengguna', Vessel::first()->name);
        $this->assertSame($originalSignOn, Crew::first()->activeAssignment->sign_on_date->toDateString());
        $this->travelBack();
    }

    public function test_demo_dapat_dimatikan_dan_admin_dikonfigurasi_untuk_hosting(): void
    {
        config(['seeding.demo' => false, 'seeding.admin_email' => 'hosting@example.com']);

        $this->seed(DatabaseSeeder::class);

        $this->assertOneUserPerRole();
        $this->assertDatabaseHas('users', ['email' => 'hosting@example.com']);
        $this->assertDatabaseCount('ranks', 1);
        foreach (['crews', 'vessels', 'assignments', 'payroll_periods', 'fleets', 'vessel_pics'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    private function assertOneUserPerRole(): void
    {
        $this->assertDatabaseCount('users', count(config('crewing.roles')));
        foreach (array_keys(config('crewing.roles')) as $role) {
            $this->assertSame(1, User::role($role)->count(), 'Harus ada tepat satu akun untuk '.$role);
        }
    }
}
