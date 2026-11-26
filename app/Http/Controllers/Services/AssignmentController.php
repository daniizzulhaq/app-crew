<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\Services\AssignmentRequest;
use App\Models\Assignment;
use App\Models\Crew;
use App\Models\Port;
use App\Models\Rank;
use App\Models\Vessel;
use App\Services\AssignmentService;
use App\Services\EligibilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class AssignmentController extends Controller implements HasMiddleware
{
    public function __construct(protected AssignmentService $service)
    {
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:assignments.view', only: ['index', 'show']),
            new Middleware('permission:assignments.create', only: ['create', 'store', 'check']),
            new Middleware('permission:assignments.edit', only: ['edit', 'update', 'cancel']),
            new Middleware('permission:assignments.approve', only: ['approve']),
        ];
    }

    public function index(Request $request): View
    {
        $items = Assignment::query()
            ->with(['crew', 'vessel', 'rank', 'contract'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->vessel_id, fn ($q, $v) => $q->where('vessel_id', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('assignment_no', 'like', "%$s%")
                ->orWhereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%"))))
            ->latest('planned_sign_on')->paginate(20)->withQueryString();

        return view('services.assignments.index', [
            'items'        => $items,
            'vessels'      => Vessel::orderBy('name')->pluck('name', 'id'),
            'statusCounts' => Assignment::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        $assignment = new Assignment([
            'crew_id'          => $request->crew_id,
            'vessel_id'        => $request->vessel_id,
            'rank_id'          => $request->rank_id ?? Crew::find($request->crew_id)?->rank_id,
            'relief_for_id'    => $request->relief_for_id,
            'planned_sign_on'  => $request->planned_sign_on ?? today()->addDays(14),
            'planned_sign_off' => $request->planned_sign_off ?? today()->addDays(14)->addMonths(9),
        ]);

        return view('services.assignments.form', $this->formOptions($assignment) + ['assignment' => $assignment]);
    }

    public function store(AssignmentRequest $request): RedirectResponse
    {
        $assignment = $this->service->create($request->validated());

        return redirect()->route('services.assignments.show', $assignment)
            ->with('success', __('Penempatan :value1 berhasil diajukan dan menunggu approval Manager.', ['value1' => $assignment->assignment_no]));
    }

    public function show(Assignment $assignment): View
    {
        $assignment->load(['crew.rank', 'vessel.vesselType', 'vessel.principal', 'rank', 'contract.currency', 'reliefFor.crew',
            'reliefs.crew', 'signOnPort', 'signOffPort', 'approver', 'creator', 'seaService', 'travelRequests', 'appraisal']);

        $defaultWage = $assignment->contract ? null : $this->service->defaultWage($assignment);

        return view('services.assignments.show', [
            'assignment'  => $assignment,
            'ports'       => Port::with('country')->orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->name.', '.$p->country->code]),
            'defaultWage' => $defaultWage,
            'currencies'  => \App\Models\Currency::active()->orderBy('code')->pluck('code', 'id'),
            // Cek kelayakan terkini (hanya untuk status sebelum onboard)
            'liveCheck'   => in_array($assignment->status, ['proposed', 'approved'])
                ? app(EligibilityService::class)->check($assignment->crew, $assignment->rank_id, $assignment->vessel->vessel_type_id,
                    $assignment->planned_sign_on, $assignment->planned_sign_off, $assignment->id)
                : null,
        ]);
    }

    public function edit(Assignment $assignment): View|RedirectResponse
    {
        if (! $assignment->isEditable()) {
            return redirect()->route('services.assignments.show', $assignment)->with('error', __('Penempatan yang sudah onboard/selesai/batal tidak dapat diubah.'));
        }

        return view('services.assignments.form', $this->formOptions($assignment) + ['assignment' => $assignment->load('crew')]);
    }

    public function update(AssignmentRequest $request, Assignment $assignment): RedirectResponse
    {
        $wasApproved = $assignment->status === 'approved';
        $this->service->update($assignment, $request->validated());

        return redirect()->route('services.assignments.show', $assignment)
            ->with('success', __('Penempatan diperbarui.').($wasApproved ? ' '.__('Status kembali Diajukan dan perlu approval ulang.') : ''));
    }

    public function approve(Assignment $assignment): RedirectResponse
    {
        $this->service->approve($assignment);

        return back()->with('success', __('Penempatan disetujui. Crew siap untuk sign on.'));
    }

    public function cancel(Request $request, Assignment $assignment): RedirectResponse
    {
        $request->validate(['cancel_reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['cancel_reason' => __('alasan pembatalan')]);
        $this->service->cancel($assignment, $request->cancel_reason);

        return back()->with('success', __('Penempatan dibatalkan.'));
    }

    /** AJAX: cek kelayakan sebelum submit. */
    public function check(Request $request, EligibilityService $eligibility): JsonResponse
    {
        $data = $request->validate([
            'crew_id'          => ['required', 'exists:crews,id'],
            'vessel_id'        => ['required', 'exists:vessels,id'],
            'rank_id'          => ['required', 'exists:ranks,id'],
            'planned_sign_on'  => ['required', 'date'],
            'planned_sign_off' => ['required', 'date'],
            'except_id'        => ['nullable', 'integer'],
        ]);

        $result = $eligibility->check(
            Crew::findOrFail($data['crew_id']), (int) $data['rank_id'], Vessel::findOrFail($data['vessel_id'])->vessel_type_id,
            Carbon::parse($data['planned_sign_on']), Carbon::parse($data['planned_sign_off']), $data['except_id'] ?? null
        );

        return response()->json($result);
    }

    protected function formOptions(Assignment $assignment): array
    {
        return [
            'crews'   => Crew::query()
                ->where(fn ($q) => $q->where('status', 'standby')->when($assignment->crew_id, fn ($w) => $w->orWhere('id', $assignment->crew_id)))
                ->with('rank')->orderBy('full_name')->get()
                ->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name (".($c->rank?->code ?? '-').')']),
            'vessels' => Vessel::active()->with('vesselType')->orderBy('name')->get()->mapWithKeys(fn ($v) => [$v->id => "$v->name ({$v->vesselType->name})"]),
            'ranks'   => Rank::active()->ordered()->get()->mapWithKeys(fn ($r) => [$r->id => "$r->code - $r->name"]),
            'reliefs' => Assignment::with(['crew', 'vessel', 'rank'])->where('status', 'onboard')->get()
                ->mapWithKeys(fn ($a) => [$a->id => "{$a->vessel->name} · {$a->rank->code} · {$a->crew->full_name}"]),
        ];
    }
}
