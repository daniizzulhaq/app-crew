<?php

namespace Tests\Fixtures\Seeders;

use App\Models\Allotment;
use App\Models\Applicant;
use App\Models\Appraisal;
use App\Models\Assignment;
use App\Models\Bank;
use App\Models\Blacklist;
use App\Models\CashAdvance;
use App\Models\CertificateMatrix;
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
use App\Models\User;
use App\Models\Vendor;
use App\Models\Vessel;
use App\Models\VesselType;
use App\Models\WageScale;
use App\Services\EligibilityService;
use App\Services\PayrollService;
use App\Support\Options;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Data contoh untuk mencoba seluruh modul.
 * Jalankan: php artisan db:seed --class=DemoDataSeeder   (sudah termasuk di DatabaseSeeder)
 */
class DemoDataSeeder extends Seeder
{
    protected $faker;

    protected Collection $ranks;

    protected Collection $certTypes;

    protected Collection $docTypes;

    protected array $ports;

    protected int $usd;

    protected int $idr;

    /** Manning scale standar per jenis kapal. */
    protected const MANNING = [
        'BC' => ['MST' => 1, 'C/O' => 1, '2/O' => 1, '3/O' => 1, 'BSN' => 1, 'AB' => 3, 'OS' => 1, 'C/E' => 1, '2/E' => 1, '3/E' => 1, '4/E' => 1, 'FTR' => 1, 'OLR' => 2, 'WPR' => 1, 'CCK' => 1, 'MSM' => 1],
        'OT' => ['MST' => 1, 'C/O' => 1, '2/O' => 1, '3/O' => 1, 'BSN' => 1, 'AB' => 3, 'OS' => 1, 'C/E' => 1, '2/E' => 1, '3/E' => 1, '4/E' => 1, 'ETO' => 1, 'FTR' => 1, 'OLR' => 2, 'CCK' => 1, 'MSM' => 1],
        'CT' => ['MST' => 1, 'C/O' => 1, '2/O' => 1, '3/O' => 1, 'BSN' => 1, 'AB' => 3, 'C/E' => 1, '2/E' => 1, '3/E' => 1, 'ETO' => 1, 'OLR' => 2, 'CCK' => 1, 'MSM' => 1],
        'CV' => ['MST' => 1, 'C/O' => 1, '2/O' => 1, '3/O' => 1, 'BSN' => 1, 'AB' => 3, 'C/E' => 1, '2/E' => 1, '3/E' => 1, 'ETO' => 1, 'FTR' => 1, 'OLR' => 2, 'CCK' => 1, 'MSM' => 1],
        'TUG' => ['MST' => 1, 'C/O' => 1, 'AB' => 2, 'C/E' => 1, '2/E' => 1, 'OLR' => 1, 'CCK' => 1],
        'OSV' => ['MST' => 1, 'C/O' => 1, '2/O' => 1, 'AB' => 2, 'C/E' => 1, '2/E' => 1, 'ETO' => 1, 'OLR' => 2, 'CCK' => 1],
    ];

    /** Gaji pokok USD per rank (umum). */
    protected const WAGES = [
        'MST' => 8500, 'C/O' => 6200, '2/O' => 3400, '3/O' => 2800, 'BSN' => 1500, 'AB' => 1150, 'OS' => 850, 'D/C' => 500,
        'C/E' => 8200, '2/E' => 6000, '3/E' => 3300, '4/E' => 2700, 'ETO' => 3600, 'FTR' => 1400, 'OLR' => 1100, 'WPR' => 850, 'E/C' => 500,
        'CCK' => 1350, 'MSM' => 850,
    ];

    public function run(): void
    {
        $this->faker = Faker::create('id_ID');
        $this->faker->seed(2026);
        mt_srand(2026);

        $this->ranks = Rank::all()->keyBy('code');
        $this->certTypes = CertificateType::all()->keyBy('id');
        $this->docTypes = DocumentType::all()->keyBy('code');
        $this->ports = Port::pluck('id', 'code')->all();
        $this->usd = Currency::where('code', 'USD')->value('id');
        $this->idr = Currency::where('code', 'IDR')->value('id');

        $vessels = $this->seedVessels();
        $this->seedWageScales();
        $this->seedCrewsAndAssignments($vessels);
        $this->seedApplicants();
        $this->seedTraining();
        $this->seedTravel();
        $this->seedPayroll();
        $this->seedAppraisalsAndBlacklist();
    }

