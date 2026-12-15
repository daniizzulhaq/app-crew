<?php

namespace Database\Seeders;

use App\Models\Allotment;
use App\Models\Applicant;
use App\Models\Appraisal;
use App\Models\Assignment;
use App\Models\Bank;
use App\Models\Blacklist;
use App\Models\CashAdvance;
use App\Models\CertificateType;
use App\Models\Contract;
use App\Models\Country;
use App\Models\Crew;
use App\Models\CrewBankAccount;
use App\Models\CrewCertificate;
use App\Models\CrewDocument;
use App\Models\CrewFamily;
use App\Models\CrewMedical;
use App\Models\Currency;
use App\Models\DocumentType;
use App\Models\ManningScale;
use App\Models\PayrollPeriod;
use App\Models\Port;
use App\Models\Principal;
use App\Models\Rank;
use App\Models\SeaServiceRecord;
use App\Models\TrainingCourse;
use App\Models\TrainingParticipant;
use App\Models\TrainingSchedule;
use App\Models\TravelHotel;
use App\Models\TravelRequest;
use App\Models\TravelTicket;
use App\Models\TravelVisa;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Vessel;
use App\Models\VesselType;
use App\Models\WageScale;
use App\Services\PayrollService;
use App\Support\Options;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Satu contoh per jenis data, tanpa Faker agar bisa memakai composer --no-dev. */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            activity()->withoutLogging(fn () => $this->seedExample());
        });
    }

    protected function seedExample(): void
    {
        $admin = User::where('email', config('seeding.admin_email'))->firstOrFail();
        $country = Country::where('code', 'ID')->firstOrFail();
        $currency = Currency::where('code', 'IDR')->firstOrFail();
        $bank = Bank::where('code', '014')->firstOrFail();
        $rank = Rank::where('code', 'AB')->firstOrFail();
        $type = VesselType::where('code', 'BC')->firstOrFail();
        $principal = Principal::where('code', 'NTL')->firstOrFail();
        $port = Port::where('code', 'IDTPP')->firstOrFail();
        $certificateType = CertificateType::where('code', 'BST')->firstOrFail();
        $documentType = DocumentType::where('code', 'PASPOR')->firstOrFail();
        $clinic = Vendor::where('name', 'Klinik Pelaut (Contoh)')->firstOrFail();
        $signOn = today()->startOfMonth();
        $end = $signOn->copy()->addMonths(9)->subDay();

        $vessel = Vessel::firstOrCreate(['imo_number' => '9612345'], [
            'name' => 'MV Nusa Indah (Contoh)', 'call_sign' => 'YBEX',
            'vessel_type_id' => $type->id, 'principal_id' => $principal->id,
            'flag_country_id' => $country->id, 'gt' => 32500, 'dwt' => 56000,
            'year_built' => 2014, 'status' => 'active',
        ]);
        ManningScale::firstOrCreate(['vessel_id' => $vessel->id, 'rank_id' => $rank->id], [
            'required_count' => 1,
        ]);
        $wages = ['currency_id' => $currency->id, 'basic_wage' => 10000000,
            'fixed_overtime' => 3000000, 'leave_pay' => 1500000, 'other_allowance' => 500000];
        WageScale::firstOrCreate(['rank_id' => $rank->id, 'principal_id' => $principal->id,
            'vessel_type_id' => $type->id], $wages + ['effective_date' => $signOn, 'is_active' => true]);

        $crew = Crew::firstOrCreate(['crew_no' => 'HPO-00001'], [
            'full_name' => 'Budi Pelaut (Contoh)', 'gender' => 'male', 'birth_place' => 'Jakarta',
            'birth_date' => '1995-01-15', 'nationality_id' => $country->id, 'rank_id' => $rank->id,
            'marital_status' => 'married', 'address' => 'Alamat contoh, Jakarta', 'city' => 'Jakarta',
            'phone' => '081200000001', 'email' => 'crew@example.com', 'status' => 'onboard',
            'joined_at' => $signOn, 'notes' => 'Data contoh untuk pengenalan aplikasi.',
        ]);
        CrewFamily::firstOrCreate(['crew_id' => $crew->id, 'name' => 'Siti (Contoh)'], [
            'relationship' => 'spouse', 'phone' => '081200000002', 'is_next_of_kin' => true,
        ]);
        CrewBankAccount::firstOrCreate(['crew_id' => $crew->id, 'account_number' => '0000000001'], [
            'bank_id' => $bank->id, 'currency_id' => $currency->id, 'account_name' => $crew->full_name,
            'branch' => 'Jakarta', 'is_primary' => true,
        ]);
        CrewDocument::firstOrCreate(['crew_id' => $crew->id, 'number' => 'CONTOH-PASPOR-001'], [
            'document_type_id' => $documentType->id, 'issue_place' => 'Jakarta',
            'issue_date' => $signOn->copy()->subYear(), 'expiry_date' => $signOn->copy()->addYears(4),
        ]);
        $certificate = CrewCertificate::firstOrCreate(['crew_id' => $crew->id, 'number' => 'CONTOH-BST-001'], [
            'certificate_type_id' => $certificateType->id, 'issuer' => 'Training Center (Contoh)',
            'issue_date' => $signOn->copy()->subMonths(2), 'expiry_date' => $signOn->copy()->addYears(4),
        ]);
        CrewMedical::firstOrCreate(['crew_id' => $crew->id, 'certificate_number' => 'CONTOH-MCU-001'], [
            'vendor_id' => $clinic->id, 'exam_date' => $signOn->copy()->subWeek(),
            'expiry_date' => $signOn->copy()->addYear(), 'result' => 'fit',
        ]);
        Applicant::firstOrCreate(['email' => 'applicant@example.com'], [
            'full_name' => 'Andi Pelamar (Contoh)', 'phone' => '081200000003',
            'applied_rank_id' => $rank->id, 'nationality_id' => $country->id,
            'experience_summary' => 'Contoh pelamar dengan pengalaman kapal curah.',
            'applied_at' => today(), 'status' => 'new',
        ]);

        $assignment = Assignment::firstOrCreate(['assignment_no' => 'ASN-CONTOH-001'], [
            'crew_id' => $crew->id, 'vessel_id' => $vessel->id, 'rank_id' => $rank->id,
            'planned_sign_on' => $signOn, 'planned_sign_off' => $end, 'sign_on_date' => $signOn,
            'sign_on_port_id' => $port->id, 'status' => 'onboard', 'created_by' => $admin->id,
            'approved_by' => $admin->id, 'approved_at' => $signOn,
            'notes' => 'Penempatan contoh; dokumen tetap perlu diperiksa sebelum digunakan untuk operasi nyata.',
        ]);
        Contract::firstOrCreate(['assignment_id' => $assignment->id], $wages + [
            'contract_no' => 'PKL-CONTOH-001', 'crew_id' => $crew->id,
            'duration_months' => 9, 'start_date' => $signOn, 'end_date' => $end,
        ]);
        SeaServiceRecord::firstOrCreate(['crew_id' => $crew->id, 'vessel_name' => 'MV Pengalaman (Contoh)'], [
            'source' => 'external', 'vessel_type_id' => $type->id, 'rank_id' => $rank->id,
            'company_name' => 'Perusahaan Contoh', 'flag' => 'Indonesia',
            'sign_on_date' => $signOn->copy()->subYear(), 'sign_off_date' => $signOn->copy()->subMonths(3),
            'sign_off_reason' => 'Kontrak selesai',
        ]);
        $scores = array_fill_keys(Options::keys('appraisal_aspects'), 4);
        Appraisal::firstOrCreate(['crew_id' => $crew->id, 'appraiser_name' => 'Kapten (Contoh)'], [
            'appraiser_rank' => 'master', 'appraisal_date' => $signOn->copy()->subMonths(3),
            'scores' => $scores, 'average_score' => 4, 'rehire_recommended' => true,
            'strengths' => 'Disiplin dan bertanggung jawab.', 'remarks' => 'Contoh penilaian masa layar sebelumnya.',
        ]);
        // Riwayat sudah dicabut agar satu-satunya crew tetap dapat digunakan.
        Blacklist::firstOrCreate(['crew_id' => $crew->id, 'reason' => 'Contoh riwayat blacklist yang sudah dicabut.'], [
            'blacklisted_at' => $signOn->copy()->subMonths(2), 'blacklisted_by' => $admin->id,
            'previous_status' => 'standby', 'lifted_at' => $signOn->copy()->subMonth(),
            'lifted_by' => $admin->id, 'lift_reason' => 'Contoh pencabutan setelah evaluasi.',
        ]);

        $course = TrainingCourse::firstOrCreate(['code' => 'BST-01'], [
            'name' => 'Basic Safety Training (Contoh)', 'duration_days' => 5,
            'certificate_type_id' => $certificateType->id, 'is_active' => true,
        ]);
        $schedule = TrainingSchedule::firstOrCreate(['training_course_id' => $course->id], [
            'start_date' => $signOn->copy()->subMonths(2)->subDays(4),
            'end_date' => $signOn->copy()->subMonths(2), 'location' => 'Jakarta',
            'quota' => 1, 'status' => 'completed',
        ]);
        TrainingParticipant::firstOrCreate(['training_schedule_id' => $schedule->id, 'crew_id' => $crew->id], [
            'result' => 'passed', 'score' => 85, 'crew_certificate_id' => $certificate->id,
            'certificate_number' => $certificate->number,
        ]);

        $travelDate = $signOn->copy()->subDay();
        $travel = TravelRequest::firstOrCreate(['request_no' => 'TRV-CONTOH-001'], [
            'crew_id' => $crew->id, 'assignment_id' => $assignment->id, 'purpose' => 'join',
            'origin' => 'Surabaya', 'destination' => 'Jakarta', 'travel_date' => $travelDate,
            'status' => 'completed', 'created_by' => $admin->id,
        ]);
        TravelTicket::firstOrCreate(['travel_request_id' => $travel->id], [
            'transport_type' => 'flight', 'carrier' => 'Maskapai Contoh', 'flight_number' => 'EX001',
            'booking_code' => 'EX0001', 'departure_place' => 'Surabaya', 'arrival_place' => 'Jakarta',
            'departure_at' => $travelDate->copy()->setTime(8, 0),
            'arrival_at' => $travelDate->copy()->setTime(9, 30), 'currency_id' => $currency->id, 'price' => 1000000,
        ]);
        TravelHotel::firstOrCreate(['travel_request_id' => $travel->id], [
            'hotel_name' => 'Hotel Pelabuhan (Contoh)', 'check_in' => $travelDate, 'check_out' => $signOn,
            'currency_id' => $currency->id, 'cost' => 500000,
        ]);
        TravelVisa::firstOrCreate(['visa_number' => 'CONTOH-VISA-001'], [
            'crew_id' => $crew->id, 'country_id' => $country->id, 'visa_type' => 'Contoh',
            'issue_date' => $signOn->copy()->subMonth(), 'expiry_date' => $signOn->copy()->addYear(),
            'currency_id' => $currency->id, 'cost' => 0,
        ]);

        Allotment::firstOrCreate(['crew_id' => $crew->id, 'account_number' => '0000000002'], [
            'recipient_name' => 'Siti (Contoh)', 'relationship' => 'Istri', 'bank_id' => $bank->id,
            'account_name' => 'Siti (Contoh)', 'type' => 'fixed', 'value' => 3000000, 'is_active' => true,
        ]);
        CashAdvance::firstOrCreate(['advance_no' => 'ADV-CONTOH-001'], [
            'crew_id' => $crew->id, 'advance_date' => $signOn, 'currency_id' => $currency->id,
            'amount' => 500000, 'reason' => 'Contoh kasbon kebutuhan keluarga', 'status' => 'unpaid',
        ]);
        // Ambil periode contoh yang sama walau seeder diulang pada bulan berikutnya.
        $period = PayrollPeriod::where('notes', 'Periode payroll contoh')->first();
        if (! $period) {
            $period = PayrollPeriod::firstOrCreate(['year' => $signOn->year, 'month' => $signOn->month], [
                'status' => 'draft', 'notes' => 'Periode payroll contoh',
            ]);
            if ($period->wasRecentlyCreated) {
                app(PayrollService::class)->generate($period);
                $period->update(['generated_by' => $admin->id]);
            }
        }
    }
}
