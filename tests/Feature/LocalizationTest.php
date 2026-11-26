<?php

namespace Tests\Feature;

use App\Models\SeaServiceRecord;
use App\Support\Options;
use App\Support\SystemText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switch_persists_and_rejects_unsupported_locales(): void
    {
        $this->from('/login')->get('/locale/en')->assertRedirect('/login')
            ->assertSessionHas('locale', 'en')->assertCookie('locale', 'en');
        $this->get('/login')->assertOk()->assertSee('<html lang="en">', false)
            ->assertSee('Sign in')->assertDontSee('Masuk ke akun');
        $this->from('/login')->get('/locale/id')->assertSessionHas('locale', 'id');
        $this->get('/login')->assertOk()->assertSee('<html lang="id">', false)->assertSee('Masuk');
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_fields_statuses_and_durations_follow_the_locale_without_changing_values(): void
    {
        app()->setLocale('en');
        $this->assertSame('Female', Options::label('gender', 'female'));
        $this->assertSame('1 yr 2 mo 5 d', SeaServiceRecord::formatDuration(430));
        $this->assertSame(['male', 'female'], Options::keys('gender'));
        $this->assertSame('Klinik Pelaut Sehat', Options::translateValue('Klinik Pelaut Sehat'));
        $validation = \Illuminate\Support\Facades\Validator::make([], ['full_name' => 'required'], [],
            (new \App\Http\Requests\Crew\CrewRequest)->attributes());
        $this->assertSame('The full name field is required.', $validation->errors()->first('full_name'));
        $html = view('partials.field', ['name' => 'gender', 'label' => 'Jenis Kelamin', 'type' => 'select',
            'options' => Options::get('gender'), 'help' => 'Minimal 8 karakter.',
            'errors' => new \Illuminate\Support\ViewErrorBag])->render();
        $this->assertStringContainsString('Gender', $html);
        $this->assertStringContainsString('Select', $html);
        $this->assertStringContainsString('At least 8 characters.', $html);
        $this->assertStringContainsString('value="female"', $html);
        $this->assertStringNotContainsString('Pilih', $html);

        app()->setLocale('id');
        $this->assertSame('Perempuan', Options::label('gender', 'female'));
        $this->assertSame('1 th 2 bln 5 hr', SeaServiceRecord::formatDuration(430));
    }

    public function test_saved_system_messages_follow_the_selected_language(): void
    {
        app()->setLocale('en');
        $this->assertSame('Required certificate Deck Officer Class I (CoC) is missing.',
            SystemText::translate('Sertifikat wajib Ahli Nautika Tingkat I (CoC) belum dimiliki.'));
        $this->assertSame('Record verified successfully.', SystemText::translate('Data berhasil diverifikasi.'));
        $this->assertSame('Rina Crewing', SystemText::translate('Rina Crewing'));

        app()->setLocale('id');
        $this->assertSame('Sertifikat wajib Ahli Nautika Tingkat I (CoC) belum dimiliki.',
            SystemText::translate('Required certificate Deck Officer Class I (CoC) is missing.'));
    }
}