    // ------------------------------------------------------------------
    protected function seedVessels(): Collection
    {
        $vt = VesselType::pluck('id', 'code');
        $pr = Principal::pluck('id', 'code');
        $flag = Country::pluck('id', 'code');

        $list = [
            ['MV Nusa Indah', '9612345', 'BC', 'PBS', 'PA', 32500, 56000, 2014],
            ['MV Bintang Timur', '9623456', 'BC', 'PBS', 'SG', 28700, 50100, 2012],
            ['MT Sinar Pertiwi', '9634567', 'OT', 'NTL', 'ID', 29800, 47000, 2016],
            ['MT Cahaya Kimia', '9645678', 'CT', 'NTL', 'ID', 11200, 17500, 2018],
            ['MV Samudra Express', '9656789', 'CV', 'OCS', 'HK', 26000, 34000, 2015],
            ['TB Perkasa 01', '9667890', 'TUG', 'MOS', 'MY', 480, 350, 2019],
            ['AHTS Marina Star', '9678901', 'OSV', 'MOS', 'MY', 2400, 2600, 2017],
        ];

        $vessels = collect();
        foreach ($list as [$name, $imo, $type, $principal, $f, $gt, $dwt, $year]) {
            $vessel = Vessel::updateOrCreate(['imo_number' => $imo], [
                'name' => $name, 'call_sign' => strtoupper(substr(str_replace(' ', '', $name), 2, 4)).rand(1, 9),
                'vessel_type_id' => $vt[$type], 'principal_id' => $pr[$principal], 'flag_country_id' => $flag[$f],
                'gt' => $gt, 'dwt' => $dwt, 'year_built' => $year, 'status' => 'active',
            ]);
            foreach (self::MANNING[$type] as $rank => $count) {
                ManningScale::updateOrCreate(['vessel_id' => $vessel->id, 'rank_id' => $this->ranks[$rank]->id], ['required_count' => $count]);
            }
            $vessel->type_code = $type;
            $vessels->push($vessel);
        }

        return $vessels;
    }

    protected function seedWageScales(): void
    {
        $start = today()->startOfYear()->subYear();
        foreach (self::WAGES as $code => $basic) {
            WageScale::updateOrCreate(
                ['rank_id' => $this->ranks[$code]->id, 'principal_id' => null, 'vessel_type_id' => null, 'effective_date' => $start],
                $this->wageParts($basic) + ['currency_id' => $this->usd, 'is_active' => true]
            );
        }

        // Skala khusus tanker (lebih tinggi 10%) untuk principal NTL
        $ntl = Principal::where('code', 'NTL')->value('id');
        foreach (VesselType::whereIn('code', ['OT', 'CT'])->pluck('id') as $vtId) {
            foreach (self::WAGES as $code => $basic) {
                WageScale::updateOrCreate(
                    ['rank_id' => $this->ranks[$code]->id, 'principal_id' => $ntl, 'vessel_type_id' => $vtId, 'effective_date' => $start],
                    $this->wageParts($basic * 1.1) + ['currency_id' => $this->usd, 'is_active' => true]
                );
            }
        }
    }

    protected function wageParts(float $basic): array
    {
        $basic = round($basic / 10) * 10;

        return [
            'basic_wage' => $basic,
            'fixed_overtime' => round($basic * 0.30 / 10) * 10,
            'leave_pay' => round($basic * 0.15 / 10) * 10,
            'other_allowance' => $basic >= 2500 ? 250 : 100,
        ];
    }

