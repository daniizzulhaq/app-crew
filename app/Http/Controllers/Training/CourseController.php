<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\TrainingCourseRequest;
use App\Models\CertificateType;
use App\Models\TrainingCourse;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class CourseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:courses.view', only: ['index']),
            new Middleware('permission:courses.create', only: ['create', 'store']),
            new Middleware('permission:courses.edit', only: ['edit', 'update']),
            new Middleware('permission:courses.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = TrainingCourse::query()
            ->with(['provider', 'certificateType'])
            ->withCount('schedules')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('training.courses.index', ['items' => $items]);
    }

    public function create(): View
    {
        return view('training.courses.form', $this->options() + ['course' => new TrainingCourse(['is_active' => true, 'duration_days' => 3])]);
    }

    public function store(TrainingCourseRequest $request): RedirectResponse
    {
        TrainingCourse::create($request->validated());

        return redirect()->route('training.courses.index')->with('success', __('Training berhasil ditambahkan.'));
    }

    public function edit(TrainingCourse $course): View
    {
        return view('training.courses.form', $this->options() + ['course' => $course]);
    }

    public function update(TrainingCourseRequest $request, TrainingCourse $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()->route('training.courses.index')->with('success', __('Training berhasil diperbarui.'));
    }

    public function destroy(TrainingCourse $course): RedirectResponse
    {
        if ($course->schedules()->exists()) {
            return back()->with('error', __('Training sudah memiliki jadwal. Nonaktifkan sebagai gantinya.'));
        }
        $course->delete();

        return back()->with('success', __('Training dihapus.'));
    }

    protected function options(): array
    {
        return [
            'providers' => Vendor::ofType('training_center')->pluck('name', 'id'),
            'certTypes' => CertificateType::active()->orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => $c->code.' - '.__($c->name)]),
        ];
    }
}
