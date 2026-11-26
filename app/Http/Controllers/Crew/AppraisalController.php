<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crew\AppraisalRequest;
use App\Models\Appraisal;
use App\Models\Assignment;
use App\Models\Crew;
use App\Support\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Penilaian dari Master/Chief setelah kontrak selesai.
 */
class AppraisalController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:appraisals.view', only: ['index', 'show']),
            new Middleware('permission:appraisals.create', only: ['create', 'store']),
            new Middleware('permission:appraisals.edit', only: ['edit', 'update']),
            new Middleware('permission:appraisals.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = Appraisal::query()
            ->with(['crew.rank', 'assignment.vessel'])
            ->when($request->q, fn ($q, $s) => $q->whereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%")))
            ->when($request->filled('rehire'), fn ($q) => $q->where('rehire_recommended', $request->rehire === '1'))
            ->latest('appraisal_date')->paginate(20)->withQueryString();

        return view('crew.appraisals.index', [
            'items'   => $items,
            'pending' => Assignment::with(['crew', 'vessel', 'rank'])->where('status', 'completed')->whereDoesntHave('appraisal')
                ->latest('sign_off_date')->limit(10)->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $assignment = $request->assignment_id ? Assignment::with('crew')->find($request->assignment_id) : null;

        return view('crew.appraisals.form', $this->options($assignment?->crew_id ?? $request->crew_id) + [
            'appraisal' => new Appraisal([
                'crew_id'            => $assignment?->crew_id ?? $request->crew_id,
                'assignment_id'      => $assignment?->id,
                'appraisal_date'     => $assignment?->sign_off_date ?? today(),
                'appraiser_rank'     => 'master',
                'rehire_recommended' => true,
                'scores'             => array_fill_keys(Options::keys('appraisal_aspects'), 4),
            ]),
        ]);
    }

    public function store(AppraisalRequest $request): RedirectResponse
    {
        $appraisal = Appraisal::create($this->payload($request));

        return redirect()->route('crew.appraisals.show', $appraisal)->with('success', __('Penilaian berhasil disimpan.'));
    }

    public function show(Appraisal $appraisal): View
    {
        return view('crew.appraisals.show', ['appraisal' => $appraisal->load(['crew.rank', 'assignment.vessel', 'assignment.rank'])]);
    }

    public function edit(Appraisal $appraisal): View
    {
        return view('crew.appraisals.form', $this->options($appraisal->crew_id) + ['appraisal' => $appraisal]);
    }

    public function update(AppraisalRequest $request, Appraisal $appraisal): RedirectResponse
    {
        $appraisal->update($this->payload($request));

        return redirect()->route('crew.appraisals.show', $appraisal)->with('success', __('Penilaian berhasil diperbarui.'));
    }

    public function destroy(Appraisal $appraisal): RedirectResponse
    {
        $appraisal->delete();

        return redirect()->route('crew.appraisals.index')->with('success', __('Penilaian dihapus.'));
    }

    protected function payload(AppraisalRequest $request): array
    {
        $data = $request->validated();
        $scores = collect($data['scores'])->only(Options::keys('appraisal_aspects'))->map(fn ($v) => (int) $v);
        $data['scores'] = $scores->all();
        $data['average_score'] = round($scores->avg(), 2);

        return $data;
    }

    protected function options(?int $crewId): array
    {
        return [
            'crews'       => Crew::orderBy('full_name')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name"]),
            'assignments' => $crewId
                ? Assignment::with('vessel')->where('crew_id', $crewId)->whereIn('status', ['onboard', 'completed'])->latest('sign_on_date')->get()
                    ->mapWithKeys(fn ($a) => [$a->id => "$a->assignment_no · {$a->vessel->name} · ".fdate($a->sign_on_date).' – '.fdate($a->sign_off_date)])
                : collect(),
        ];
    }
}
