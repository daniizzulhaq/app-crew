<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crew\CrewRequest;
use App\Models\Country;
use App\Models\Crew;
use App\Models\CrewRecordReview;
use App\Models\Principal;
use App\Models\Rank;
use App\Models\Vessel;
use App\Services\ExpiryService;
use App\Support\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class CrewController extends Controller implements HasMiddleware
{
    public const TABS = [
        'profile' => 'Profil',
        'families' => 'Keluarga',
        'banks' => 'Rekening Bank',
        'documents' => 'Dokumen',
        'certificates' => 'Sertifikat',
        'medicals' => 'Medical',
        'sea-services' => 'Riwayat Berlayar',
        'assignments' => 'Penempatan & Kontrak',
        'trainings' => 'Training',
        'appraisals' => 'Penilaian',
        'logs' => 'Log Aktivitas',
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:crews.view', only: ['index', 'show']),
            new Middleware('permission:crews.create', only: ['create', 'store']),
            new Middleware('permission:crews.edit', only: ['edit', 'update']),
            new Middleware('permission:crews.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $crews = Crew::query()
            ->with(['rank', 'activeAssignment.vessel.principal', 'nationality'])
            ->search($request->q)
            ->when($request->rank_id, fn ($q, $v) => $q->where('rank_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->vessel_id, fn ($q, $v) => $q->whereHas('assignments', fn ($a) => $a->whereIn('status', Crew::ACTIVE_ASSIGNMENT_STATUSES)->where('vessel_id', $v)))
            ->when($request->principal_id, fn ($q, $v) => $q->whereHas('assignments', fn ($a) => $a->whereIn('status', Crew::ACTIVE_ASSIGNMENT_STATUSES)->whereHas('vessel', fn ($ve) => $ve->where('principal_id', $v))))
            ->when($request->department, fn ($q, $v) => $q->whereHas('rank', fn ($r) => $r->where('department', $v)))
            ->orderBy('full_name')
            ->paginate(20)->withQueryString();

        $statusCounts = Crew::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('crew.crews.index', [
            'crews' => $crews,
            'statusCounts' => $statusCounts,
            'ranks' => Rank::active()->ordered()->get()->mapWithKeys(fn ($r) => [$r->id => "$r->code - $r->name"]),
            'vessels' => Vessel::active()->orderBy('name')->pluck('name', 'id'),
            'principals' => Principal::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        return view('crew.crews.form', $this->formOptions() + [
            'crew' => new Crew(['status' => 'standby', 'gender' => 'male', 'joined_at' => today(), 'nationality_id' => Country::where('code', 'ID')->value('id')]),
            'nextOfKin' => null,
        ]);
    }

    public function store(CrewRequest $request): RedirectResponse
    {
        $crew = $this->saveCrew($request, new Crew);

        return redirect()->route('crew.crews.show', $crew)->with('success', __('Crew :value1 (:value2) berhasil ditambahkan.', ['value1' => $crew->full_name, 'value2' => $crew->crew_no]));
    }

    public function show(Request $request, Crew $crew): View
    {
        $tab = array_key_exists($request->tab, self::TABS) ? $request->tab : 'profile';

        $crew->load(['rank', 'nationality', 'activeAssignment.vessel', 'activeBlacklist', 'latestMedical']);

        $data = ['crew' => $crew, 'tab' => $tab, 'tabs' => self::TABS];

        $data += CrewRecordController::options($tab);
        $data += match ($tab) {
            'families' => ['items' => $crew->families()->orderByDesc('is_next_of_kin')->get()],
            'banks' => ['items' => $crew->bankAccounts()->with(['bank', 'currency'])->get()],
            'documents' => ['items' => $crew->documents()->with('documentType')->orderBy('document_type_id')->orderByDesc('expiry_date')->get()],
            'certificates' => ['items' => $crew->certificates()->with('certificateType')->get()->sortBy('certificateType.name')],
            'medicals' => ['items' => $crew->medicals()->with('clinic')->orderByDesc('exam_date')->get()],
            'sea-services' => ['items' => $crew->seaServices()->with(['rank', 'vesselType'])->orderByDesc('sign_on_date')->get()],
            'assignments' => ['items' => $crew->assignments()->with(['vessel', 'rank', 'contract.currency', 'signOnPort', 'signOffPort'])->latest('planned_sign_on')->get()],
            'trainings' => ['items' => $crew->trainingParticipations()->with(['schedule.course.provider', 'crewCertificate'])->get()->sortByDesc('schedule.start_date')],
            'appraisals' => ['items' => $crew->appraisals()->with('assignment.vessel')->latest('appraisal_date')->get()],
            'logs' => ['items' => Activity::with('causer')
                ->where(fn ($q) => $q->where(fn ($w) => $w->where('subject_type', Crew::class)->where('subject_id', $crew->id))
                    ->orWhere('properties->crew_id', $crew->id))
                ->latest('id')->paginate(20, ['*'], 'page')->withQueryString()],
            default => ['stats' => [
                'sea_days' => $crew->seaServices()->get()->sum(fn ($s) => $s->days),
                'contracts' => $crew->assignments()->where('status', 'completed')->count(),
                'avg_score' => round((float) $crew->appraisals()->avg('average_score'), 2),
                'expiring' => app(ExpiryService::class)->items(['q' => $crew->crew_no])->count(),
            ], 'nextOfKin' => $crew->families()->where('is_next_of_kin', true)->first()],
        };

        if (in_array($tab, ['documents', 'certificates', 'medicals'])) {
            $data['items']->load('reviewer');
            $data['reviews'] = CrewRecordReview::with('reviewer')->where('record_type', $tab)
                ->whereIn('record_id', $data['items']->pluck('id'))->latest('id')->get()->groupBy('record_id');
        }

        return view('crew.crews.show', $data);
    }

    public function edit(Crew $crew): View
    {
        return view('crew.crews.form', $this->formOptions() + [
            'crew' => $crew,
            'nextOfKin' => $crew->families()->where('is_next_of_kin', true)->first(),
        ]);
    }

    public function update(CrewRequest $request, Crew $crew): RedirectResponse
    {
        $this->saveCrew($request, $crew);

        return redirect()->route('crew.crews.show', $crew)->with('success', __('Data crew berhasil diperbarui.'));
    }

    protected function saveCrew(CrewRequest $request, Crew $crew): Crew
    {
        $data = $request->safe()->except(['photo', 'nok']);
        $nok = $request->validated('nok') ?? [];
        $previousPhoto = $crew->photo;

        // Status onboard & blacklist tidak boleh ditimpa dari form profil
        if (in_array($crew->status, ['onboard', 'blacklisted'])) {
            unset($data['status']);
        }

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('crews/photos', 'public');
        }

        try {
            DB::transaction(function () use ($crew, $data, $nok) {
                $crew->fill($data)->save();
                if (filled($nok['name'] ?? null)) {
                    $record = $crew->families()->where('is_next_of_kin', true)->firstOrNew();
                    $record->fill($nok + ['is_next_of_kin' => true])->save();
                    $crew->families()->whereKeyNot($record->id)->update(['is_next_of_kin' => false]);
                }
            });
        } catch (\Throwable $exception) {
            if (isset($data['photo'])) {
                Storage::disk('public')->delete($data['photo']);
            }
            throw $exception;
        }

        if (isset($data['photo']) && $previousPhoto) {
            Storage::disk('public')->delete($previousPhoto);
        }

        return $crew;
    }

    public function destroy(Crew $crew): RedirectResponse
    {
        if ($crew->hasActiveAssignment()) {
            return back()->with('error', __('Crew memiliki penempatan aktif dan tidak dapat dihapus.'));
        }
        $crew->delete();

        return redirect()->route('crew.crews.index')->with('success', __('Crew :value1 berhasil dihapus (diarsipkan).', ['value1' => $crew->full_name]));
    }

    protected function formOptions(): array
    {
        return [
            'ranks' => Rank::active()->ordered()->get()->mapWithKeys(fn ($r) => [$r->id => "$r->code - $r->name"]),
            'countries' => Country::orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => $c->nationality ?: $c->name]),
            'statuses' => collect(Options::get('crew_status'))->only(['standby', 'leave', 'inactive'])->all(),
        ];
    }
}
