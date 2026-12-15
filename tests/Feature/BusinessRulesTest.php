<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Assignment;
use App\Models\CashAdvance;
use App\Models\CertificateMatrix;
use App\Models\CertificateType;
use App\Models\Crew;
use App\Models\CrewCertificate;
use App\Models\CrewDocument;
use App\Models\CrewMedical;
use App\Models\Currency;
use App\Models\DocumentType;
use App\Models\PayrollPeriod;
use App\Models\Port;
use App\Models\Principal;
use App\Models\Rank;
use App\Models\TrainingCourse;
use App\Models\TrainingParticipant;
use App\Models\TrainingSchedule;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselType;
use App\Models\WageScale;
use App\Services\AssignmentService;
use App\Services\EligibilityService;
use Database\Seeders\CompanySettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\Fixtures\Seeders\MasterDataSeeder;
use Tests\Fixtures\Seeders\UserSeeder;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected User $crewing;

    protected User $manager;

    protected User $payroll;

    protected Vessel $vessel;

    protected Rank $rank;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        $this->seed([RolePermissionSeeder::class, UserSeeder::class, CompanySettingSeeder::class, MasterDataSeeder::class]);

        $this->crewing = User::where('email', 'crewing@crewing.test')->first();
        $this->manager = User::where('email', 'manager@crewing.test')->first();
        $this->payroll = User::where('email', 'payroll@crewing.test')->first();
        $this->rank = Rank::where('code', 'AB')->first();
        $this->vessel = Vessel::create([
            'name' => 'MV Uji', 'imo_number' => '9000001', 'vessel_type_id' => VesselType::where('code', 'BC')->value('id'),
            'principal_id' => Principal::first()->id, 'status' => 'active', 'gt' => 20000,
        ]);
        WageScale::create(['rank_id' => $this->rank->id, 'currency_id' => Currency::where('code', 'USD')->value('id'),
            'basic_wage' => 1000, 'fixed_overtime' => 300, 'leave_pay' => 150, 'other_allowance' => 50, 'effective_date' => today()->subYear(), 'is_active' => true]);
    }

    public function test_lifetime_document_and_certificate_types_store_no_expiry_date(): void
    {
        $crew = Crew::create(['full_name' => 'Seumur Hidup', 'gender' => 'male', 'birth_date' => '1990-01-01', 'rank_id' => $this->rank->id, 'status' => 'standby']);
        $docType = DocumentType::create(['code' => 'LIFE-DOC', 'name' => 'Dokumen Seumur Hidup', 'has_expiry' => false, 'is_active' => true]);
        $certType = CertificateType::create(['code' => 'LIFE-CERT', 'name' => 'Sertifikat Seumur Hidup', 'category' => 'other', 'has_expiry' => false, 'is_active' => true]);

        $this->actingAs($this->crewing);
        $this->post(route('crew.records.store', [$crew, 'documents']), [
            'document_type_id' => $docType->id, 'number' => 'D-1', 'issue_date' => '2020-01-15', 'expiry_date' => '2030-01-14',
        ])->assertSessionHasNoErrors();
        $this->post(route('crew.records.store', [$crew, 'certificates']), [
            'certificate_type_id' => $certType->id, 'number' => 'C-1', 'issue_date' => '2020-01-15', 'expiry_date' => '2030-01-14',
        ])->assertSessionHasNoErrors();

        $this->assertNull(CrewDocument::where('number', 'D-1')->firstOrFail()->expiry_date);
        $this->assertNull(CrewCertificate::where('number', 'C-1')->firstOrFail()->expiry_date);
        $this->assertStringContainsString('Seumur Hidup', (string) expiry_badge(null));
    }

    public function test_inactive_vessel_is_unmanaged_and_blocks_new_assignments(): void
    {
        $admin = User::where('email', 'admin@crewing.test')->first();
        $vesselData = fn (string $status) => [
            'name' => $this->vessel->name, 'imo_number' => $this->vessel->imo_number, 'vessel_type_id' => $this->vessel->vessel_type_id,
            'principal_id' => $this->vessel->principal_id, 'gt' => 20000, 'status' => $status,
        ];

        // Masih ada penempatan aktif: tidak bisa dinonaktifkan
        $crew = $this->eligibleCrew();
        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))->assertRedirect();
        $this->actingAs($admin)->put(route('vessels.vessels.update', $this->vessel), $vesselData('inactive'))->assertSessionHasErrors('status');
        $this->assertSame('active', $this->vessel->fresh()->status);

        // Setelah penempatan dibatalkan: bisa dinonaktifkan
        Assignment::query()->update(['status' => 'cancelled']);
        $this->actingAs($admin)->put(route('vessels.vessels.update', $this->vessel), $vesselData('inactive'))->assertSessionHasNoErrors();
        $vessel = $this->vessel->fresh();
        $this->assertSame('inactive', $vessel->status);
        $this->assertFalse($vessel->isManaged());
        $this->assertFalse(Vessel::active()->whereKey($vessel->id)->exists());

        // Kapal nonaktif tidak bisa menerima penempatan baru
        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))->assertSessionHasErrors('vessel_id');
        $this->assertSame(0, Assignment::where('status', 'proposed')->count());
    }

    /** Crew yang memenuhi semua syarat untuk AB di Bulk Carrier. */
    protected function eligibleCrew(array $attrs = []): Crew
    {
        $crew = Crew::create($attrs + ['full_name' => 'Budi Pelaut', 'gender' => 'male', 'birth_date' => '1990-01-01', 'rank_id' => $this->rank->id, 'status' => 'standby']);
        foreach (DocumentType::where('is_mandatory', true)->get() as $dt) {
            CrewDocument::create(['crew_id' => $crew->id, 'document_type_id' => $dt->id, 'number' => 'D'.$dt->id, 'expiry_date' => $dt->has_expiry ? today()->addYears(3) : null]);
        }
        foreach (CertificateMatrix::where('rank_id', $this->rank->id)->where('vessel_type_id', $this->vessel->vessel_type_id)->pluck('certificate_type_id') as $ct) {
            CrewCertificate::create(['crew_id' => $crew->id, 'certificate_type_id' => $ct, 'number' => 'C'.$ct, 'expiry_date' => today()->addYears(3)]);
        }
        CrewMedical::create(['crew_id' => $crew->id, 'exam_date' => today()->subMonth(), 'expiry_date' => today()->addYears(2), 'result' => 'fit']);

        foreach ([$crew->documents, $crew->certificates, $crew->medicals] as $records) {
            foreach ($records as $record) {
                $record->forceFill(['verification_status' => 'verified', 'verified_by' => $this->manager->id, 'verified_at' => now()])->save();
            }
        }

        return $crew;
    }

    protected function payload(Crew $crew, array $extra = []): array
    {
        return $extra + [
            'crew_id' => $crew->id, 'vessel_id' => $this->vessel->id, 'rank_id' => $this->rank->id,
            'planned_sign_on' => today()->addDays(7)->toDateString(), 'planned_sign_off' => today()->addDays(7)->addMonths(9)->toDateString(),
        ];
    }

    public function test_cek_kelayakan_menolak_dan_menampilkan_kekurangan(): void
    {
        $crew = $this->eligibleCrew();
        // Sertifikat BST habis sebelum rencana sign off, medical dihapus
        CrewCertificate::where('crew_id', $crew->id)->where('certificate_type_id', CertificateType::where('code', 'BST')->value('id'))
            ->update(['expiry_date' => today()->addMonths(2)]);
        CrewMedical::where('crew_id', $crew->id)->delete();

        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))
            ->assertSessionHasErrors('eligibility');

        $errors = session('errors')->get('eligibility');
        $this->assertTrue(collect($errors)->contains(fn ($e) => str_contains($e, __('Basic Safety Training'))));
        $this->assertContains(__('Belum ada data medical check-up.'), $errors);
        $this->assertSame(0, Assignment::count());

        // Cek via AJAX
        $this->actingAs($this->crewing)->getJson(route('services.assignments.check', $this->payload($crew)))
            ->assertOk()->assertJson(['eligible' => false]);
    }

    public function test_sertifikat_wajib_dari_matrix_harus_dimiliki(): void
    {
        $crew = $this->eligibleCrew();
        CrewCertificate::where('crew_id', $crew->id)->where('certificate_type_id', CertificateType::where('code', 'RFPNW')->value('id'))->delete();

        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))->assertSessionHasErrors('eligibility');
        $this->assertStringContainsString('belum dimiliki', implode(' ', session('errors')->get('eligibility')));
    }

    public function test_alur_penempatan_lengkap_dan_aturan_approval(): void
    {
        $crew = $this->eligibleCrew();

        // 1. Ajukan
        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))->assertRedirect();
        $a = Assignment::first();
        $this->assertSame('proposed', $a->status);

        // 2. Tidak boleh dua penempatan aktif
        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))->assertSessionHasErrors('eligibility');
        $this->assertSame(1, Assignment::count());

        // 3. Sign on sebelum approval ditolak
        $port = Port::first();
        $this->actingAs($this->crewing)->post(route('services.sign.on', $a), ['sign_on_date' => today()->toDateString(), 'sign_on_port_id' => $port->id])
            ->assertSessionHasErrors('status');
        $this->assertSame('proposed', $a->fresh()->status);

        // 4. Staff Crewing tidak boleh approve, Manager boleh
        $this->actingAs($this->crewing)->patch(route('services.assignments.approve', $a))->assertForbidden();
        $this->actingAs($this->manager)->patch(route('services.assignments.approve', $a))->assertRedirect();
        $this->assertSame('approved', $a->fresh()->status);

        // 5. Kontrak dengan gaji default wage scale
        $this->actingAs($this->crewing)->post(route('services.contracts.save', $a), [
            'duration_months' => 9, 'start_date' => today()->toDateString(), 'currency_id' => Currency::where('code', 'USD')->value('id'),
            'basic_wage' => 1000, 'fixed_overtime' => 300, 'leave_pay' => 150, 'other_allowance' => 50,
            'file' => UploadedFile::fake()->create('kontrak.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $this->assertNotNull($a->fresh()->contract->file_path);

        // 6. Sign on
        $this->actingAs($this->crewing)->post(route('services.sign.on', $a), ['sign_on_date' => today()->toDateString(), 'sign_on_port_id' => $port->id])->assertRedirect();
        $this->assertSame('onboard', $a->fresh()->status);
        $this->assertSame('onboard', $crew->fresh()->status);

        // 7. Sign off -> riwayat berlayar otomatis + Standby
        $this->actingAs($this->crewing)->post(route('services.sign.off', $a), [
            'sign_off_date' => today()->toDateString(), 'sign_off_port_id' => $port->id, 'sign_off_reason' => 'contract_end',
        ])->assertRedirect();
        $this->assertSame('completed', $a->fresh()->status);
        $this->assertSame('standby', $crew->fresh()->status);
        $this->assertDatabaseHas('sea_service_records', ['assignment_id' => $a->id, 'source' => 'internal', 'vessel_name' => 'MV Uji']);

        // 8. Tercatat di activity log (aturan #7)
        $this->assertTrue(Activity::where('log_name', 'assignments')->where('subject_id', $a->id)->count() >= 3);
        $this->assertTrue(Activity::where('log_name', 'contracts')->exists());
        $this->assertTrue(Activity::where('properties->crew_id', $crew->id)->exists());
    }

    public function test_payroll_prorata_kasbon_dan_terkunci_setelah_dibayar(): void
    {
        $crew = $this->eligibleCrew();
        $periodStart = today()->startOfMonth()->subMonth();
        $signOn = $periodStart->copy()->addDays(10); // onboard 11 hari sebelum awal => hari onboard = daysInMonth - 10

        $a = Assignment::create($this->payload($crew, ['planned_sign_on' => $signOn, 'planned_sign_off' => $signOn->copy()->addMonths(9)])
            + ['status' => 'onboard', 'sign_on_date' => $signOn]);
        $usd = Currency::where('code', 'USD')->value('id');
        CashAdvance::create(['crew_id' => $crew->id, 'advance_date' => $periodStart, 'currency_id' => $usd, 'amount' => 200, 'reason' => 'Uji', 'status' => 'unpaid']);

        // Crew lain yang tidak onboard tidak boleh masuk payroll
        $this->eligibleCrew(['full_name' => 'Standby Saja']);

        $this->actingAs($this->payroll)->post(route('payroll.payrolls.store'), ['year' => $periodStart->year, 'month' => $periodStart->month])->assertRedirect();
        $period = PayrollPeriod::first();
        $item = $period->items()->with('lines')->first();

        $this->assertSame(1, $period->items()->count());
        $days = $periodStart->daysInMonth - 10;
        $this->assertSame($days, $item->days_onboard);
        $this->assertEqualsWithDelta(1000 * $days / $periodStart->daysInMonth, (float) $item->basic_wage, 0.01);
        $this->assertEqualsWithDelta(200, (float) $item->lines->where('cash_advance_id', '!=', null)->sum('amount'), 0.01, 'Kasbon otomatis dipotong');

        // Tambah komponen lain-lain
        $this->actingAs($this->payroll)->post(route('payroll.payrolls.lines.store', $item), ['type' => 'addition', 'description' => 'Bonus', 'amount' => 100])->assertRedirect();
        $this->assertEqualsWithDelta(100, (float) $item->fresh()->total_additions, 0.01);

        // Staff payroll tidak bisa approve; manager bisa
        $this->actingAs($this->payroll)->patch(route('payroll.payrolls.approve', $period))->assertForbidden();
        $this->actingAs($this->manager)->patch(route('payroll.payrolls.approve', $period))->assertRedirect();

        // Bayar -> kasbon lunas, payroll terkunci
        $this->actingAs($this->payroll)->patch(route('payroll.payrolls.paid', $period))->assertRedirect();
        $this->assertSame('paid', $period->fresh()->status);
        $this->assertSame('settled', CashAdvance::first()->status);

        $this->actingAs($this->payroll)->post(route('payroll.payrolls.lines.store', $item), ['type' => 'deduction', 'description' => 'X', 'amount' => 5])
            ->assertSessionHasErrors('status');
        $this->actingAs($this->payroll)->post(route('payroll.payrolls.generate', $period))->assertSessionHasErrors('status');
        $this->assertSame(1, $item->fresh()->lines()->where('description', 'Bonus')->count());

        // Slip gaji PDF
        $this->actingAs($this->payroll)->get(route('payroll.payslips.show', $item))->assertOk();
    }

    public function test_training_lulus_otomatis_membuat_sertifikat_crew(): void
    {
        $crew = $this->eligibleCrew();
        $aff = CertificateType::where('code', 'AFF')->first();
        $course = TrainingCourse::create(['code' => 'AFF-T', 'name' => 'AFF', 'duration_days' => 4, 'certificate_type_id' => $aff->id, 'is_active' => true]);
        $schedule = TrainingSchedule::create(['training_course_id' => $course->id, 'start_date' => today()->subDays(5), 'end_date' => today()->subDay(),
            'location' => 'Jakarta', 'quota' => 1, 'status' => 'ongoing']);

        $this->actingAs($this->crewing)->post(route('training.participants.store'), ['training_schedule_id' => $schedule->id, 'crew_ids' => [$crew->id]])->assertRedirect();
        // Kuota penuh
        $other = $this->eligibleCrew(['full_name' => 'Lain']);
        $this->actingAs($this->crewing)->post(route('training.participants.store'), ['training_schedule_id' => $schedule->id, 'crew_ids' => [$other->id]])
            ->assertSessionHasErrors('crew_ids');

        $p = TrainingParticipant::first();
        $this->actingAs($this->crewing)->put(route('training.participants.update', $p), ['result' => 'passed', 'score' => 88])->assertRedirect();
        $this->actingAs($this->crewing)->post(route('training.participants.certificate', $p))->assertRedirect();

        $p->refresh();
        $this->assertNotNull($p->crew_certificate_id);
        $cert = CrewCertificate::find($p->crew_certificate_id);
        $this->assertSame($aff->id, $cert->certificate_type_id);
        $this->assertTrue($cert->expiry_date->eq($schedule->end_date->copy()->addMonths(60)->subDay()));
    }

    public function test_konversi_pelamar_dan_blacklist(): void
    {
        $this->actingAs($this->crewing)->post(route('crew.applicants.store'), [
            'full_name' => 'Pelamar Uji', 'applied_rank_id' => $this->rank->id, 'applied_at' => today()->toDateString(),
            'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
        ])->assertRedirect();
        $app = Applicant::first();

        // Tidak boleh lompat Baru -> Diterima
        $this->actingAs($this->crewing)->patch(route('crew.applicants.status', $app), ['status' => 'accepted'])->assertSessionHas('error');
        foreach (['selection', 'interview', 'accepted'] as $s) {
            $this->actingAs($this->crewing)->patch(route('crew.applicants.status', $app), ['status' => $s])->assertSessionHas('success');
        }
        $this->actingAs($this->crewing)->post(route('crew.applicants.convert', $app))->assertRedirect();
        $crew = Crew::where('full_name', 'Pelamar Uji')->first();
        $this->assertNotNull($crew);
        $this->assertSame('standby', $crew->status);
        $this->assertSame($crew->id, $app->fresh()->crew_id);

        // Blacklist -> tidak lolos cek kelayakan
        $this->actingAs($this->crewing)->post(route('crew.blacklist.store'), ['crew_id' => $crew->id, 'reason' => 'Pelanggaran berat di kapal', 'blacklisted_at' => today()->toDateString()])->assertRedirect();
        $this->assertSame('blacklisted', $crew->fresh()->status);
        $res = app(EligibilityService::class)->check($crew->fresh(), $this->rank->id, $this->vessel->vessel_type_id, today(), today()->addMonths(6));
        $this->assertContains(__('Crew masuk daftar blacklist.'), $res['issues']);
    }

    public function test_crud_dokumen_crew_dengan_upload_file(): void
    {
        Storage::fake('private');
        $crew = $this->eligibleCrew();
        $type = DocumentType::where('code', 'YELLOW')->first();

        $this->actingAs($this->crewing)->post(route('crew.records.store', [$crew, 'documents']), [
            'document_type_id' => $type->id, 'number' => 'YF-001', 'issue_date' => today()->subYear()->toDateString(),
            'expiry_date' => today()->addYears(5)->toDateString(), 'file' => UploadedFile::fake()->image('yf.jpg'),
        ])->assertRedirect();

        $doc = CrewDocument::where('number', 'YF-001')->first();
        Storage::disk('private')->assertExists($doc->file_path);

        // Dokumen dengan masa berlaku wajib isi expiry
        $this->actingAs($this->crewing)->post(route('crew.records.store', [$crew, 'documents']), ['document_type_id' => $type->id, 'number' => 'YF-002'])
            ->assertSessionHasErrors('expiry_date');

        $this->actingAs($this->crewing)->delete(route('crew.records.destroy', [$crew, 'documents', $doc->id]))->assertRedirect();
        Storage::disk('private')->assertMissing($doc->file_path);
    }

    public function test_berkas_privat_memerlukan_login_dan_permission(): void
    {
        $crew = $this->eligibleCrew();
        $doc = $crew->documents->first();
        $path = "crews/{$crew->id}/documents/secure.pdf";
        Storage::disk('private')->put($path, "%PDF-1.4\n%%EOF");
        $doc->update(['file_path' => $path]);
        $url = $doc->file_url;
        $this->get($url)->assertRedirect(route('login'));
        $outsider = User::factory()->create(['is_active' => true]);
        $this->actingAs($outsider)->get($url)->assertForbidden();
        $response = $this->actingAs($this->crewing)->get($url)->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        Storage::disk('public')->assertMissing($path);
        $doc->update(['file_path' => '../outside.pdf']);
        $this->get($doc->file_url)->assertNotFound();
    }

    public function test_pemindahan_berkas_lama_mempertahankan_isi_dan_logo_publik(): void
    {
        Storage::fake('public');
        $crew = $this->eligibleCrew();
        $path = "crews/{$crew->id}/documents/old.pdf";
        $crew->documents->first()->update(['file_path' => $path]);
        Storage::disk('public')->put($path, 'original confidential file');
        Storage::disk('public')->put('company/logo.png', 'logo');
        $this->artisan('crewing:secure-files', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('public')->assertExists($path);
        Storage::disk('private')->assertMissing($path);
        $this->artisan('crewing:secure-files')->assertSuccessful();
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists('company/logo.png');
        $this->assertSame('original confidential file', Storage::disk('private')->get($path));
        $this->artisan('crewing:secure-files')->assertSuccessful();
    }

    public function test_gagal_menyimpan_penggantian_berkas_tidak_menghapus_berkas_asli(): void
    {
        $crew = $this->eligibleCrew();
        $doc = $crew->documents->first();
        $path = "crews/{$crew->id}/documents/original.pdf";
        Storage::disk('private')->put($path, 'keep original');
        $doc->update(['file_path' => $path]);
        CrewDocument::updating(function ($record) {
            if ($record->isDirty('file_path')) {
                throw new \RuntimeException('Simulated database failure');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->crewing)->put(route('crew.records.update', [$crew, 'documents', $doc->id]), [
                'document_type_id' => $doc->document_type_id, 'number' => $doc->number,
                'issue_date' => today()->subMonth()->toDateString(), 'expiry_date' => today()->addYears(3)->toDateString(),
                'file' => UploadedFile::fake()->image('replacement.jpg'),
            ]);
            $this->fail('Simulasi kegagalan database harus menghentikan penyimpanan.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated database failure', $e->getMessage());
            $this->assertSame($path, $doc->fresh()->file_path);
            $this->assertSame('keep original', Storage::disk('private')->get($path));
        }
    }

    public function test_verifikasi_dibatasi_dicatat_dan_diulang_setelah_perubahan(): void
    {
        $crew = $this->eligibleCrew();
        $doc = $crew->documents->first();
        $url = route('crew.records.verify', [$crew, 'documents', $doc->id]);
        $payload = ['status' => 'verified', 'notes' => 'Dicocokkan dengan dokumen asli.', 'version' => $doc->verificationFingerprint()];
        $this->actingAs($this->crewing)->patch($url, $payload)->assertForbidden();
        $this->actingAs($this->manager)->patch($url, $payload)->assertSessionHas('success');
        $this->assertSame('verified', $doc->fresh()->verification_status);
        $this->assertSame($this->manager->id, $doc->fresh()->verified_by);
        $this->assertDatabaseHas('crew_record_reviews', ['record_type' => 'documents', 'record_id' => $doc->id, 'status' => 'verified']);
        $doc->update(['number' => 'NEW-NUMBER']);
        $this->assertSame('pending', $doc->fresh()->verification_status);
        $this->assertNull($doc->fresh()->verified_by);
        $this->patch($url, $payload)->assertSessionHasErrors('verification');
        $this->patch($url, ['status' => 'rejected', 'version' => $doc->fresh()->verificationFingerprint()])->assertSessionHasErrors('notes');
    }

    public function test_sign_on_menolak_kontrak_kosong_dan_dokumen_belum_diperiksa(): void
    {
        $crew = $this->eligibleCrew();
        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))->assertRedirect();
        $assignment = Assignment::where('crew_id', $crew->id)->firstOrFail();
        $this->actingAs($this->manager)->patch(route('services.assignments.approve', $assignment))->assertRedirect();
        $sign = ['sign_on_date' => today()->toDateString(), 'sign_on_port_id' => Port::first()->id];
        $this->actingAs($this->crewing)->post(route('services.sign.on', $assignment), $sign)->assertSessionHasErrors('contract');
        app(AssignmentService::class)->saveContract($assignment, [
            'duration_months' => 9, 'start_date' => today()->toDateString(), 'currency_id' => Currency::where('code', 'USD')->value('id'),
            'basic_wage' => 1000, 'fixed_overtime' => 300, 'leave_pay' => 150, 'other_allowance' => 50,
        ]);
        $crew->documents->first()->update(['number' => 'CHANGED-AFTER-APPROVAL']);
        $this->post(route('services.sign.on', $assignment), $sign)->assertSessionHasErrors('eligibility');
        $this->assertSame('approved', $assignment->fresh()->status);
        $this->assertSame('standby', $crew->fresh()->status);
    }

    public function test_sign_on_memeriksa_ulang_blacklist_dan_masa_berlaku_sampai_akhir_kontrak_aktual(): void
    {
        $crew = $this->eligibleCrew();
        $this->actingAs($this->crewing)->post(route('services.assignments.store'), $this->payload($crew))->assertRedirect();
        $assignment = Assignment::where('crew_id', $crew->id)->firstOrFail();
        $this->actingAs($this->manager)->patch(route('services.assignments.approve', $assignment))->assertRedirect();
        app(AssignmentService::class)->saveContract($assignment, [
            'duration_months' => 30, 'start_date' => today()->toDateString(), 'currency_id' => Currency::where('code', 'USD')->value('id'),
            'basic_wage' => 1000, 'fixed_overtime' => 300, 'leave_pay' => 150, 'other_allowance' => 50,
        ]);
        $sign = ['sign_on_date' => today()->toDateString(), 'sign_on_port_id' => Port::first()->id];
        $this->actingAs($this->crewing)->post(route('services.sign.on', $assignment), $sign)->assertSessionHasErrors('eligibility');
        $this->assertContains(__('Medical berlaku s/d :value1 (sebelum rencana sign off).', [
            'value1' => $crew->latestMedical->expiry_date->translatedFormat('d M Y'),
        ]), session('errors')->get('eligibility'));
        $crew->update(['status' => 'blacklisted']);
        $this->post(route('services.sign.on', $assignment), $sign)->assertSessionHasErrors('eligibility');
        $this->assertContains(__('Crew masuk daftar blacklist.'), session('errors')->get('eligibility'));
        $this->assertSame('approved', $assignment->fresh()->status);
        $this->assertSame('blacklisted', $crew->fresh()->status);
    }

    public function test_certificate_matrix_dapat_disimpan(): void
    {
        $admin = User::where('email', 'admin@crewing.test')->first();
        $vt = VesselType::where('code', 'TUG')->first();
        $bst = CertificateType::where('code', 'BST')->value('id');

        $this->actingAs($admin)->put(route('directories.certificate-matrix.update', $vt), ['matrix' => [$this->rank->id => [$bst]]])->assertRedirect();
        $this->assertSame(1, CertificateMatrix::where('vessel_type_id', $vt->id)->count());
    }
}
