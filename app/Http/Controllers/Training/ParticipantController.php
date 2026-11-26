<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\ParticipantResultRequest;
use App\Http\Requests\Training\TrainingParticipantRequest;
use App\Models\CrewCertificate;
use App\Models\TrainingParticipant;
use App\Models\TrainingSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ParticipantController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:training-participants.view', only: ['index']),
            new Middleware('permission:training-participants.create', only: ['store']),
            new Middleware('permission:training-participants.edit', only: ['update', 'generateCertificate']),
            new Middleware('permission:training-participants.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = TrainingParticipant::query()
            ->with(['crew.rank', 'schedule.course', 'crewCertificate'])
            ->when($request->result, fn ($q, $v) => $q->where('result', $v))
            ->when($request->q, fn ($q, $s) => $q->whereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%")))
            ->join('training_schedules', 'training_schedules.id', '=', 'training_participants.training_schedule_id')
            ->orderByDesc('training_schedules.start_date')
            ->select('training_participants.*')
            ->paginate(25)->withQueryString();

        return view('training.participants.index', [
            'items'     => $items,
            'schedules' => TrainingSchedule::with('course')->whereIn('status', ['planned', 'ongoing'])->orderBy('start_date')->get()
                ->mapWithKeys(fn ($s) => [$s->id => $s->label]),
        ]);
    }

    public function store(TrainingParticipantRequest $request): RedirectResponse
    {
        foreach ($request->crew_ids as $crewId) {
            TrainingParticipant::create(['training_schedule_id' => $request->training_schedule_id, 'crew_id' => $crewId, 'result' => 'pending']);
        }

        return redirect()->route('training.schedules.show', $request->training_schedule_id)
            ->with('success', __(':count peserta berhasil didaftarkan.', ['count' => count($request->crew_ids)]));
    }

    public function update(ParticipantResultRequest $request, TrainingParticipant $participant): RedirectResponse
    {
        if ($participant->crew_certificate_id && $request->result !== 'passed') {
            return back()->with('error', __('Sertifikat sudah diterbitkan untuk peserta ini; hasil tidak dapat diubah menjadi tidak lulus.'));
        }
        $participant->update($request->validated());

        return back()->with('success', __('Hasil training :value1 disimpan.', ['value1' => $participant->crew->full_name]));
    }

    /** Jika Lulus: otomatis buat sertifikat crew dari jenis sertifikat course. */
    public function generateCertificate(TrainingParticipant $participant): RedirectResponse
    {
        $participant->load(['schedule.course.certificateType', 'schedule.course.provider', 'crew']);

        if (! $participant->canGenerateCertificate()) {
            return back()->with('error', __('Sertifikat hanya bisa dibuat untuk peserta Lulus, belum memiliki sertifikat, dan training yang menghasilkan sertifikat.'));
        }

        $course = $participant->schedule->course;
        $type = $course->certificateType;
        $issue = $participant->schedule->end_date;

        DB::transaction(function () use ($participant, $course, $type, $issue) {
            $cert = CrewCertificate::create([
                'crew_id'             => $participant->crew_id,
                'certificate_type_id' => $type->id,
                'number'              => $participant->certificate_number ?: sprintf('%s/%s/%04d', $type->code, $issue->format('Y'), $participant->id),
                'issuer'              => $course->provider?->name,
                'issue_date'          => $issue,
                'expiry_date'         => $type->has_expiry ? $issue->copy()->addMonths($type->validity_months ?: 60)->subDay() : null,
                'notes'               => 'Diterbitkan dari training '.$course->name,
            ]);
            $participant->update(['crew_certificate_id' => $cert->id, 'certificate_number' => $cert->number]);
        });

        return back()->with('success', __('Sertifikat :value1 untuk :value2 berhasil dibuat.', ['value1' => $type->name, 'value2' => $participant->crew->full_name]));
    }

    public function destroy(TrainingParticipant $participant): RedirectResponse
    {
        if ($participant->crew_certificate_id) {
            return back()->with('error', __('Peserta sudah memiliki sertifikat dari training ini dan tidak dapat dihapus.'));
        }
        $participant->delete();

        return back()->with('success', __('Peserta dihapus dari jadwal.'));
    }
}
