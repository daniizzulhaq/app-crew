<?php

namespace Tests\Feature;

use App\Exports\ApplicantExperienceExport;
use App\Models\Applicant;
use App\Models\Rank;
use App\Models\User;
use App\Support\ApplicantExperience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ApplicantExperienceTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Rank $rank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->create(['is_active' => true]);
        foreach (['view', 'create', 'edit'] as $action) {
            $this->staff->givePermissionTo(Permission::findOrCreate('applicants.'.$action, 'web'));
        }
        $this->rank = Rank::create(['code' => 'AB', 'name' => 'Able Seaman', 'department' => 'deck', 'is_active' => true]);
        $this->actingAs($this->staff);
    }

    private function entry(array $overrides = []): array
    {
        return array_replace([
            'vessel_name' => 'MV Test', 'vessel_type' => 'Bulk Carrier', 'company' => 'Test Shipping',
            'rank' => 'AB', 'gt_dwt' => '20000/35000', 'sign_on' => '2025-01-02', 'sign_off' => '2025-07-02',
        ], $overrides);
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['full_name' => 'Pelamar Excel', 'applied_rank_id' => $this->rank->id, 'applied_at' => '2026-12-03'];
    }

    private function workbook(array $rows, ?array $headings = null): UploadedFile
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([$headings ?? array_values(ApplicantExperience::COLUMNS), ...$rows]);
        ob_start();
        (new Xlsx($book))->save('php://output');
        $content = ob_get_clean();
        $book->disconnectWorksheets();

        return UploadedFile::fake()->createWithContent('experience.xlsx', $content);
    }

    public function test_experience_rows_can_be_saved_edited_and_cleared_without_losing_legacy_text(): void
    {
        $this->post(route('crew.applicants.store'), $this->payload([
            'experience_entries' => [3 => $this->entry(), 5 => $this->entry(['vessel_name' => 'MV Second', 'sign_off' => null])],
            'experience_summary' => 'Ringkasan lama',
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $applicant = Applicant::firstOrFail();
        $this->assertSame([$this->entry(), $this->entry(['vessel_name' => 'MV Second', 'sign_off' => null])], $applicant->experience_entries);

        $this->get(route('crew.applicants.edit', $applicant))->assertOk()->assertSee('MV Second')->assertSee('experience-import');
        $this->get(route('crew.applicants.show', $applicant))->assertOk()->assertSee('MV Second')->assertSee('Ringkasan lama');
        $this->withSession(['locale' => 'en'])->get(route('crew.applicants.edit', $applicant))
            ->assertOk()->assertSee('Download Excel Template')->assertDontSee('applicant_experience.');
        $this->put(route('crew.applicants.update', $applicant), $this->payload([
            'experience_entries' => [$this->entry(['vessel_name' => 'MV Updated'])],
        ]))->assertSessionHasNoErrors();
        $this->assertSame('MV Updated', $applicant->fresh()->experience_entries[0]['vessel_name']);

        $this->put(route('crew.applicants.update', $applicant), $this->payload(['experience_entries_present' => '1']))->assertSessionHasNoErrors();
        $this->assertSame([], $applicant->fresh()->experience_entries);
        $this->assertSame('Ringkasan lama', $applicant->fresh()->experience_summary);
    }

    public function test_import_previews_rows_and_accepts_excel_date_cells_without_saving(): void
    {
        $row = $this->entry();
        $row['sign_on'] = Date::PHPToExcel(new \DateTime('2025-01-02'));
        $response = $this->postJson(route('crew.applicants.experience.import'), ['experience_file' => $this->workbook([array_values($row)])]);
        $response->assertOk()->assertJsonPath('entries.0.sign_on', '2025-01-02')->assertJsonPath('entries.0.vessel_name', 'MV Test');
        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_invalid_dates_and_partial_rows_are_rejected(): void
    {
        $this->post(route('crew.applicants.store'), $this->payload([
            'experience_entries' => [$this->entry(['sign_off' => '2024-01-01']), $this->entry(['rank' => ''])],
        ]))->assertSessionHasErrors(['experience_entries.0.sign_off', 'experience_entries.1.rank']);
        $this->assertDatabaseCount('applicants', 0);

        $this->postJson(route('crew.applicants.experience.import'), [
            'experience_file' => $this->workbook([array_values($this->entry(['sign_off' => 'invalid']))]),
        ])->assertUnprocessable()->assertJsonValidationErrors('experience_entries.0.sign_off');
    }

    public function test_incorrect_headers_empty_files_and_formulas_are_rejected(): void
    {
        foreach ([
            $this->workbook([array_values($this->entry())], ['Wrong Heading']),
            $this->workbook([]),
            $this->workbook([array_values($this->entry(['company' => '=1+1']))]),
            UploadedFile::fake()->createWithContent('broken.xlsx', 'not an Excel workbook'),
        ] as $file) {
            $this->postJson(route('crew.applicants.experience.import'), ['experience_file' => $file])
                ->assertUnprocessable()->assertJsonValidationErrors('experience_file');
        }
    }

    public function test_template_and_export_are_real_excel_files_with_safe_text_and_round_trip(): void
    {
        $this->get(route('crew.applicants.experience.template'))->assertOk()->assertDownload('experience-summary-template.xlsx');
        $entry = $this->entry(['company' => '=1+1']);
        $applicant = Applicant::create($this->payload(['experience_entries' => [$entry]]));
        $response = $this->get(route('crew.applicants.experience.export', $applicant))
            ->assertOk()->assertDownload('experience-summary-'.$applicant->id.'.xlsx');
        $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $this->assertSame('Vessel Name', $book->getActiveSheet()->getCell('A1')->getValue());
        $this->assertSame('=1+1', $book->getActiveSheet()->getCell('C2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $book->getActiveSheet()->getCell('C2')->getDataType());
        $book->disconnectWorksheets();

        $content = Excel::raw(new ApplicantExperienceExport([$entry]), ExcelFormat::XLSX);
        $this->postJson(route('crew.applicants.experience.import'), [
            'experience_file' => UploadedFile::fake()->createWithContent('export.xlsx', $content),
        ])->assertOk()->assertJsonPath('entries.0', $entry);
    }

    public function test_row_limits_and_permissions_are_enforced(): void
    {
        $this->postJson(route('crew.applicants.experience.import'), [
            'experience_file' => $this->workbook(array_fill(0, ApplicantExperience::MAX_ROWS + 1, array_values($this->entry()))),
        ])->assertUnprocessable()->assertJsonValidationErrors('experience_file');
        $this->post(route('crew.applicants.store'), $this->payload([
            'experience_entries' => array_fill(0, ApplicantExperience::MAX_ROWS + 1, $this->entry()),
        ]))->assertSessionHasErrors('experience_entries');
        $this->staff->syncPermissions(['applicants.view']);
        $applicant = Applicant::create($this->payload());
        $this->get(route('crew.applicants.experience.export', $applicant))->assertOk();
        $this->postJson(route('crew.applicants.experience.import'), [
            'experience_file' => $this->workbook([array_values($this->entry())]),
        ])->assertForbidden();
        $this->staff->syncPermissions([]);
        $this->get(route('crew.applicants.experience.export', $applicant))->assertForbidden();
        $this->get(route('crew.applicants.experience.template'))->assertForbidden();
    }

    public function test_conversion_keeps_experience_in_crew_notes(): void
    {
        $applicant = Applicant::create($this->payload([
            'status' => 'accepted', 'experience_summary' => 'Legacy experience', 'experience_entries' => [$this->entry()],
        ]));
        $this->post(route('crew.applicants.convert', $applicant))->assertRedirect();
        $notes = $applicant->fresh()->crew->notes;
        $this->assertStringContainsString('Legacy experience', $notes);
        $this->assertStringContainsString('MV Test | Bulk Carrier | Test Shipping | AB | 20000/35000 | 2025-01-02 | 2025-07-02', $notes);
    }

    public function test_applicant_gets_hpo_number_on_input_and_keeps_it_as_crew(): void
    {
        $first = Applicant::create($this->payload());
        $second = Applicant::create($this->payload(['status' => 'accepted']));
        $this->assertMatchesRegularExpression('/^HPO-\d{5}$/', $first->crew_no);
        $this->assertSame(\App\Support\SeafarerNumber::sequence($first->crew_no) + 1, \App\Support\SeafarerNumber::sequence($second->crew_no));

        // Nomor yang sama dipakai setelah dijadikan kru
        $this->post(route('crew.applicants.convert', $second))->assertRedirect();
        $this->assertSame($second->crew_no, $second->fresh()->crew->crew_no);

        // Kru yang ditambah langsung melanjutkan urutan yang sama (tidak bentrok)
        $crew = \App\Models\Crew::create(['full_name' => 'Langsung', 'gender' => 'male', 'status' => 'standby']);
        $this->assertSame(\App\Support\SeafarerNumber::sequence($second->crew_no) + 1, \App\Support\SeafarerNumber::sequence($crew->crew_no));
    }
}
