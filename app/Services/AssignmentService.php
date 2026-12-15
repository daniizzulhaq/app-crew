<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Contract;
use App\Models\Crew;
use App\Models\SeaServiceRecord;
use App\Models\Vessel;
use App\Models\WageScale;
use App\Support\Options;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur penempatan: Diajukan -> Disetujui (Manager) -> Onboard (sign on) -> Selesai (sign off) / Batal
 */
class AssignmentService
{
    public function __construct(protected EligibilityService $eligibility) {}

    /** Buat penempatan baru. Ditolak jika tidak lolos cek kelayakan. */
    public function create(array $data): Assignment
    {
        $crew = Crew::findOrFail($data['crew_id']);
        $vessel = Vessel::findOrFail($data['vessel_id']);
        if (! $vessel->isManaged()) {
            throw ValidationException::withMessages(['vessel_id' => __('Kapal :value1 sudah tidak dikelola HPO (status :value2), tidak bisa menerima penempatan kru.', ['value1' => $vessel->name, 'value2' => \App\Support\Options::label('vessel_status', $vessel->status)])]);
        }

        $result = $this->eligibility->check(
            $crew, (int) $data['rank_id'], $vessel->vessel_type_id,
            Carbon::parse($data['planned_sign_on']), Carbon::parse($data['planned_sign_off'])
        );

        if (! $result['eligible']) {
            throw ValidationException::withMessages(['eligibility' => $result['issues']]);
        }

        return DB::transaction(function () use ($data, $result) {
            // Kunci baris crew agar tidak terjadi dua penempatan aktif bersamaan
            $crew = Crew::whereKey($data['crew_id'])->lockForUpdate()->first();
            if ($crew->hasActiveAssignment()) {
                throw ValidationException::withMessages(['eligibility' => [__('Crew masih memiliki penempatan aktif.')]]);
            }

            return Assignment::create($data + [
                'status' => 'proposed',
                'eligibility_snapshot' => $result,
                'created_by' => auth()->id(),
            ]);
        });
    }