    // ------------------------------------------------------------------
    protected function seedCrewsAndAssignments(Collection $vessels): void
    {
        $vtByCode = VesselType::pluck('id', 'code');
        $portIds = array_values($this->ports);
        $slot = 0;

        // 1) Crew ONBOARD sesuai manning scale (beberapa posisi sengaja dikosongkan)
        foreach ($vessels as $vessel) {
            foreach (self::MANNING[$vessel->type_code] as $rankCode => $count) {
                for ($i = 0; $i < $count; $i++) {
                    $slot++;
                    if ($slot % 17 === 0) {
                        continue; // posisi kosong untuk contoh "vacancy"
                    }
                    $crew = $this->makeCrew($rankCode, $vtByCode[$vessel->type_code]);

                    // Variasi masa onboard: sebagian kontrak berakhir dalam 30/60 hari
                    $monthsAgo = [8, 7, 6, 5, 4, 3, 2, 1][$slot % 8];
                    $signOn = today()->subMonths($monthsAgo)->subDays($slot % 20);
                    $duration = $this->ranks[$rankCode]->is_officer ? 6 : 9;

                    $a = $this->assignment($crew, $vessel, $rankCode, $signOn, $duration, 'onboard', $portIds[$slot % count($portIds)]);
                    $crew->update(['status' => 'onboard']);
                    $this->contract($a, $duration);
                    $this->pastService($crew, $rankCode, $vessels, $vtByCode, $signOn);
                }
            }
        }

        // 2) Crew STANDBY (pool pengganti) — sebagian dengan kekurangan dokumen untuk contoh "hampir lolos"
        $standbyRanks = ['MST', 'C/O', '2/O', '3/O', 'BSN', 'AB', 'AB', 'OS', 'C/E', '2/E', '3/E', '4/E', 'ETO', 'FTR', 'OLR', 'OLR', 'WPR', 'CCK', 'MSM', 'AB', 'OLR', '2/O', '3/E', 'C/O', 'C/E'];
        foreach ($standbyRanks as $i => $rankCode) {
            $vtCode = array_keys(self::MANNING)[$i % 4];
            $crew = $this->makeCrew($rankCode, $vtByCode[$vtCode], defect: $i % 5 === 0);
            $lastSignOff = today()->subMonths(1 + $i % 4)->subDays($i);
            $this->pastService($crew, $rankCode, $vessels, $vtByCode, $lastSignOff, internal: true);
        }

        // 3) Crew cuti & nonaktif
        foreach (['AB' => 'leave', 'OLR' => 'leave', '3/O' => 'inactive'] as $rankCode => $status) {
            $this->makeCrew($rankCode, $vtByCode['BC'])->update(['status' => $status]);
        }

        // 4) Penempatan relief: Diajukan & Disetujui untuk kontrak yang segera berakhir
        $ending = Assignment::with(['contract', 'vessel'])->where('status', 'onboard')->get()
            ->sortBy(fn ($a) => $a->end_date)->take(6)->values();
        $manager = User::where('email', 'manager@crewing.test')->first();
        $crewingUser = User::where('email', 'crewing@crewing.test')->first();

        foreach ($ending as $idx => $onboard) {
            $candidate = Crew::standby()->where('rank_id', $onboard->rank_id)->whereDoesntHave('assignments', fn ($q) => $q->active())->first();
            if (! $candidate) {
                continue;
            }
            $signOn = $onboard->end_date->copy()->max(today()->addDays(7));
            $status = $idx < 3 ? 'approved' : 'proposed';
            $relief = Assignment::create([
                'crew_id' => $candidate->id, 'vessel_id' => $onboard->vessel_id, 'rank_id' => $onboard->rank_id,
                'planned_sign_on' => $signOn, 'planned_sign_off' => $signOn->copy()->addMonths(9),
                'relief_for_id' => $onboard->id, 'status' => $status, 'created_by' => $crewingUser?->id,
                'approved_by' => $status === 'approved' ? $manager?->id : null, 'approved_at' => $status === 'approved' ? now()->subDays(2) : null,
                'eligibility_snapshot' => app(EligibilityService::class)->check($candidate, $onboard->rank_id, $onboard->vessel->vessel_type_id, $signOn, $signOn->copy()->addMonths(9)),
            ]);
            if ($status === 'approved') {
                $this->contract($relief, 9);
            }
        }
    }

