<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\CertificateType;
use App\Models\CrewCertificate;
use App\Models\DocumentType;
use App\Models\Rank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ApplicantRecordsTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Applicant $applicant;

    private DocumentType $documentType;

    private CertificateType $certificateType;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Storage::fake('public');
        $this->staff = User::factory()->create(['is_active' => true]);
        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $this->staff->givePermissionTo(Permission::findOrCreate('applicants.'.$action, 'web'));
        }
        $rank = Rank::create(['code' => 'CE', 'name' => 'Chief Engineer', 'department' => 'engine', 'is_active' => true]);
        $this->applicant = Applicant::create([
            'full_name' => 'CE Yansyah Test', 'applied_rank_id' => $rank->id, 'applied_at' => today(), 'status' => 'new',
        ]);
        $this->documentType = DocumentType::create(['code' => 'PASS', 'name' => 'Passport', 'has_expiry' => true, 'is_active' => true]);
        $this->certificateType = CertificateType::create(['code' => 'BST', 'name' => 'Basic Safety Training', 'category' => 'cop', 'has_expiry' => true, 'is_active' => true]);
        $this->actingAs($this->staff);
    }

    private function payload(string $type, array $extra = []): array
    {
        return $extra + [
            ($type === 'documents' ? 'document_type_id' : 'certificate_type_id') => $type === 'documents' ? $this->documentType->id : $this->certificateType->id,
            'number' => 'REC-001', 'issue_date' => today()->subYear()->toDateString(),
            'expiry_date' => today()->addYears(3)->toDateString(), 'notes' => 'Catatan pelamar',
        ];
    }

    private function store(string $type): mixed
    {
        $this->from(route('crew.applicants.show', [$this->applicant, 'tab' => $type]))
            ->post(route('crew.applicant-records.store', [$this->applicant, $type]), $this->payload($type, [
                'file' => UploadedFile::fake()->create('scan.pdf', 10, 'application/pdf'),
            ]))->assertSessionHasNoErrors()->assertRedirect(route('crew.applicants.show', [$this->applicant, 'tab' => $type]));

        return $this->applicant->{$type}()->latest('id')->firstOrFail();
    }

    public function test_documents_and_certificates_can_be_uploaded_edited_downloaded_and_deleted_before_acceptance(): void
    {
        foreach (['documents', 'certificates'] as $type) {
            $record = $this->store($type);
            $originalPath = $record->file_path;
            Storage::disk('private')->assertExists($originalPath);
            Storage::disk('public')->assertMissing($originalPath);
            $this->assertDatabaseCount('crews', 0);
            $this->assertSame('new', $this->applicant->fresh()->status);
            $this->get(route('crew.applicants.show', [$this->applicant, 'tab' => $type]))->assertOk()->assertSee('REC-001')->assertSee('Catatan pelamar')->assertSee('applicantRecordModal');
            $this->get(route('crew.applicant-records.edit', [$this->applicant, $type, $record->id]))->assertOk()->assertSee('REC-001');
            $this->get($record->file_url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->put(route('crew.applicant-records.update', [$this->applicant, $type, $record->id]), $this->payload($type, ['number' => 'UPDATED']))->assertSessionHasNoErrors();
            $this->assertSame($originalPath, $record->fresh()->file_path);
            $this->put(route('crew.applicant-records.update', [$this->applicant, $type, $record->id]), $this->payload($type, [
                'number' => 'REPLACED', 'file' => UploadedFile::fake()->image('new.jpg'),
            ]))->assertSessionHasNoErrors();
            $newPath = $record->fresh()->file_path;
            Storage::disk('private')->assertMissing($originalPath);
            Storage::disk('private')->assertExists($newPath);
            $this->delete(route('crew.applicant-records.destroy', [$this->applicant, $type, $record->id]))->assertRedirect();
            Storage::disk('private')->assertMissing($newPath);
            $this->assertSame(0, $this->applicant->{$type}()->count());
        }
    }

    public function test_invalid_metadata_dates_types_and_files_are_rejected(): void
    {
        foreach (['documents', 'certificates'] as $type) {
            $key = $type === 'documents' ? 'document_type_id' : 'certificate_type_id';
            $url = route('crew.applicant-records.store', [$this->applicant, $type]);
            $this->post($url, $this->payload($type, [
                $key => 999999, 'number' => '', 'issue_date' => today()->addDay()->toDateString(),
                'expiry_date' => today()->subYear()->toDateString(), 'file' => UploadedFile::fake()->create('script.exe', 10),
            ]))->assertSessionHasErrors([$key, 'number', 'issue_date', 'expiry_date', 'file']);
            $this->post($url, $this->payload($type, ['expiry_date' => null]))->assertSessionHasErrors('expiry_date');
            $this->post($url, $this->payload($type, ['file' => UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf')]))->assertSessionHasErrors('file');
            $this->assertSame(0, $this->applicant->{$type}()->count());
        }
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_no_expiry_types_allow_optional_scan_and_dates(): void
    {
        $this->documentType->update(['has_expiry' => false]);
        $this->certificateType->update(['has_expiry' => false]);
        foreach (['documents', 'certificates'] as $type) {
            $this->post(route('crew.applicant-records.store', [$this->applicant, $type]), $this->payload($type, [
                'issue_date' => null, 'expiry_date' => null,
            ]))->assertSessionHasNoErrors();
            $this->assertNull($this->applicant->{$type}()->firstOrFail()->file_path);
        }
    }

    public function test_permissions_and_applicant_ownership_are_enforced(): void
    {
        $record = $this->store('documents');
        $other = Applicant::create(['full_name' => 'Other applicant', 'applied_at' => today()]);
        foreach (['get' => 'edit', 'put' => 'update', 'delete' => 'destroy'] as $method => $action) {
            $url = route('crew.applicant-records.'.$action, [$other, 'documents', $record->id]);
            $this->{$method}($url, $method === 'put' ? $this->payload('documents') : [])->assertNotFound();
        }
        $this->staff->syncPermissions(['applicants.view']);
        $this->get(route('crew.applicants.show', [$this->applicant, 'tab' => 'documents']))->assertOk()->assertSee('REC-001')->assertDontSee('id="applicantRecordModal"', false);
        $this->get($record->file_url)->assertOk();
        $this->post(route('crew.applicant-records.store', [$this->applicant, 'documents']), $this->payload('documents'))->assertForbidden();
        $this->put(route('crew.applicant-records.update', [$this->applicant, 'documents', $record->id]), $this->payload('documents'))->assertForbidden();
        $this->delete(route('crew.applicant-records.destroy', [$this->applicant, 'documents', $record->id]))->assertForbidden();
        $this->staff->syncPermissions([]);
        $this->get($record->file_url)->assertForbidden();
        $this->get(route('crew.applicants.show', [$this->applicant, 'tab' => 'documents']))->assertForbidden();
        auth()->logout();
        $this->get($record->file_url)->assertRedirect(route('login'));
    }

    public function test_expiry_can_be_entered_without_optional_issue_date(): void
    {
        foreach (['documents', 'certificates'] as $type) {
            $this->post(route('crew.applicant-records.store', [$this->applicant, $type]), $this->payload($type, [
                'issue_date' => null,
            ]))->assertSessionHasNoErrors()->assertRedirect();
            $record = $this->applicant->{$type}()->firstOrFail();
            $this->assertNull($record->issue_date);
            $this->assertNotNull($record->expiry_date);
        }
    }

    public function test_conversion_copies_all_records_and_files_once_and_locks_applicant_records(): void
    {
        $doc = $this->store('documents');
        $cert = $this->store('certificates');
        $this->applicant->documents()->create($this->payload('documents', ['number' => 'NO-SCAN']));
        $this->post(route('crew.applicants.convert', $this->applicant))->assertSessionHas('error');
        $this->assertDatabaseCount('crews', 0);
        $this->applicant->update(['status' => 'accepted']);
        $this->post(route('crew.applicants.convert', $this->applicant))->assertSessionHasNoErrors()->assertRedirect();
        $crew = $this->applicant->fresh()->crew;
        $this->assertSame('standby', $crew->status);
        $this->assertSame(2, $crew->documents()->count());
        $this->assertSame(1, $crew->certificates()->count());
        foreach (['documents' => $doc, 'certificates' => $cert] as $type => $record) {
            $copy = $crew->{$type}()->where('number', 'REC-001')->firstOrFail();
            $this->assertSame('pending', $copy->verification_status);
            $this->assertSame('Catatan pelamar', $copy->notes);
            $this->assertSame($record->expiry_date->toDateString(), $copy->expiry_date->toDateString());
            $this->assertNotSame($record->file_path, $copy->file_path);
            $this->assertSame(Storage::disk('private')->get($record->file_path), Storage::disk('private')->get($copy->file_path));
            $this->get(route('crew.applicants.show', [$this->applicant, 'tab' => $type]))->assertOk()->assertDontSee('id="applicantRecordModal"', false)->assertSee('REC-001');
            $this->post(route('crew.applicant-records.store', [$this->applicant, $type]), $this->payload($type))->assertStatus(409);
            $this->put(route('crew.applicant-records.update', [$this->applicant, $type, $record->id]), $this->payload($type))->assertStatus(409);
            $this->delete(route('crew.applicant-records.destroy', [$this->applicant, $type, $record->id]))->assertStatus(409);
            $this->get(route('crew.applicant-records.edit', [$this->applicant, $type, $record->id]))->assertStatus(409);
        }
        $this->post(route('crew.applicants.convert', $this->applicant))->assertSessionHas('error');
        $this->assertDatabaseCount('crews', 1);
        $crewPaths = $crew->documents()->pluck('file_path')->merge($crew->certificates()->pluck('file_path'))->filter();
        $this->delete(route('crew.applicants.destroy', $this->applicant))->assertRedirect();
        foreach ($crewPaths as $path) {
            Storage::disk('private')->assertExists($path);
        }
        Storage::disk('private')->assertMissing($doc->file_path);
        Storage::disk('private')->assertMissing($cert->file_path);
    }

    public function test_conversion_failure_rolls_back_crew_records_and_file_copies(): void
    {
        $doc = $this->store('documents');
        $cert = $this->store('certificates');
        $this->applicant->update(['status' => 'accepted']);
        CrewCertificate::creating(fn () => throw new \RuntimeException('Simulated conversion failure'));
        $this->withoutExceptionHandling();
        try {
            $this->post(route('crew.applicants.convert', $this->applicant));
            $this->fail('Conversion should fail.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated conversion failure', $e->getMessage());
        }
        $this->assertDatabaseCount('crews', 0);
        $this->assertDatabaseCount('crew_documents', 0);
        $this->assertNull($this->applicant->fresh()->crew_id);
        $this->assertCount(2, Storage::disk('private')->allFiles());
        Storage::disk('private')->assertExists($doc->file_path);
        Storage::disk('private')->assertExists($cert->file_path);
    }

    public function test_failed_file_replacement_preserves_old_file_and_removes_new_upload(): void
    {
        $record = $this->store('documents');
        ApplicantDocument::updating(fn () => throw new \RuntimeException('Simulated save failure'));
        $this->withoutExceptionHandling();
        try {
            $this->put(route('crew.applicant-records.update', [$this->applicant, 'documents', $record->id]), $this->payload('documents', [
                'file' => UploadedFile::fake()->image('replacement.png'),
            ]));
            $this->fail('Save should fail.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated save failure', $e->getMessage());
        }
        $this->assertSame($record->file_path, $record->fresh()->file_path);
        Storage::disk('private')->assertExists($record->file_path);
        $this->assertCount(1, Storage::disk('private')->allFiles());
    }

    public function test_missing_source_file_does_not_partially_convert_applicant(): void
    {
        $this->store('documents');
        $cert = $this->store('certificates');
        Storage::disk('private')->delete($cert->file_path);
        $this->applicant->update(['status' => 'accepted']);
        $this->post(route('crew.applicants.convert', $this->applicant))->assertSessionHasErrors('applicant');
        $this->assertDatabaseCount('crews', 0);
        $this->assertDatabaseCount('crew_documents', 0);
        $this->assertNull($this->applicant->fresh()->crew_id);
        $this->assertCount(1, Storage::disk('private')->allFiles());
    }

    public function test_new_tabs_and_edit_forms_support_both_languages(): void
    {
        foreach (['documents', 'certificates'] as $type) {
            $record = $this->store($type);
            foreach (['id', 'en'] as $locale) {
                $this->withSession(['locale' => $locale])->get(route('crew.applicants.show', [$this->applicant, 'tab' => $type]))
                    ->assertOk()->assertSee('<html lang="'.$locale.'">', false)->assertSee('REC-001');
                $this->get(route('crew.applicant-records.edit', [$this->applicant, $type, $record->id]))->assertOk();
            }
        }
    }
}