    /** Ubah penempatan (hanya saat Diajukan/Disetujui) -> cek kelayakan ulang, kembali ke Diajukan. */
    public function update(Assignment $assignment, array $data): Assignment
    {
        $this->ensureStatus($assignment, ['proposed', 'approved']);
        $vessel = Vessel::findOrFail($data['vessel_id']);
        if (! $vessel->isManaged()) {
            throw ValidationException::withMessages(['vessel_id' => __('Kapal :value1 sudah tidak dikelola HPO (status :value2), tidak bisa menerima penempatan kru.', ['value1' => $vessel->name, 'value2' => \App\Support\Options::label('vessel_status', $vessel->status)])]);
        }

        $result = $this->eligibility->check(
            $assignment->crew, (int) $data['rank_id'], $vessel->vessel_type_id,
            Carbon::parse($data['planned_sign_on']), Carbon::parse($data['planned_sign_off']), $assignment->id
        );
        if (! $result['eligible']) {
            throw ValidationException::withMessages(['eligibility' => $result['issues']]);
        }

        $assignment->update($data + [
            'eligibility_snapshot' => $result,
            'status' => 'proposed',   // perubahan membutuhkan approval ulang
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return $assignment;
    }

    /** ATURAN #3 - approval Manager sebelum sign on. Kelayakan dicek ulang saat approve. */
    public function approve(Assignment $assignment): void
    {
        $this->ensureStatus($assignment, ['proposed']);

        $result = $this->eligibility->check(
            $assignment->crew, $assignment->rank_id, $assignment->vessel->vessel_type_id,
            $assignment->planned_sign_on, $assignment->planned_sign_off, $assignment->id
        );
        if (! $result['eligible']) {
            throw ValidationException::withMessages(['eligibility' => $result['issues']]);
        }

        $assignment->update([
            'status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now(), 'eligibility_snapshot' => $result,
        ]);
    }

    public function signOn(Assignment $assignment, array $data): void
    {
        DB::transaction(function () use ($assignment, $data) {
            // Reload and lock both rows; two requests must not sign the same crew on twice.
            $assignment = Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $this->ensureStatus($assignment, ['approved']);
            $crew = Crew::whereKey($assignment->crew_id)->lockForUpdate()->firstOrFail();
            $crew->load([
                'documents' => fn ($q) => $q->with('documentType')->lockForUpdate(),
                'certificates' => fn ($q) => $q->with('certificateType')->lockForUpdate(),
                'medicals' => fn ($q) => $q->lockForUpdate(),
            ]);
            $assignment->setRelation('crew', $crew);
            $contract = $assignment->contract;
            if (! $contract) {
                throw ValidationException::withMessages(['contract' => __('Kontrak kerja harus dilengkapi sebelum sign on.')]);
            }
            $start = Carbon::parse($data['sign_on_date']);
            $end = $start->copy()->addMonths($contract->duration_months)->subDay();
            $result = $this->eligibility->check(
                $crew, $assignment->rank_id, $assignment->vessel->vessel_type_id,
                $start, $end, $assignment->id, requireVerified: true,
            );
            if (! $result['eligible']) {
                throw ValidationException::withMessages(['eligibility' => $result['issues']]);
            }
            $assignment->update([
                'status' => 'onboard',
                'sign_on_date' => $data['sign_on_date'],
                'sign_on_port_id' => $data['sign_on_port_id'] ?? null,
                'eligibility_snapshot' => $result,
            ]);
            $assignment->crew->update(['status' => 'onboard', 'rank_id' => $assignment->rank_id]);

            // Sesuaikan tanggal kontrak dengan tanggal sign on aktual
            $contract->update(['start_date' => $start, 'end_date' => $end]);
        });
    }

    /** Sign off: otomatis buat riwayat berlayar (internal) & crew kembali Standby. */
    public function signOff(Assignment $assignment, array $data): void
    {
        $this->ensureStatus($assignment, ['onboard']);

        if (Carbon::parse($data['sign_off_date'])->lt($assignment->sign_on_date)) {
            throw ValidationException::withMessages(['sign_off_date' => __('Tanggal sign off tidak boleh sebelum tanggal sign on.')]);
        }

        DB::transaction(function () use ($assignment, $data) {
            $assignment->update([
                'status' => 'completed',
                'sign_off_date' => $data['sign_off_date'],
                'sign_off_port_id' => $data['sign_off_port_id'] ?? null,
                'sign_off_reason' => $data['sign_off_reason'],
            ]);

            $vessel = $assignment->vessel()->with(['principal', 'flag'])->first();
            SeaServiceRecord::updateOrCreate(['assignment_id' => $assignment->id], [
                'crew_id' => $assignment->crew_id,
                'source' => 'internal',
                'vessel_name' => $vessel->name,
                'vessel_type_id' => $vessel->vessel_type_id,
                'company_name' => $vessel->principal?->name,
                'flag' => $vessel->flag?->name,
                'gt' => $vessel->gt,
                'rank_id' => $assignment->rank_id,
                'sign_on_date' => $assignment->sign_on_date,
                'sign_off_date' => $data['sign_off_date'],
                'sign_off_reason' => Options::label('sign_off_reason', $data['sign_off_reason']),
            ]);

            $crew = $assignment->crew;
            if ($crew->status !== 'blacklisted') {
                $crew->update(['status' => 'standby']);
            }
        });
    }

    public function cancel(Assignment $assignment, string $reason): void
    {
        $this->ensureStatus($assignment, ['proposed', 'approved']);
        $assignment->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
    }

    /** Buat / perbarui kontrak. Gaji default dari wage scale. */
    public function saveContract(Assignment $assignment, array $data): Contract
    {
        $start = Carbon::parse($data['start_date']);
        $data['end_date'] = $data['end_date'] ?? $start->copy()->addMonths((int) $data['duration_months'])->subDay()->toDateString();

        return Contract::updateOrCreate(
            ['assignment_id' => $assignment->id],
            $data + ['crew_id' => $assignment->crew_id, 'contract_no' => $assignment->contract?->contract_no ?? $data['contract_no'] ?? Contract::nextNumber()]
        );
    }

    public function defaultWage(Assignment $assignment): ?WageScale
    {
        $vessel = $assignment->vessel;

        return WageScale::findFor($assignment->rank_id, $vessel->principal_id, $vessel->vessel_type_id, $assignment->planned_sign_on);
    }

    protected function ensureStatus(Assignment $assignment, array $allowed): void
    {
        if (! in_array($assignment->status, $allowed)) {
            throw ValidationException::withMessages([
                'status' => __('Aksi tidak dapat dilakukan pada penempatan berstatus :status.', ['status' => Options::label('assignment_status', $assignment->status)]),
            ]);
        }
    }
}
