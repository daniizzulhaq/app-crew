<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crew\ApplicantRequest;
use App\Models\Applicant;
use App\Models\Country;
use App\Models\Rank;
use App\Services\ApplicantConversionService;
use App\Support\Options;
use App\Support\PrivateFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicantController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:applicants.view', only: ['index', 'show']),
            new Middleware('permission:applicants.create', only: ['create', 'store']),
            new Middleware('permission:applicants.edit', only: ['edit', 'update', 'changeStatus', 'convert']),
            new Middleware('permission:applicants.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $applicants = Applicant::query()
            ->with(['appliedRank', 'crew'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->rank_id, fn ($q, $v) => $q->where('applied_rank_id', $v))
            ->latest('applied_at')->paginate(20)->withQueryString();

        return view('crew.applicants.index', [
            'applicants' => $applicants,
            'statusCounts' => Applicant::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status'),
            'ranks' => Rank::active()->ordered()->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        return view('crew.applicants.form', $this->options() + ['applicant' => new Applicant(['applied_at' => today()])]);
    }

    public function store(ApplicantRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('cv');
        if (isset($data['experience_entries'])) {
            $data['experience_entries'] = array_values($data['experience_entries']);
        }
        if ($request->hasFile('cv')) {
            $data['cv_path'] = $request->file('cv')->store('applicants', 'private');
        }
        $applicant = Applicant::create($data + ['status' => 'new']);

        return redirect()->route('crew.applicants.show', $applicant)->with('success', __('Pelamar berhasil ditambahkan dengan nomor identitas :value1.', ['value1' => $applicant->crew_no]));
    }

    public function show(Request $request, Applicant $applicant): View
    {
        $applicant->load(['appliedRank', 'nationality', 'crew']);
        $applicant->loadCount(['documents', 'certificates']);
        $tab = in_array($request->tab, ['documents', 'certificates']) ? $request->tab : 'profile';
        $data = ['applicant' => $applicant, 'tab' => $tab];
        if ($tab !== 'profile') {
            $data += CrewRecordController::options($tab);
            $data['items'] = $applicant->{$tab}()->with($tab === 'documents' ? 'documentType' : 'certificateType')->latest('id')->get();
        }

        return view('crew.applicants.show', $data);
    }

    public function edit(Applicant $applicant): View
    {
        return view('crew.applicants.form', $this->options() + ['applicant' => $applicant]);
    }

    public function update(ApplicantRequest $request, Applicant $applicant): RedirectResponse
    {
        $previousFile = $applicant->cv_path;
        $data = $request->safe()->except('cv');
        if (isset($data['experience_entries'])) {
            $data['experience_entries'] = array_values($data['experience_entries']);
        }
        if ($request->hasFile('cv')) {
            $data['cv_path'] = $request->file('cv')->store('applicants', 'private');
        }
        $applicant->update($data);
        if (isset($data['cv_path']) && $previousFile !== $data['cv_path']) {
            PrivateFiles::deleteAfterCommit($previousFile);
        }

        return redirect()->route('crew.applicants.show', $applicant)->with('success', __('Data pelamar berhasil diperbarui.'));
    }

    /** Baru -> Seleksi -> Interview -> Diterima/Ditolak */
    public function changeStatus(Request $request, Applicant $applicant): RedirectResponse
    {
        $request->validate([
            'status' => ['required', Rule::in(Options::keys('applicant_status'))],
            'interview_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $applicant->canMoveTo($request->status)) {
            return back()->with('error', __('Perubahan status dari :from ke :to tidak diizinkan.', ['from' => Options::label('applicant_status', $applicant->status), 'to' => Options::label('applicant_status', $request->status)]));
        }

        $applicant->update(array_filter([
            'status' => $request->status,
            'interview_at' => $request->interview_at ?? $applicant->interview_at,
            'notes' => $request->notes ?? $applicant->notes,
        ], fn ($v) => $v !== null));

        return back()->with('success', __('Status pelamar diubah menjadi :status.', ['status' => Options::label('applicant_status', $request->status)]));
    }

    /** Konversi pelamar Diterima menjadi crew (Standby). */
    public function convert(Applicant $applicant, ApplicantConversionService $conversion): RedirectResponse
    {
        if (! $applicant->canConvert()) {
            return back()->with('error', __('Hanya pelamar berstatus Diterima yang belum dikonversi yang dapat dijadikan crew.'));
        }

        $crew = $conversion->convert($applicant);

        return redirect()->route('crew.crews.show', $crew)
            ->with('success', __('Pelamar berhasil dijadikan kru :value1. Dokumen dan sertifikat ikut disalin ke profil kru.', ['value1' => $crew->crew_no]));
    }

    public function destroy(Applicant $applicant): RedirectResponse
    {
        DB::transaction(function () use ($applicant) {
            $applicant = Applicant::whereKey($applicant->id)->lockForUpdate()->firstOrFail();
            $paths = $applicant->documents()->pluck('file_path')
                ->merge($applicant->certificates()->pluck('file_path'))->push($applicant->cv_path);
            $applicant->delete();
            foreach ($paths as $path) {
                PrivateFiles::deleteAfterCommit($path);
            }
        });

        return redirect()->route('crew.applicants.index')->with('success', __('Data pelamar berhasil dihapus.'));
    }

    protected function options(): array
    {
        return [
            'ranks' => Rank::active()->ordered()->get()->mapWithKeys(fn ($r) => [$r->id => "$r->code - $r->name"]),
            'countries' => Country::orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => $c->nationality ?: $c->name]),
        ];
    }
}
