<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\TrainingScheduleRequest;
use App\Models\Crew;
use App\Models\TrainingCourse;
use App\Models\TrainingSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class ScheduleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:training-schedules.view', only: ['index', 'show']),
            new Middleware('permission:training-schedules.create', only: ['create', 'store']),
            new Middleware('permission:training-schedules.edit', only: ['edit', 'update']),
            new Middleware('permission:training-schedules.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = TrainingSchedule::query()
            ->with('course.provider')
            ->withCount('participants')
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->course_id, fn ($q, $v) => $q->where('training_course_id', $v))
            ->orderByDesc('start_date')->paginate(20)->withQueryString();

        return view('training.schedules.index', ['items' => $items, 'courses' => TrainingCourse::orderBy('name')->pluck('name', 'id')]);
    }

    public function create(Request $request): View
    {
        $course = TrainingCourse::find($request->course_id);

        return view('training.schedules.form', [
            'schedule' => new TrainingSchedule([
                'training_course_id' => $course?->id, 'status' => 'planned', 'quota' => 10,
                'start_date' => today()->addWeek(), 'end_date' => today()->addWeek()->addDays(max(0, ($course?->duration_days ?? 1) - 1)),
            ]),
            'courses' => TrainingCourse::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(TrainingScheduleRequest $request): RedirectResponse
    {
        $schedule = TrainingSchedule::create($request->validated());

        return redirect()->route('training.schedules.show', $schedule)->with('success', __('Jadwal training dibuat. Daftarkan peserta di bawah.'));
    }

    public function show(TrainingSchedule $schedule): View
    {
        $schedule->load(['course.provider', 'course.certificateType', 'participants.crew.rank', 'participants.crewCertificate'])->loadCount('participants');

        return view('training.schedules.show', [
            'schedule'  => $schedule,
            'available' => Crew::whereNotIn('status', ['blacklisted', 'inactive'])
                ->whereNotIn('id', $schedule->participants->pluck('crew_id'))
                ->with('rank')->orderBy('full_name')->get()
                ->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name (".($c->rank?->code ?? '-').')']),
        ]);
    }

    public function edit(TrainingSchedule $schedule): View
    {
        return view('training.schedules.form', ['schedule' => $schedule, 'courses' => TrainingCourse::orderBy('name')->pluck('name', 'id')]);
    }

    public function update(TrainingScheduleRequest $request, TrainingSchedule $schedule): RedirectResponse
    {
        $schedule->update($request->validated());

        return redirect()->route('training.schedules.show', $schedule)->with('success', __('Jadwal training diperbarui.'));
    }

    public function destroy(TrainingSchedule $schedule): RedirectResponse
    {
        if ($schedule->participants()->whereNotNull('crew_certificate_id')->exists()) {
            return back()->with('error', __('Jadwal memiliki peserta yang sertifikatnya sudah diterbitkan. Ubah status menjadi Batal sebagai gantinya.'));
        }
        $schedule->delete();

        return redirect()->route('training.schedules.index')->with('success', __('Jadwal training dihapus.'));
    }
}
