<?php

namespace App\Http\Controllers\Reports;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Crew;
use App\Models\Vessel;
use App\Support\Options;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Laporan umum crew & kapal (PDF / Excel).
 */
class ReportController extends Controller
{
    /** Daftar crew (mengikuti filter Crew List). */
    public function crews(Request $request)
    {
        abort_unless($request->user()->can('crews.view'), 403);

        $crews = Crew::query()
            ->with(['rank', 'nationality', 'activeAssignment.vessel.principal'])
            ->search($request->q)
            ->when($request->rank_id, fn ($q, $v) => $q->where('rank_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->vessel_id, fn ($q, $v) => $q->whereHas('assignments', fn ($a) => $a->whereIn('status', Crew::ACTIVE_ASSIGNMENT_STATUSES)->where('vessel_id', $v)))
            ->when($request->principal_id, fn ($q, $v) => $q->whereHas('assignments', fn ($a) => $a->whereIn('status', Crew::ACTIVE_ASSIGNMENT_STATUSES)->whereHas('vessel', fn ($ve) => $ve->where('principal_id', $v))))
            ->when($request->department, fn ($q, $v) => $q->whereHas('rank', fn ($r) => $r->where('department', $v)))
            ->orderBy('full_name')->get();

        $headings = [__('No. Crew'), __('Nama Lengkap'), 'Rank', __('Departemen'), __('Tgl Lahir'), __('Usia'), __('Kewarganegaraan'), __('Telepon'), 'Email', 'Status', __('Kapal'), 'Principal'];
        $rows = $crews->map(fn ($c) => [
            $c->crew_no, $c->full_name, $c->rank?->code, $c->rank?->department_label, $c->birth_date?->format('d/m/Y'), $c->age,
            $c->nationality?->nationality, $c->phone, $c->email, Options::label('crew_status', $c->status),
            $c->activeAssignment?->vessel?->name, $c->activeAssignment?->vessel?->principal?->name,
        ])->all();

        return $this->output($request->format, __('Daftar Crew'), $headings, $rows, 'daftar-crew', __('Total :count crew', ['count' => count($rows)]));
    }

    /** CV / profil crew PDF. */
    public function crewProfile(Request $request, Crew $crew)
    {
        abort_unless($request->user()->can('crews.view'), 403);

        $crew->load(['rank', 'nationality', 'families', 'documents.documentType', 'certificates.certificateType', 'medicals.clinic',
            'seaServices.rank', 'seaServices.vesselType', 'trainingParticipations.schedule.course']);

        return Pdf::loadView('pdf.crew-profile', ['crew' => $crew])->setPaper('a4')->stream("CV-{$crew->crew_no}.pdf");
    }

    /** Crew list per kapal PDF (untuk dikirim ke principal / port agent). */
    public function vesselCrew(Request $request, Vessel $vessel)
    {
        abort_unless($request->user()->can('vessel-crew.view'), 403);

        $vessel->load(['vesselType', 'principal', 'flag']);
        $assignments = $vessel->onboardAssignments()->with(['crew.nationality', 'crew.documents.documentType', 'rank'])->get()
            ->sortBy(fn ($a) => [$a->rank->department === 'deck' ? 1 : ($a->rank->department === 'engine' ? 2 : 3), $a->rank->sort_order]);

        return Pdf::loadView('pdf.vessel-crew', ['vessel' => $vessel, 'assignments' => $assignments, 'comparison' => $vessel->manningComparison()])
            ->setPaper('a4', 'landscape')->stream("CrewList-{$vessel->name}.pdf");
    }

    public static function output(?string $format, string $title, array $headings, array $rows, string $file, ?string $subtitle = null, array $footer = [])
    {
        $title = __($title);
        $headings = array_map(fn ($heading) => __($heading), $headings);
        $file .= '-'.now()->format('Ymd');

        if ($format === 'xlsx') {
            if ($footer) {
                $rows[] = [];
                foreach ($footer as $f) {
                    $rows[] = $f;
                }
            }

            return Excel::download(new ArrayExport($rows, $headings, $title), "$file.xlsx");
        }

        @ini_set('memory_limit', '1024M');

        return Pdf::loadView('pdf.table', compact('title', 'subtitle', 'headings', 'rows', 'footer'))
            ->setPaper('a4', count($headings) > 7 ? 'landscape' : 'portrait')
            ->stream("$file.pdf");
    }
}
