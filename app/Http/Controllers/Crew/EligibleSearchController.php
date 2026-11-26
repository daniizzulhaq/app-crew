<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\CertificateMatrix;
use App\Models\Crew;
use App\Models\Rank;
use App\Models\VesselType;
use App\Services\EligibilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Search Eligible Crew: rank + jenis kapal + rencana tanggal -> crew Standby yang lolos,
 * plus yang "hampir lolos" (maks. 3 kekurangan) beserta kekurangannya.
 */
class EligibleSearchController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:eligible-search.view')];
    }

    public function index(Request $request, EligibilityService $eligibility): View
    {
        $searched = $request->filled(['rank_id', 'vessel_type_id', 'sign_on']);
        $eligible = collect();
        $almost = collect();
        $required = collect();

        if ($searched) {
            $request->validate([
                'rank_id'        => ['required', 'exists:ranks,id'],
                'vessel_type_id' => ['required', 'exists:vessel_types,id'],
                'sign_on'        => ['required', 'date'],
                'duration'       => ['required', 'integer', 'between:1,24'],
            ], [], ['rank_id' => 'rank', 'vessel_type_id' => __('jenis kapal'), 'sign_on' => __('rencana sign on'), 'duration' => __('durasi')]);

            $signOn = Carbon::parse($request->sign_on);
            $signOff = $signOn->copy()->addMonths((int) $request->duration);
            $required = CertificateMatrix::requiredFor((int) $request->rank_id, (int) $request->vessel_type_id);

            $crews = Crew::standby()
                ->with(['rank', 'documents.documentType', 'certificates.certificateType', 'medicals', 'seaServices'])
                ->when(! $request->boolean('any_rank'), fn ($q) => $q->where('rank_id', $request->rank_id))
                ->get();

            foreach ($crews as $crew) {
                $result = $eligibility->check($crew, (int) $request->rank_id, (int) $request->vessel_type_id, $signOn, $signOff);
                $row = ['crew' => $crew, 'result' => $result];
                if ($result['eligible']) {
                    $eligible->push($row);
                } elseif (count($result['issues']) <= 3) {
                    $almost->push($row);
                }
            }

            $eligible = $eligible->sortByDesc(fn ($r) => $r['crew']->seaServices->sum(fn ($s) => $s->days))->values();
            $almost = $almost->sortBy(fn ($r) => count($r['result']['issues']))->values();
        }

        return view('crew.eligible.index', [
            'searched'    => $searched,
            'eligible'    => $eligible,
            'almost'      => $almost,
            'required'    => $required,
            'ranks'       => Rank::active()->ordered()->get()->mapWithKeys(fn ($r) => [$r->id => "$r->code - $r->name"]),
            'vesselTypes' => VesselType::active()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
