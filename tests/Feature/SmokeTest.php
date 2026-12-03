<?php

namespace Tests\Feature;

use App\Http\Controllers\Crew\CrewController;
use App\Http\Controllers\Fleet\FleetController;
use App\Mail\ExpiryDigestMail;
use App\Models\Applicant;
use App\Models\Appraisal;
use App\Models\Assignment;
use App\Models\Bank;
use App\Models\CertificateType;
use App\Models\Contract;
use App\Models\Country;
use App\Models\Crew;
use App\Models\Currency;
use App\Models\DocumentType;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\Port;
use App\Models\Principal;
use App\Models\Rank;
use App\Models\Role;
use App\Models\TrainingSchedule;
use App\Models\TravelRequest;
use App\Models\TravelTicket;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Vessel;
use App\Models\VesselType;
use App\Services\ExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\Fixtures\Seeders\DatabaseSeeder;
use Tests\TestCase;

/**
 * Membuka semua halaman utama dengan data demo untuk tiap role.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(DatabaseSeeder::class);
    }

    protected function pages(): array
    {
        $crew = Crew::where('status', 'onboard')->first();
        $assignment = Assignment::where('status', 'approved')->first();
        $vessel = Vessel::first();
        $paid = PayrollPeriod::where('status', 'paid')->first();
        $item = PayrollItem::where('payroll_period_id', $paid->id)->first();

        $urls = [
            '/dashboard', '/profile',
            route('system.users.index'), route('system.roles.index'), route('system.settings.edit'), route('system.activity-logs.index'),
            route('crew.applicants.index'), route('crew.applicants.create'), route('crew.applicants.show', Applicant::first()),
            route('crew.crews.index'), route('crew.crews.create'), route('crew.crews.edit', $crew),
            route('crew.eligible.index'),
            route('crew.eligible.index', ['rank_id' => $crew->rank_id, 'vessel_type_id' => VesselType::value('id'), 'sign_on' => today()->addWeek()->toDateString(), 'duration' => 9]),
            route('crew.expiry.index'), route('crew.appraisals.index'), route('crew.appraisals.create'), route('crew.appraisals.show', Appraisal::first()),
            route('crew.blacklist.index'),
            route('payroll.wage-scales.index'), route('payroll.wage-scales.create'), route('payroll.payrolls.index'),
            route('payroll.payrolls.show', $paid), route('payroll.payrolls.show', PayrollPeriod::where('status', 'draft')->first()),
            route('payroll.payrolls.item', $item), route('payroll.allotments.index'), route('payroll.allotments.create'),
            route('payroll.cash-advances.index'), route('payroll.cash-advances.create'), route('payroll.payslips.index'),
            route('payroll.reports.index'), route('payroll.reports.index', ['group' => 'vessel']),
            route('travel.requests.index'), route('travel.requests.create', ['assignment_id' => $assignment->id]),
            route('travel.requests.show', TravelRequest::first()), route('travel.tickets.index'), route('travel.tickets.create'),
            route('travel.tickets.edit', TravelTicket::first()), route('travel.hotels.index'), route('travel.hotels.create'),
            route('travel.visas.index'), route('travel.visas.create'), route('travel.reports.index'), route('travel.reports.index', ['group' => 'principal']),
            route('directories.certificate-matrix.index'),
            route('training.courses.index'), route('training.courses.create'), route('training.schedules.index'), route('training.schedules.create'),
            route('training.schedules.show', TrainingSchedule::first()), route('training.participants.index'),
            route('services.assignments.index'), route('services.assignments.create'), route('services.assignments.show', $assignment),
            route('services.assignments.show', Assignment::where('status', 'onboard')->first()), route('services.assignments.edit', $assignment),
            route('services.sign.index'), route('services.contracts.index'), route('services.sea-services.index'), route('services.sea-services.create'),
            route('services.crew-change.index'), route('services.crew-change.index', ['days' => 90]),
            route('vessels.vessels.index'), route('vessels.vessels.create'), route('vessels.vessels.show', $vessel), route('vessels.vessels.edit', $vessel),
            route('vessels.manning-scales.index'), route('vessels.manning-scales.edit', $vessel), route('vessels.crew.index'), route('vessels.crew.show', $vessel),
        ];

        foreach (CrewController::TABS as $tab => $label) {
            $urls[] = route('crew.crews.show', [$crew, 'tab' => $tab]);
        }
        foreach (['ranks', 'vessel-types', 'certificate-types', 'document-types', 'principals', 'countries', 'ports', 'vendors', 'banks', 'currencies'] as $d) {
            $urls[] = route("directories.$d.index");
            $urls[] = route("directories.$d.create");
            $model = ['ranks' => Rank::class, 'vessel-types' => VesselType::class, 'certificate-types' => CertificateType::class, 'document-types' => DocumentType::class, 'principals' => Principal::class, 'countries' => Country::class, 'ports' => Port::class, 'vendors' => Vendor::class, 'banks' => Bank::class, 'currencies' => Currency::class][$d];
            $urls[] = route("directories.$d.edit", $model::value('id'));
        }

        return $urls;
    }

    public function test_semua_halaman_terbuka_untuk_super_admin(): void
    {
        $admin = User::where('email', 'admin@crewing.test')->first();
        foreach ($this->pages() as $url) {
            $res = $this->actingAs($admin)->get($url);
            $this->assertSame(200, $res->status(), "Gagal membuka $url: ".substr(strip_tags((string) $res->getContent()), 0, 600));
        }
    }

    protected function localizedPages(): array
    {
        $admin = User::where('email', 'admin@crewing.test')->first();
        $vessel = Vessel::first();
        $crew = Crew::where('status', 'onboard')->first();
        $pages = array_merge($this->pages(), [
            '/fleet', '/fleet/pics', '/fleet/groups', '/fleet/groups/create',
            '/crew/verification', '/system/operations',
            route('system.users.create'), route('system.users.edit', $admin),
            route('system.roles.create'), route('system.roles.edit', Role::where('name', 'Staff Crewing')->first()),
        ]);
        foreach (array_keys(FleetController::VESSEL_TABS) as $tab) {
            $pages[] = route('fleet.vessel', [$vessel, 'tab' => $tab]);
        }
        foreach (array_keys(FleetController::CREW_TABS) as $tab) {
            $pages[] = route('fleet.crew', [$vessel, $crew, 'tab' => $tab]);
        }

        return $pages;
    }

    public function test_english_pages_have_no_missing_indonesian_translations(): void
    {
        $missing = [];
        app('translator')->handleMissingKeysUsing(function ($key) use (&$missing) {
            $missing[$key] = true;

            return $key;
        });
        $admin = User::where('email', 'admin@crewing.test')->first();

        foreach ($this->localizedPages() as $url) {
            $response = $this->actingAs($admin)->withSession(['locale' => 'en'])->get($url)
                ->assertOk()->assertSee('<html lang="en">', false);
            if ($url === route('system.users.create')) {
                $response->assertSee('value="Staff Crewing"', false)->assertSee('Crewing Staff')
                    ->assertDontSee('value="Crewing Staff"', false);
            }
        }

        $indonesian = array_filter(array_keys($missing), fn ($key) => preg_match(
            '/\b(?:tambah|ubah|hapus|simpan|pilih|semua|cari|belum|tidak|sudah|berhasil|untuk|sampai|tanggal|nama|nomor|penempatan|dokumen|sertifikat|kapal|pelamar|pengaturan|keluarga|riwayat|gaji|rekening|kewarganegaraan|aktif|nonaktif|kasbon|potongan|tunjangan|tahun|bulan|hari|berlaku|perusahaan|diajukan|disetujui|penilaian|peserta|jadwal|perjanjian|terkini|lupa|tinggi|berat|segera|kedaluwarsa|pelaut|ahli)\b/iu', $key
        ));
        $this->assertSame([], array_values($indonesian), 'Missing English translations: '.implode('; ', $indonesian));
        $englishExpiryCount = app(ExpiryService::class)->items()->count();
        app()->setLocale('id');
        $this->assertSame($englishExpiryCount, app(ExpiryService::class)->items()->count());
    }

    public function test_indonesian_pages_have_no_missing_english_interface_translations(): void
    {
        $missing = [];
        app('translator')->handleMissingKeysUsing(function ($key) use (&$missing) {
            $missing[$key] = true;

            return $key;
        });
        $admin = User::where('email', 'admin@crewing.test')->first();
        foreach ($this->localizedPages() as $url) {
            $this->actingAs($admin)->withSession(['locale' => 'id'])->get($url)
                ->assertOk()->assertSee('<html lang="id">', false);
        }

        $english = array_filter(array_keys($missing), fn ($key) => preg_match(
            '/(?<![:\w])(?:crew|crewing|fleet|payroll|training|medical|manager|rank|principal|compliance|expired|sign on|sign off|onboard|standby|blacklist|allotment|draft|gross|net pay|login|logout|password|overview|workspace|master|engine|deck|catering|interview|upload|download|generate|approve|approval|booking|ticket|travel|close|back|view|save|cancel|delete|edit|search|select|update|add|print|submit|refresh|reminder|export|file|reset|request|officer|rating|monitoring|endorsement|leave pay|overtime)(?!\w)/iu', $key
        ));
        $this->assertSame([], array_values($english), 'Missing Indonesian translations: '.implode('; ', $english));
    }

    public function test_pdf_dan_excel_dapat_diunduh(): void
    {
        $admin = User::where('email', 'admin@crewing.test')->first();
        $crew = Crew::where('status', 'onboard')->first();
        $paid = PayrollPeriod::where('status', 'paid')->first();

        $pdfs = [
            route('reports.crews', ['format' => 'pdf']), route('reports.crew-profile', $crew), route('reports.vessel-crew', Vessel::first()),
            route('crew.expiry.index', ['format' => 'pdf']), route('services.contracts.pdf', Contract::first()),
            route('payroll.payslips.show', PayrollItem::where('payroll_period_id', $paid->id)->first()), route('payroll.payslips.period', $paid),
            route('payroll.reports.index', ['format' => 'pdf']), route('travel.reports.index', ['format' => 'pdf']),
        ];
        foreach ($pdfs as $url) {
            $res = $this->actingAs($admin)->get($url);
            $this->assertSame(200, $res->status(), "PDF gagal: $url");
            $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'), $url);
        }

        foreach ([route('reports.crews', ['format' => 'xlsx']), route('crew.expiry.index', ['format' => 'xlsx']),
            route('payroll.reports.index', ['format' => 'xlsx']), route('travel.reports.index', ['format' => 'xlsx'])] as $url) {
            $res = $this->actingAs($admin)->get($url);
            $this->assertSame(200, $res->baseResponse->getStatusCode(), "Excel gagal: $url");
            $this->assertStringContainsString('.xlsx', (string) $res->headers->get('content-disposition'), $url);
        }
    }

    public function test_halaman_dashboard_untuk_semua_role(): void
    {
        foreach (['crewing', 'payroll', 'travel', 'manager'] as $u) {
            $user = User::where('email', "$u@crewing.test")->first();
            $this->actingAs($user)->get('/dashboard')->assertOk();
        }
        // Staff Travel boleh melihat crew tapi tidak boleh membuka payroll
        $travel = User::where('email', 'travel@crewing.test')->first();
        $this->actingAs($travel)->get(route('crew.crews.index'))->assertOk();
        $this->actingAs($travel)->get(route('payroll.payrolls.index'))->assertForbidden();
        $this->actingAs($travel)->get(route('services.assignments.index'))->assertOk();
        $this->actingAs($travel)->get(route('services.assignments.create'))->assertForbidden();
    }

    public function test_expiry_reminder_command(): void
    {
        Mail::fake();
        $this->artisan('crewing:expiry-reminder')->assertSuccessful();
        Mail::assertSent(ExpiryDigestMail::class);
    }
}