    /** Buat crew + dokumen, sertifikat sesuai matrix, medical, keluarga, rekening. */
    protected function makeCrew(string $rankCode, int $vesselTypeId, bool $defect = false): Crew
    {
        $f = $this->faker;
        $gender = $rankCode === 'MSM' && mt_rand(0, 3) === 0 ? 'female' : 'male';
        $rank = $this->ranks[$rankCode];
        $ageMin = $rank->is_officer ? 27 : 21;
        $first = $gender === 'male' ? $f->firstNameMale() : $f->firstNameFemale();
        $name = $first.' '.$f->lastName();

        $crew = Crew::create([
            'full_name' => $name, 'gender' => $gender, 'birth_place' => $f->city(), 'birth_date' => today()->subYears(mt_rand($ageMin, 55))->subDays(mt_rand(0, 360)),
            'nationality_id' => Country::where('code', 'ID')->value('id'), 'religion' => ['Islam', 'Islam', 'Islam', 'Kristen', 'Katolik', 'Hindu'][mt_rand(0, 5)],
            'marital_status' => ['single', 'married', 'married'][mt_rand(0, 2)], 'id_card_number' => (string) mt_rand(3171000000000000, 3579999999999999),
            'address' => $f->streetAddress(), 'city' => $f->city(), 'phone' => '08'.mt_rand(1100000000, 1399999999),
            'email' => strtolower(str_replace(' ', '.', $name)).mt_rand(1, 99).'@mail.example',
            'rank_id' => $rank->id, 'status' => 'standby', 'height_cm' => mt_rand(160, 185), 'weight_kg' => mt_rand(55, 90),
            'boiler_suit_size' => ['M', 'L', 'XL', 'XXL'][mt_rand(0, 3)], 'shoe_size' => (string) mt_rand(39, 44),
            'joined_at' => today()->subYears(mt_rand(1, 8)),
        ]);

        // Variasi kedaluwarsa: sebagian expired / <=30 / <=90 hari
        $roll = $crew->id % 12;
        $exp = function (int $defaultMonths) use ($roll) {
            return match ($roll) {
                1 => today()->addDays(mt_rand(5, 28)),     // oranye
                2 => today()->addDays(mt_rand(40, 85)),    // kuning
                3 => today()->subDays(mt_rand(3, 40)),     // merah
                default => today()->addMonths($defaultMonths + mt_rand(0, 24)),
            };
        };

        // Dokumen
        CrewDocument::create(['crew_id' => $crew->id, 'document_type_id' => $this->docTypes['PASPOR']->id, 'number' => 'X'.mt_rand(1000000, 9999999),
            'issue_place' => 'Jakarta', 'issue_date' => today()->subYears(2), 'expiry_date' => $roll === 4 ? today()->addDays(20) : today()->addYears(3)->addDays(mt_rand(0, 300))]);
        CrewDocument::create(['crew_id' => $crew->id, 'document_type_id' => $this->docTypes['BKPELAUT']->id, 'number' => 'F'.mt_rand(100000, 999999),
            'issue_place' => 'Tanjung Priok', 'issue_date' => today()->subYears(1), 'expiry_date' => $exp(18)]);
        if (! $defect) {
            CrewDocument::create(['crew_id' => $crew->id, 'document_type_id' => $this->docTypes['KODEPELAUT']->id, 'number' => '62'.mt_rand(10000000, 99999999), 'issue_place' => 'Jakarta']);
        }
        CrewDocument::create(['crew_id' => $crew->id, 'document_type_id' => $this->docTypes['KTP']->id, 'number' => $crew->id_card_number]);

        // Sertifikat sesuai matrix (semua jenis kapal untuk rank ini)
        $required = CertificateMatrix::where('rank_id', $rank->id)->pluck('certificate_type_id')->unique();
        foreach ($required as $i => $certId) {
            if ($defect && $i === 1) {
                continue; // satu sertifikat wajib hilang
            }
            $type = $this->certTypes[$certId];
            $issue = today()->subMonths(mt_rand(6, 36));
            CrewCertificate::create([
                'crew_id' => $crew->id, 'certificate_type_id' => $certId, 'number' => $type->code.'/'.mt_rand(100000, 999999),
                'issuer' => $type->category === 'coc' ? 'Ditjen Perhubungan Laut' : 'Maritime Training Center Jakarta',
                'issue_date' => $issue, 'expiry_date' => $type->has_expiry ? ($i === 0 ? $exp(20) : $issue->copy()->addMonths(60)) : null,
            ]);
        }

        // Medical
        $clinic = Vendor::where('type', 'medical_clinic')->inRandomOrder()->value('id');
        $examDate = today()->subMonths(mt_rand(1, 10));
        CrewMedical::create([
            'crew_id' => $crew->id, 'vendor_id' => $clinic, 'certificate_number' => 'MCU/'.mt_rand(10000, 99999), 'exam_date' => $examDate,
            'expiry_date' => $roll === 5 ? today()->addDays(mt_rand(10, 25)) : $examDate->copy()->addYears(2), 'result' => 'fit',
        ]);

        // Keluarga & rekening
        $nokName = $this->faker->firstNameFemale().' '.$this->faker->lastName();
        CrewFamily::create(['crew_id' => $crew->id, 'name' => $crew->marital_status === 'married' ? $nokName : $this->faker->name(),
            'relationship' => $crew->marital_status === 'married' ? 'spouse' : 'mother', 'phone' => '08'.mt_rand(1100000000, 1399999999),
            'address' => $crew->address, 'is_next_of_kin' => true]);
        CrewBankAccount::create(['crew_id' => $crew->id, 'bank_id' => Bank::inRandomOrder()->value('id'), 'currency_id' => $this->idr,
            'account_number' => (string) mt_rand(1000000000, 9999999999), 'account_name' => $crew->full_name, 'is_primary' => true]);

        return $crew;
    }

