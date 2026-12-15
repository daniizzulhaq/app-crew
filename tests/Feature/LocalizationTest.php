<?php

namespace Tests\Feature;

use App\Http\Requests\Crew\CrewRequest;
use App\Mail\ExpiryDigestMail;
use App\Models\Assignment;
use App\Models\CompanySetting;
use App\Models\Crew;
use App\Models\PayrollItem;
use App\Models\SeaServiceRecord;
use App\Models\User;
use App\Services\ExpiryService;
use App\Support\Options;
use App\Support\SystemText;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;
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
        $validation = Validator::make([], ['full_name' => 'required'], [],
            (new CrewRequest)->attributes());
        $this->assertSame('The full name field is required.', $validation->errors()->first('full_name'));
        $html = view('partials.field', ['name' => 'gender', 'label' => 'Jenis Kelamin', 'type' => 'select',
            'options' => Options::get('gender'), 'help' => 'Minimal 8 karakter.',
            'errors' => new ViewErrorBag])->render();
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
        $this->assertSame('Crew blacklisted', SystemText::translate('Awak kapal masuk daftar hitam'));
        $this->assertSame('Fleet Contoh created.', SystemText::translate('Armada Contoh berhasil dibuat.'));

        app()->setLocale('id');
        $this->assertSame('Sertifikat wajib Ahli Nautika Tingkat I (CoC) belum dimiliki.',
            SystemText::translate('Required certificate Deck Officer Class I (CoC) is missing.'));
        $this->assertSame('Awak kapal masuk daftar hitam', SystemText::translate('Crew masuk blacklist'));
        $this->assertSame('Awak kapal masuk daftar hitam', SystemText::translate('Crew blacklisted'));
        $this->assertSame('Armada Contoh berhasil dibuat.', SystemText::translate('Fleet Contoh created.'));
    }

    public function test_indonesian_interface_uses_indonesian_labels_and_validation(): void
    {
        app()->setLocale('id');
        foreach (['Crew' => 'Awak Kapal', 'Fleet' => 'Armada', 'Payroll' => 'Penggajian',
            'Training' => 'Pelatihan', 'Staff Payroll' => 'Staf Penggajian',
            'Password' => 'Kata Sandi', 'WORKSPACE' => 'RUANG KERJA'] as $source => $label) {
            $this->assertSame($label, __($source));
        }
        $this->assertSame('Di Kapal', Options::label('crew_status', 'onboard'));
        $this->assertSame('Siaga', Options::label('crew_status', 'standby'));
        $this->assertSame('Layak', Options::label('medical_result', 'fit'));
        $this->assertSame('Draf', Options::label('payroll_status', 'draft'));
        $this->assertSame('kata sandi wajib diisi.', Validator::make([], ['password' => 'required'])->errors()->first());
        $this->get('/login')->assertOk()->assertSee('Kata Sandi')->assertSee('Surel')->assertDontSee('PEOPLE. VESSELS. POSSIBILITIES.');
    }

    public function test_translation_catalogs_preserve_message_parameters(): void
    {
        foreach (['id', 'en'] as $locale) {
            $catalog = json_decode(file_get_contents(lang_path($locale.'.json')), true, flags: JSON_THROW_ON_ERROR);
            foreach ($catalog as $source => $translation) {
                preg_match_all('/(?<!\w):[a-zA-Z_][a-zA-Z0-9_]*/', $source, $sourceParameters);
                preg_match_all('/(?<!\w):[a-zA-Z_][a-zA-Z0-9_]*/', $translation, $targetParameters);
                $expected = array_unique($sourceParameters[0]);
                $actual = array_unique($targetParameters[0]);
                sort($expected);
                sort($actual);
                $this->assertSame($expected, $actual, $locale.' translation changed parameters: '.$source);
            }
        }
    }

    public function test_language_switch_does_not_translate_travel_purpose_values(): void
    {
        $this->seed(DatabaseSeeder::class);
        $assignment = Assignment::firstOrFail();
        $assignment->update(['status' => 'approved']);
        foreach (['id', 'en'] as $locale) {
            $this->actingAs(User::firstOrFail())->withSession(['locale' => $locale])
                ->get(route('services.assignments.show', $assignment))
                ->assertOk()->assertSee('purpose=join', false);
        }
    }

    public function test_reports_and_notification_emails_follow_both_languages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $crew = Crew::firstOrFail();
        $crew->certificates()->firstOrFail()->update(['expiry_date' => null]);
        $crew->medicals()->firstOrFail()->update(['expiry_date' => today()->subDay()]);
        $crew->load(['rank', 'nationality', 'families', 'documents.documentType', 'certificates.certificateType',
            'medicals.clinic', 'seaServices.rank', 'seaServices.vesselType', 'trainingParticipations.schedule.course']);
        foreach (['id' => ['Kata Sandi', 'Seumur Hidup', 'Lembur Tetap', 'Pengingat Kedaluwarsa', 'Pemeriksaan Kesehatan'],
            'en' => ['Reset Password', 'Lifetime', 'Fixed Overtime', 'Expiry Reminder', 'Medical']] as $locale => $labels) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
            $profile = view('pdf.crew-profile', compact('crew'))->render();
            $this->assertStringContainsString($labels[1], $profile);
            $this->assertStringContainsString('lang="'.$locale.'"', $profile);
            $payslip = view('pdf.payslip', ['items' => PayrollItem::with(['period', 'crew.bankAccounts.bank', 'crew.allotments.bank', 'vessel.principal', 'rank', 'currency', 'lines'])->get()])->render();
            $this->assertStringContainsString($labels[2], $payslip);
            $mail = new ExpiryDigestMail(app(ExpiryService::class)->summary(), CompanySetting::current());
            $this->assertStringContainsString($labels[3], $mail->render());
            $this->assertStringContainsString($labels[4], $mail->render());
            $reset = (new ResetPassword('example-token'))->toMail(User::firstOrFail());
            $this->assertStringContainsString($labels[0], $reset->actionText);
            if ($locale === 'id') {
                $this->assertStringNotContainsString('This password reset link', implode(' ', $reset->outroLines));
                $this->assertStringContainsString('kata sandi', implode(' ', $reset->introLines));
            }
        }
    }
}
