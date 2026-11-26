<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Crew;
use App\Models\Principal;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselType;
use App\Services\ComplianceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

/**
 * FLEET MANAGEMENT
 *  - Overview semua kapal yang dikelola user (Fleet Manager / PIC hanya melihat kapal tanggung jawabnya)
 *  - Workspace per kapal: crew list, rencana crew change, training matrix, manning, riwayat, detail kapal
 *  - Detail crew per kapal: requirement training/sertifikat (comply/expired), aktivitas training, dokumen, dll
 */
class FleetController extends Controller implements HasMiddleware
{
    public const VESSEL_TABS = [
        'crew-list'       => 'Crew List',
        'planned-changes' => 'Planned Changes',
        'training-matrix' => 'Training Matrix',
        'manning'         => 'Standard Manning',
        'history'         => 'Riwayat Crew',
        'details'         => 'Vessel Details',
    ];

    public const CREW_TABS = [
        'requirements' => 'Requirements',
        'activities'   => 'Training Activities',
        'certificates' => 'Sertifikat',
        'documents'    => 'Dokumen',
        'medical'      => 'Medical',
        'movement'     => 'Movement',
        'sea-service'  => 'Sea Service',
        'evaluation'   => 'Evaluation',
    ];

    public const EOC_DAYS = 30;

    public function __construct(protected ComplianceService $compliance) {}

    public static function middleware(): array
    {
        return [new Middleware('permission:fleet.view')];
    }

    // ================================================================
    // OVERVIEW
    // ================================================================
    public function index(Request $request): View
    {
        $user = $request->user();
        $canAll = $user->can('fleet.view_all');

        $from = $this->date($request->from, today()->subWeeks(2));
        $to = $this->date($request->to, today()->addMonths(2));

        $vessels = Vessel::query()
            ->visibleTo($user)
            ->with(['fleet.manager', 'pics.user', 'vesselType', 'principal', 'flag', 'manningScales',
                'onboardAssignments.crew.rank', 'onboardAssignments.contract', 'onboardAssignments.reliefs'])
            ->when($request->fleet_id, fn ($q, $f) => $f === 'none' ? $q->whereNull('fleet_id') : $q->where('fleet_id', $f))
            ->when($canAll && $request->user_id, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('pics', fn ($p) => $p->where('user_id', $request->user_id))
                ->orWhereHas('fleet', fn ($f) => $f->where('manager_id', $request->user_id))))
            ->when($request->vessel_type_id, fn ($q, $v) => $q->where('vessel_type_id', $v))
            ->when($request->principal_id, fn ($q, $v) => $q->where('principal_id', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('imo_number', 'like', "%$s%")))
            ->active()->orderBy('name')->get();

        $vessels->each(fn (Vessel $v) => $v->summary = $this->vesselSummary($v));

        // Rencana crew change (planned events) dalam periode
        $events = $vessels->map(function (Vessel $v) use ($from, $to) {
            $on = Assignment::where('vessel_id', $v->id)->whereIn('status', ['proposed', 'approved'])
                ->whereBetween('planned_sign_on', [$from, $to])->with('signOnPort')->get();
            $off = $v->onboardAssignments->filter(fn ($a) => $a->end_date && $a->end_date->between($from, $to));
            if ($on->isEmpty() && $off->isEmpty()) {
                return null;
            }
            $dates = $on->pluck('planned_sign_on')->merge($off->pluck('end_date'))->filter()->sort();

            return (object) [
                'vessel'   => $v,
                'starting' => $dates->first(),
                'ending'   => $dates->last(),
                'on'       => $on->count(),
                'off'      => $off->count(),
                'ports'    => $on->pluck('signOnPort.name')->filter()->unique()->implode(', '),
            ];
        })->filter()->sortBy('starting')->values();

        $totals = [
            'vessels'  => $vessels->count(),
            'onboard'  => $vessels->sum(fn ($v) => $v->summary['onboard']),
            'vacant'   => $vessels->sum(fn ($v) => $v->summary['vacant']),
            'problems' => $vessels->sum(fn ($v) => $v->summary['problems']->count()),
            'overdue'  => $vessels->sum(fn ($v) => $v->summary['overdue']->count()),
            'eoc'      => $vessels->sum(fn ($v) => $v->summary['eoc']->count()),
        ];