    protected function assignment(Crew $crew, Vessel $vessel, string $rankCode, Carbon $signOn, int $months, string $status, int $portId): Assignment
    {
        return Assignment::create([
            'crew_id' => $crew->id, 'vessel_id' => $vessel->id, 'rank_id' => $this->ranks[$rankCode]->id,
            'planned_sign_on' => $signOn, 'planned_sign_off' => $signOn->copy()->addMonths($months),
            'status' => $status, 'sign_on_date' => $signOn, 'sign_on_port_id' => $portId,
            'approved_at' => $signOn->copy()->subDays(10), 'approved_by' => User::where('email', 'manager@crewing.test')->value('id'),
            'eligibility_snapshot' => ['eligible' => true, 'issues' => [], 'required_certificates' => [], 'checked_at' => $signOn->copy()->subDays(12)->toDateTimeString()],
        ]);
    }

    protected function contract(Assignment $a, int $months): Contract
    {
        $vessel = $a->vessel;
        $w = WageScale::findFor($a->rank_id, $vessel->principal_id, $vessel->vessel_type_id, $a->planned_sign_on);
        $start = $a->sign_on_date ?? $a->planned_sign_on;

        return Contract::create([
            'assignment_id' => $a->id, 'crew_id' => $a->crew_id, 'contract_no' => Contract::nextNumber(), 'duration_months' => $months,
            'start_date' => $start, 'end_date' => $start->copy()->addMonths($months)->subDay(), 'currency_id' => $w->currency_id,
            'basic_wage' => $w->basic_wage, 'fixed_overtime' => $w->fixed_overtime, 'leave_pay' => $w->leave_pay, 'other_allowance' => $w->other_allowance,
        ]);
    }

    /** Riwayat berlayar: eksternal + (opsional) satu penempatan internal yang sudah selesai. */
    protected function pastService(Crew $crew, string $rankCode, Collection $vessels, $vtByCode, Carbon $before, bool $internal = false): void
    {
        $companies = ['PT Pelayaran Nasional Bahari', 'PT Samudera Lintas Nusa', 'Global Marine Pte Ltd', 'PT Armada Jaya Lines'];
        $cursor = $before->copy()->subMonths(mt_rand(2, 4));

        if ($internal) {
            $vessel = $vessels[$crew->id % $vessels->count()];
            $signOff = $before->copy();
            $signOn = $signOff->copy()->subMonths(8);
            $a = $this->assignment($crew, $vessel, $rankCode, $signOn, 8, 'completed', $this->ports['IDTPP']);
            $a->update(['sign_off_date' => $signOff, 'sign_off_port_id' => $this->ports['SGSIN'], 'sign_off_reason' => 'contract_end']);
            $this->contract($a, 8);
            SeaServiceRecord::create([
                'crew_id' => $crew->id, 'assignment_id' => $a->id, 'source' => 'internal', 'vessel_name' => $vessel->name,
                'vessel_type_id' => $vessel->vessel_type_id, 'company_name' => $vessel->principal->name, 'gt' => $vessel->gt,
                'rank_id' => $this->ranks[$rankCode]->id, 'sign_on_date' => $signOn, 'sign_off_date' => $signOff,
                'sign_off_reason' => Options::label('sign_off_reason', 'contract_end'),
            ]);
            $cursor = $signOn->copy()->subMonths(3);
        }

        for ($i = 0; $i < mt_rand(1, 3); $i++) {
            $off = $cursor->copy();
            $on = $off->copy()->subMonths(mt_rand(6, 10));
            SeaServiceRecord::create([
                'crew_id' => $crew->id, 'source' => 'external', 'vessel_name' => ['MV ', 'MT ', 'KM '][mt_rand(0, 2)].$this->faker->lastName().' '.['Jaya', 'Abadi', 'Mulia', 'Sentosa'][mt_rand(0, 3)],
                'vessel_type_id' => $vtByCode->random(), 'company_name' => $companies[mt_rand(0, 3)], 'flag' => 'Indonesia',
                'gt' => mt_rand(3000, 40000), 'rank_id' => $this->ranks[$rankCode]->id, 'sign_on_date' => $on, 'sign_off_date' => $off,
                'sign_off_reason' => 'Kontrak selesai',
            ]);
            $cursor = $on->copy()->subMonths(mt_rand(2, 5));
        }
    }

