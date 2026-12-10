<?php

namespace Tests\Feature;

use App\Models\Crew;
use App\Models\Rank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CrewProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Rank $rank;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->staff = User::factory()->create(['is_active' => true]);
        foreach (['view', 'create', 'edit'] as $action) {
            $this->staff->givePermissionTo(Permission::findOrCreate('crews.'.$action, 'web'));
        }
        $this->rank = Rank::create(['code' => 'AB', 'name' => 'Able Seaman', 'department' => 'deck', 'is_active' => true]);
        $this->actingAs($this->staff);
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'full_name' => 'Crew Profile Test', 'gender' => 'male', 'birth_date' => '1995-05-10',
            'rank_id' => $this->rank->id, 'status' => 'standby',
        ];
    }

    private function nok(array $extra = []): array
    {
        return $extra + [
            'name' => 'Nadia Kontak', 'relationship' => 'spouse', 'birth_place' => 'Surabaya',
            'birth_date' => '1997-04-03', 'phone' => '081234567890',
        ];
    }

    public function test_crew_can_be_created_with_photo_and_nok_and_displayed_in_forms_profile_family_and_pdf(): void
    {
        $this->get(route('crew.crews.create'))->assertOk()->assertSee('name="nok[name]"', false)->assertSee('name="photo"', false);
        $this->post(route('crew.crews.store'), $this->payload([
            'photo' => UploadedFile::fake()->image('crew.jpg'), 'nok' => $this->nok(),
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $crew = Crew::firstOrFail();
        Storage::disk('public')->assertExists($crew->photo);
        $this->assertDatabaseHas('crew_families', $this->nok() + ['crew_id' => $crew->id, 'is_next_of_kin' => true]);
        $this->get(route('crew.crews.edit', $crew))->assertOk()->assertSee('Nadia Kontak')->assertSee('value="1997-04-03"', false)->assertSee($crew->photo_url);
        $this->get(route('crew.crews.show', $crew))->assertOk()->assertSee('Nadia Kontak')->assertSee('Surabaya')->assertSee('081234567890')->assertSee($crew->photo_url);
        $this->get(route('crew.crews.show', [$crew, 'tab' => 'families']))->assertOk()->assertSee('Nadia Kontak')->assertSee('Surabaya');
        $this->get(route('crew.records.edit', [$crew, 'families', $crew->families()->first()->id]))->assertOk()->assertSee('value="Surabaya"', false);
        $crew->load(['rank', 'nationality', 'documents', 'certificates', 'medicals', 'seaServices', 'trainingParticipations', 'families']);
        $this->assertStringContainsString('Surabaya', view('pdf.crew-profile', compact('crew'))->render());
        $this->withSession(['locale' => 'en'])->get(route('crew.crews.edit', $crew))->assertOk()->assertSee('NOK Name')->assertSee('Crew Photo');
    }

    public function test_edit_updates_existing_nok_without_duplicating_or_losing_other_family_data_and_replaces_photo(): void
    {
        Storage::disk('public')->put('crews/photos/old.jpg', 'old image');
        $crew = Crew::create($this->payload(['photo' => 'crews/photos/old.jpg', 'status' => 'onboard']));
        $nok = $crew->families()->create($this->nok() + ['address' => 'Alamat keluarga lama', 'is_next_of_kin' => true]);
        $other = $crew->families()->create(['name' => 'Ibu Kru', 'relationship' => 'mother']);

        $this->put(route('crew.crews.update', $crew), $this->payload([
            'photo' => UploadedFile::fake()->image('new.png'), 'nok' => $this->nok(['phone' => '089999999999']),
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('onboard', $crew->fresh()->status);
        $this->assertSame('089999999999', $nok->fresh()->phone);
        $this->assertSame('Alamat keluarga lama', $nok->fresh()->address);
        $this->assertSame('Ibu Kru', $other->fresh()->name);
        $this->assertSame(2, $crew->families()->count());
        $this->assertSame(1, $crew->families()->where('is_next_of_kin', true)->count());
        Storage::disk('public')->assertMissing('crews/photos/old.jpg');
        Storage::disk('public')->assertExists($crew->fresh()->photo);
    }

    public function test_empty_or_omitted_nok_is_optional_and_existing_nok_and_photo_are_preserved(): void
    {
        $empty = array_fill_keys(array_keys($this->nok()), '');
        $this->post(route('crew.crews.store'), $this->payload(['nok' => $empty]))->assertSessionHasNoErrors();
        $crew = Crew::firstOrFail();
        $this->assertSame(0, $crew->families()->count());
        $nok = $crew->families()->create($this->nok() + ['is_next_of_kin' => true]);
        $crew->update(['photo' => 'crews/photos/existing.jpg']);
        foreach ([[], ['nok' => $empty]] as $extra) {
            $this->put(route('crew.crews.update', $crew), $this->payload($extra))->assertSessionHasNoErrors();
            $this->assertSame('Nadia Kontak', $nok->fresh()->name);
            $this->assertSame('crews/photos/existing.jpg', $crew->fresh()->photo);
        }
    }

    public function test_invalid_nok_and_photo_do_not_save_crew_or_files(): void
    {
        $this->post(route('crew.crews.store'), $this->payload([
            'nok' => ['phone' => '08123', 'birth_date' => today()->addYear()->toDateString()],
            'photo' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
        ]))->assertSessionHasErrors(['nok.name', 'nok.relationship', 'nok.birth_date', 'photo']);
        $this->post(route('crew.crews.store'), $this->payload([
            'nok' => $this->nok(['relationship' => 'invalid', 'phone' => str_repeat('1', 31)]),
            'photo' => UploadedFile::fake()->image('large.jpg')->size(2049),
        ]))->assertSessionHasErrors(['nok.relationship', 'nok.phone', 'photo']);
        $this->assertDatabaseCount('crews', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_nok_edits_from_family_tab_are_reflected_in_crew_edit_form(): void
    {
        $crew = Crew::create($this->payload());
        $this->post(route('crew.records.store', [$crew, 'families']), $this->nok() + ['is_next_of_kin' => true])->assertSessionHasNoErrors();
        $nok = $crew->families()->firstOrFail();
        $this->put(route('crew.records.update', [$crew, 'families', $nok]), $this->nok(['birth_place' => 'Bandung']) + ['is_next_of_kin' => true])->assertSessionHasNoErrors();
        $this->get(route('crew.crews.edit', $crew))->assertOk()->assertSee('value="Bandung"', false);
    }

    public function test_user_without_crew_permissions_cannot_change_profile_or_nok(): void
    {
        $crew = Crew::create($this->payload());
        $this->actingAs(User::factory()->create(['is_active' => true]));
        $this->post(route('crew.crews.store'), $this->payload(['nok' => $this->nok()]))->assertForbidden();
        $this->put(route('crew.crews.update', $crew), $this->payload(['nok' => $this->nok()]))->assertForbidden();
        $this->assertDatabaseCount('crew_families', 0);
    }
}