        return view('fleet.index', [
            'vessels'     => $vessels,
            'events'      => $events,
            'totals'      => $totals,
            'from'        => $from,
            'to'          => $to,
            'canAll'      => $canAll,
            'byFleet'     => $vessels->groupBy(fn ($v) => $v->fleet?->name ?? __('Tanpa Fleet'))->sortKeys(),
            'fleets'      => \App\Models\Fleet::orderBy('name')->get(['id', 'name']),
            'users'       => $canAll ? $this->picOptions() : collect(),
            'myRoles'     => $canAll ? [] : $vessels->mapWithKeys(fn ($v) => [$v->id => $v->responsibilitiesOf($user)])->all(),
            'vesselTypes' => VesselType::orderBy('name')->pluck('name', 'id'),
            'principals'  => Principal::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    // ================================================================
    // WORKSPACE KAPAL
    // ================================================================
    public function vessel(Request $request, Vessel $vessel): View
    {
        abort_unless($vessel->isVisibleTo($request->user()), 403, __('Kapal ini tidak termasuk kapal yang Anda kelola.'));

        $tab = array_key_exists($request->tab, self::VESSEL_TABS) ? $request->tab : 'crew-list';

        $vessel->load(['fleet.manager', 'pics.user', 'vesselType', 'principal', 'flag', 'manningScales.rank',
            'onboardAssignments.crew.rank', 'onboardAssignments.crew.nationality', 'onboardAssignments.rank',
            'onboardAssignments.contract', 'onboardAssignments.signOnPort', 'onboardAssignments.reliefs.crew']);

        $summary = $this->vesselSummary($vessel);

        $data = [
            'vessel'  => $vessel,
            'tab'     => $tab,
            'tabs'    => self::VESSEL_TABS,
            'summary' => $summary,
            'jump'    => Vessel::visibleTo($request->user())->active()->orderBy('name')->pluck('name', 'id'),
        ];

        $data += match ($tab) {
            'planned-changes' => [
                'planned' => $vessel->assignments()->with(['crew.rank', 'rank', 'reliefFor.crew', 'signOnPort'])
                    ->whereIn('status', ['proposed', 'approved'])
                    ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                    ->orderBy('planned_sign_on')->get(),
                'dueRelief' => $summary['rows']->filter(fn ($r) => $r['contract']['days_left'] !== null
                    && $r['contract']['days_left'] <= 60 && $r['assignment']->reliefs->whereIn('status', ['proposed', 'approved'])->isEmpty())
                    ->sortBy(fn ($r) => $r['contract']['days_left'])->values(),
            ],
            'training-matrix' => $this->trainingMatrix($vessel, $summary['rows']),
            'manning'         => ['comparison' => $vessel->manningComparison()],
            'history'         => ['history' => $vessel->assignments()->with(['crew', 'rank', 'signOnPort', 'signOffPort'])
                ->where('status', 'completed')
                ->when($request->q, fn ($q, $s) => $q->whereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")))
                ->orderByDesc('sign_off_date')->paginate(20)->withQueryString()],
            'details'         => [
                'users'    => $this->picOptions(),
                'fleets'   => \App\Models\Fleet::orderBy('name')->get(['id', 'name']),
                'roles'    => \App\Support\Options::get('pic_role'),
                // Log perubahan kapal + penugasan PIC kapal ini
                'logs'     => Activity::with('causer')->where(fn ($q) => $q
                    ->where(fn ($w) => $w->where('subject_type', Vessel::class)->where('subject_id', $vessel->id))
                    ->orWhere(fn ($w) => $w->where('subject_type', \App\Models\VesselPic::class)
                        ->where(fn ($p) => $p->where('properties->attributes->vessel_id', $vessel->id)->orWhere('properties->old->vessel_id', $vessel->id))))
                    ->latest('id')->limit(15)->get(),
            ],
            default           => [],
        };

        return view('fleet.vessel', $data);
    }

    // ================================================================
    // DETAIL CREW DI KAPAL
    // ================================================================
    public function crew(Request $request, Vessel $vessel, Crew $crew): View
    {
        abort_unless($vessel->isVisibleTo($request->user()), 403, __('Kapal ini tidak termasuk kapal yang Anda kelola.'));

        // Penempatan crew pada kapal ini (aktif dulu, lalu terbaru)
        $assignment = $crew->assignments()->where('vessel_id', $vessel->id)
            ->with(['rank', 'contract', 'signOnPort', 'signOffPort', 'reliefs.crew'])
            ->orderByRaw("CASE status WHEN 'onboard' THEN 1 WHEN 'approved' THEN 2 WHEN 'proposed' THEN 3 ELSE 4 END")
            ->latest('planned_sign_on')->first();
        abort_unless($assignment, 404, __('Crew ini tidak pernah ditempatkan di kapal ini.'));

        $tab = array_key_exists($request->tab, self::CREW_TABS) ? $request->tab : 'requirements';

        $crew->load(['rank', 'nationality', 'activeAssignment.vessel', 'activeBlacklist', 'latestMedical',
            'documents.documentType', 'certificates.certificateType', 'medicals']);
        $vessel->load(['vesselType', 'fleet.manager', 'pics.user']);

        $compliance = $this->compliance->evaluate($crew, $assignment->rank_id, $vessel->vessel_type_id);

        $passport = $crew->documents->first(fn ($d) => str_contains(strtolower($d->documentType?->code.' '.$d->documentType?->name), 'pass'));
        $seamanBook = $crew->documents->first(fn ($d) => preg_match('/seaman|buku pelaut|sid|bst?p/i', $d->documentType?->code.' '.$d->documentType?->name));

        $trainings = $crew->trainingParticipations()->with(['schedule.course.provider', 'schedule.course.certificateType', 'crewCertificate'])
            ->get()->sortByDesc('schedule.start_date')->values();

        $data = [
            'vessel'     => $vessel,
            'crew'       => $crew,
            'assignment' => $assignment,
            'contract'   => $this->compliance->contractInfo($assignment, self::EOC_DAYS),
            'compliance' => $compliance,
            'passport'   => $passport,
            'seamanBook' => $seamanBook,
            'tab'        => $tab,
            'tabs'       => self::CREW_TABS,
            'trainings'  => $trainings,
            'stats'      => [
                'sea_days'   => $crew->seaServices()->get()->sum(fn ($s) => $s->days),
                'contracts'  => $crew->assignments()->where('status', 'completed')->count(),
                'trainings'  => $trainings->where('result', 'passed')->count(),
                'avg_score'  => round((float) $crew->appraisals()->avg('average_score'), 2),
                'employment' => $crew->joined_at ? $crew->joined_at->diff(today()) : null,
            ],
            'crewmates'  => $vessel->onboardAssignments()->with(['crew', 'rank'])->get()
                ->sortBy(fn ($a) => [$a->rank->department === 'deck' ? 1 : ($a->rank->department === 'engine' ? 2 : 3), $a->rank->sort_order]),
        ];

        $data += match ($tab) {
            'movement'    => ['items' => $crew->assignments()->with(['vessel', 'rank', 'contract', 'signOnPort', 'signOffPort'])->latest('planned_sign_on')->get()],
            'sea-service' => ['items' => $crew->seaServices()->with(['rank', 'vesselType'])->orderByDesc('sign_on_date')->get()],
            'evaluation'  => ['items' => $crew->appraisals()->with('assignment.vessel')->latest('appraisal_date')->get()],
            'medical'     => ['items' => $crew->medicals()->with('clinic')->orderByDesc('exam_date')->get()],
            default       => [],
        };

        return view('fleet.crew', $data);
    }

    // ================================================================
    // HELPER
    // ================================================================

    /** Ringkasan kondisi satu kapal: crew, compliance, overdue, EOC, vacant. */
    protected function vesselSummary(Vessel $vessel): array
    {
        $rows = $vessel->onboardAssignments
            ->load(['crew.certificates.certificateType', 'crew.documents.documentType', 'crew.medicals', 'crew.nationality', 'rank', 'signOnPort'])
            ->map(fn (Assignment $a) => [
                'assignment' => $a,
                'crew'       => $a->crew,
                'rank'       => $a->rank,
                'compliance' => $this->compliance->evaluate($a->crew, $a->rank_id, $vessel->vessel_type_id),
                'contract'   => $this->compliance->contractInfo($a, self::EOC_DAYS),
            ])
            ->sortBy(fn ($r) => [$r['rank']?->department === 'deck' ? 1 : ($r['rank']?->department === 'engine' ? 2 : 3), $r['rank']?->sort_order ?? 99])
            ->values();

        $required = (int) $vessel->manningScales->sum('required_count');

        return [
            'rows'     => $rows,
            'onboard'  => $rows->count(),
            'required' => $required,
            'vacant'   => (int) $vessel->manningComparison()->sum('vacant'),
            'officers' => $rows->filter(fn ($r) => $r['rank']?->is_officer)->count(),
            'problems' => $rows->filter(fn ($r) => $r['compliance']['problems'] > 0)->values(),
            'warnings' => $rows->filter(fn ($r) => ! $r['compliance']['problems'] && $r['compliance']['warnings'] > 0)->values(),
            'overdue'  => $rows->filter(fn ($r) => $r['contract']['overdue'] > 0)->sortByDesc(fn ($r) => $r['contract']['overdue'])->values(),
            'eoc'      => $rows->filter(fn ($r) => $r['contract']['close_eoc'])->sortBy(fn ($r) => $r['contract']['days_left'])->values(),
        ];
    }

    /** Training matrix: baris = crew onboard, kolom = sertifikat wajib di kapal ini. */
    protected function trainingMatrix(Vessel $vessel, Collection $rows): array
    {
        $columns = collect();
        foreach ($rows as $r) {
            foreach ($r['compliance']['mandatory'] as $req) {
                $columns->put($req['group'].'|'.$req['name'], ['group' => $req['group'], 'name' => $req['name'], 'code' => $req['code']]);
            }
        }
        $order = ['Sertifikat Wajib (Matrix)' => 1, 'Dokumen Wajib' => 2, 'Medical' => 3];
        $columns = $columns->sortBy(fn ($c) => [$order[$c['group']] ?? 9, $c['name']]);

        $cells = $rows->map(fn ($r) => $r['compliance']['mandatory']->keyBy(fn ($req) => $req['group'].'|'.$req['name']));

        return ['columns' => $columns, 'cells' => $cells, 'rows' => $rows];
    }

    protected function picOptions(): Collection
    {
        return FleetGroupController::eligibleUsers();
    }

    protected function date(?string $value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : $default->startOfDay();
        } catch (\Throwable) {
            return $default->startOfDay();
        }
    }
}