    // ------------------------------------------------------------------
    protected function seedApplicants(): void
    {
        $statuses = ['new', 'new', 'selection', 'selection', 'interview', 'interview', 'accepted', 'rejected', 'new', 'selection'];
        $ranks = ['AB', 'OS', '3/O', 'OLR', '4/E', 'CCK', 'AB', 'WPR', 'D/C', 'E/C'];
        foreach ($statuses as $i => $status) {
            $name = $this->faker->firstNameMale().' '.$this->faker->lastName();
            Applicant::create([
                'full_name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).'@mail.example', 'phone' => '08'.mt_rand(1100000000, 1399999999),
                'birth_date' => today()->subYears(mt_rand(20, 35)), 'birth_place' => $this->faker->city(), 'applied_rank_id' => $this->ranks[$ranks[$i]]->id,
                'nationality_id' => Country::where('code', 'ID')->value('id'), 'address' => $this->faker->address(),
                'experience_summary' => 'Pengalaman '.mt_rand(1, 6).' tahun di kapal '.['bulk carrier', 'tanker', 'container', 'tug boat'][mt_rand(0, 3)].'.',
                'applied_at' => today()->subDays(mt_rand(1, 60)), 'status' => $status,
                'interview_at' => $status === 'interview' ? now()->addDays(mt_rand(1, 7))->setTime(10, 0) : null,
            ]);
        }
    }

    protected function seedTraining(): void
    {
        $center = Vendor::where('type', 'training_center')->value('id');
        $ct = CertificateType::pluck('id', 'code');

        $courses = [];
        foreach ([['BST-01', 'Basic Safety Training', 5, 'BST'], ['AFF-01', 'Advanced Fire Fighting', 4, 'AFF'],
            ['ECDIS-01', 'ECDIS Generic Course', 5, 'ECDIS'], ['BOCT-01', 'Basic Oil & Chemical Tanker', 6, 'BOCT'],
            ['SAFE-01', 'Refreshment Safety Culture', 1, null]] as [$code, $name, $days, $cert]) {
            $courses[$code] = TrainingCourse::create(['code' => $code, 'name' => $name, 'vendor_id' => $center, 'duration_days' => $days,
                'certificate_type_id' => $cert ? $ct[$cert] : null, 'is_active' => true]);
        }

        $standby = Crew::standby()->get();

        // Jadwal selesai, peserta lulus + sertifikat digenerate
        $done = TrainingSchedule::create(['training_course_id' => $courses['AFF-01']->id, 'start_date' => today()->subDays(40), 'end_date' => today()->subDays(37),
            'location' => 'Jakarta', 'quota' => 10, 'status' => 'completed']);
        foreach ($standby->take(4) as $i => $crew) {
            $p = TrainingParticipant::create(['training_schedule_id' => $done->id, 'crew_id' => $crew->id, 'result' => $i === 3 ? 'failed' : 'passed', 'score' => $i === 3 ? 55 : mt_rand(75, 95)]);
            if ($p->result === 'passed') {
                $cert = CrewCertificate::create(['crew_id' => $crew->id, 'certificate_type_id' => $ct['AFF'], 'number' => 'AFF/'.today()->year.'/'.str_pad((string) $p->id, 4, '0', STR_PAD_LEFT),
                    'issuer' => 'Maritime Training Center Jakarta', 'issue_date' => $done->end_date, 'expiry_date' => $done->end_date->copy()->addMonths(60)->subDay(),
                    'notes' => 'Diterbitkan dari training Advanced Fire Fighting']);
                $p->update(['crew_certificate_id' => $cert->id, 'certificate_number' => $cert->number]);
            }
        }

        // Jadwal selesai, sudah lulus tapi sertifikat belum dibuat (untuk mencoba tombol "Buat Sertifikat")
        $done2 = TrainingSchedule::create(['training_course_id' => $courses['BOCT-01']->id, 'start_date' => today()->subDays(12), 'end_date' => today()->subDays(7),
            'location' => 'Semarang', 'quota' => 8, 'status' => 'completed']);
        foreach ($standby->slice(4, 3) as $crew) {
            TrainingParticipant::create(['training_schedule_id' => $done2->id, 'crew_id' => $crew->id, 'result' => 'passed', 'score' => mt_rand(78, 92)]);
        }

        // Jadwal mendatang
        $upcoming = TrainingSchedule::create(['training_course_id' => $courses['ECDIS-01']->id, 'start_date' => today()->addDays(10), 'end_date' => today()->addDays(14),
            'location' => 'Jakarta', 'quota' => 12, 'status' => 'planned']);
        foreach ($standby->filter(fn ($c) => in_array($c->rank->code, ['2/O', '3/O', 'C/O', 'MST']))->take(4) as $crew) {
            TrainingParticipant::create(['training_schedule_id' => $upcoming->id, 'crew_id' => $crew->id, 'result' => 'pending']);
        }
        TrainingSchedule::create(['training_course_id' => $courses['BST-01']->id, 'start_date' => today()->addDays(21), 'end_date' => today()->addDays(25),
            'location' => 'Jakarta', 'quota' => 20, 'status' => 'planned']);
    }

    protected function seedTravel(): void
    {
        $agent = Vendor::where('type', 'travel_agent')->value('id');
        $hotel = Vendor::where('type', 'hotel')->first();
        $travelUser = User::where('email', 'travel@crewing.test')->value('id');

        // Join kapal untuk penempatan yang sudah disetujui
        foreach (Assignment::with(['crew', 'vessel'])->where('status', 'approved')->get() as $i => $a) {
            $tr = TravelRequest::create([
                'crew_id' => $a->crew_id, 'assignment_id' => $a->id, 'purpose' => 'join', 'origin' => 'Jakarta (CGK)',
                'destination' => ['Singapore (SIN)', 'Balikpapan (BPN)', 'Batam (BTH)'][$i % 3], 'travel_date' => $a->planned_sign_on->copy()->subDay(),
                'status' => $i === 0 ? 'submitted' : 'booked', 'created_by' => $travelUser,
            ]);
            if ($i > 0) {
                TravelTicket::create([
                    'travel_request_id' => $tr->id, 'vendor_id' => $agent, 'transport_type' => 'flight', 'carrier' => ['Garuda Indonesia', 'Batik Air', 'Citilink'][$i % 3],
                    'flight_number' => ['GA', 'ID', 'QG'][$i % 3].mt_rand(100, 999), 'booking_code' => strtoupper(substr(md5((string) $tr->id), 0, 6)),
                    'departure_place' => $tr->origin, 'arrival_place' => $tr->destination, 'departure_at' => $tr->travel_date->copy()->setTime(7, 30),
                    'arrival_at' => $tr->travel_date->copy()->setTime(10, 15), 'currency_id' => $this->idr, 'price' => mt_rand(12, 35) * 100000,
                ]);
                TravelHotel::create([
                    'travel_request_id' => $tr->id, 'vendor_id' => $hotel?->id, 'hotel_name' => $hotel?->name ?? 'Hotel Pelabuhan',
                    'check_in' => $tr->travel_date, 'check_out' => $tr->travel_date->copy()->addDay(), 'currency_id' => $this->idr, 'cost' => 850000,
                ]);
            }
        }

        // Riwayat: pulang (sign off) yang sudah selesai
        foreach (Assignment::with('crew')->where('status', 'completed')->latest('sign_off_date')->take(8)->get() as $a) {
            $tr = TravelRequest::create([
                'crew_id' => $a->crew_id, 'assignment_id' => $a->id, 'purpose' => 'sign_off', 'origin' => 'Singapore (SIN)',
                'destination' => ($a->crew->city ?: 'Jakarta').' (CGK)', 'travel_date' => $a->sign_off_date, 'status' => 'completed', 'created_by' => $travelUser,
            ]);
            TravelTicket::create([
                'travel_request_id' => $tr->id, 'vendor_id' => $agent, 'transport_type' => 'flight', 'carrier' => 'Garuda Indonesia',
                'flight_number' => 'GA'.mt_rand(820, 839), 'booking_code' => strtoupper(substr(md5('x'.$tr->id), 0, 6)),
                'departure_place' => $tr->origin, 'arrival_place' => $tr->destination, 'departure_at' => $tr->travel_date->copy()->setTime(14, 0),
                'arrival_at' => $tr->travel_date->copy()->setTime(15, 45), 'currency_id' => $this->usd, 'price' => mt_rand(150, 320),
            ]);
        }

        // Sign off mendatang belum dipesan
        foreach (Assignment::with(['crew', 'contract'])->where('status', 'onboard')->get()->sortBy(fn ($a) => $a->end_date)->take(3) as $a) {
            TravelRequest::create([
                'crew_id' => $a->crew_id, 'assignment_id' => $a->id, 'purpose' => 'sign_off', 'origin' => 'Singapore (SIN)',
                'destination' => 'Jakarta (CGK)', 'travel_date' => $a->end_date->copy()->max(today()->addDays(3)), 'status' => 'submitted', 'created_by' => $travelUser,
            ]);
        }
    }

    protected function seedPayroll(): void
    {
        $onboard = Assignment::with('crew')->where('status', 'onboard')->get();

        // Allotment untuk sebagian crew onboard
        foreach ($onboard->take(15) as $i => $a) {
            $nok = $a->crew->families()->where('is_next_of_kin', true)->first();
            Allotment::create([
                'crew_id' => $a->crew_id, 'recipient_name' => $nok?->name ?? 'Keluarga', 'relationship' => Options::label('relationship', $nok?->relationship ?? 'other'),
                'bank_id' => Bank::where('name', 'like', '%BRI%')->value('id'), 'account_number' => (string) mt_rand(1000000000, 9999999999),
                'account_name' => $nok?->name ?? 'Keluarga', 'type' => $i % 3 === 0 ? 'fixed' : 'percentage', 'value' => $i % 3 === 0 ? 500 : 60, 'is_active' => true,
            ]);
        }

        // Kasbon
        foreach ($onboard->slice(2, 4)->values() as $i => $a) {
            CashAdvance::create(['crew_id' => $a->crew_id, 'advance_date' => today()->subMonths(2)->addDays($i), 'currency_id' => $this->usd,
                'amount' => [300, 500, 250, 400][$i], 'reason' => ['Biaya pengobatan keluarga', 'Biaya sekolah anak', 'Keperluan mendesak', 'Renovasi rumah'][$i], 'status' => 'unpaid']);
        }

        $service = app(PayrollService::class);
        $managerId = User::where('email', 'manager@crewing.test')->value('id');
        $payrollId = User::where('email', 'payroll@crewing.test')->value('id');

        // 2 bulan lalu: Dibayar, bulan lalu: Disetujui, bulan ini: Draft
        foreach ([2 => 'paid', 1 => 'approved', 0 => 'draft'] as $back => $target) {
            $date = today()->startOfMonth()->subMonths($back);
            $period = PayrollPeriod::create(['year' => $date->year, 'month' => $date->month, 'status' => 'draft']);
            $service->generate($period);

            if ($back === 1 && ($item = $period->items()->first())) {
                $service->addLine($item, ['type' => 'addition', 'description' => 'Bonus cargo handling', 'amount' => 150]);
            }
            if ($target !== 'draft') {
                $service->approve($period);
                $period->update(['approved_by' => $managerId]);
            }
            if ($target === 'paid') {
                $service->markPaid($period);
                $period->update(['paid_by' => $payrollId]);
            }
            $period->update(['generated_by' => $payrollId]);
        }

        // Kasbon baru (belum lunas) -> akan terpotong saat payroll bulan ini digenerate ulang
        if ($a = $onboard->get(8)) {
            CashAdvance::create(['crew_id' => $a->crew_id, 'advance_date' => today(), 'currency_id' => $this->usd,
                'amount' => 350, 'reason' => 'Biaya keluarga sakit', 'status' => 'unpaid']);
        }
    }

    protected function seedAppraisalsAndBlacklist(): void
    {
        $aspects = Options::keys('appraisal_aspects');
        foreach (Assignment::where('status', 'completed')->take(12)->get() as $i => $a) {
            $scores = collect($aspects)->mapWithKeys(fn ($k) => [$k => $i === 5 ? mt_rand(1, 3) : mt_rand(3, 5)]);
            Appraisal::create([
                'crew_id' => $a->crew_id, 'assignment_id' => $a->id, 'appraiser_name' => 'Capt. '.$this->faker->lastName(), 'appraiser_rank' => 'master',
                'appraisal_date' => $a->sign_off_date, 'scores' => $scores->all(), 'average_score' => round($scores->avg(), 2),
                'rehire_recommended' => $i !== 5, 'strengths' => 'Disiplin dan bertanggung jawab.', 'improvements' => $i === 5 ? 'Perlu meningkatkan kedisiplinan jam jaga.' : null,
            ]);
        }

        // Satu crew standby di-blacklist
        if ($crew = Crew::standby()->whereDoesntHave('assignments', fn ($q) => $q->active())->orderByDesc('id')->first()) {
            Blacklist::create(['crew_id' => $crew->id, 'reason' => 'Meninggalkan kapal tanpa izin (desersi) di pelabuhan Singapore.', 'blacklisted_at' => today()->subMonth(),
                'blacklisted_by' => User::where('email', 'admin@crewing.test')->value('id'), 'previous_status' => 'standby']);
            $crew->update(['status' => 'blacklisted']);
        }
    }
}
