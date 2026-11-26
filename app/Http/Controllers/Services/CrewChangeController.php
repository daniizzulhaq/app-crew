<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Crew;
use App\Services\EligibilityService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Crew Change Planning: crew yang kontraknya berakhir dalam 30/60 hari + calon pengganti (relief).
 */
class CrewChangeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:crew-change.view')];
    }

    public function index(Request $request, EligibilityService $eligibility): View
    {
        $days = in_array((int) $request->days, [30, 60, 90]) ? (int) $request->days : 60;
        $limit = today()->addDays($days);

        $rows = Assignment::query()
            ->with(['crew', 'vessel.vesselType', 'rank', 'contract', 'reliefs' => fn ($q) => $q->whereIn('status', ['proposed', 'approved', 'onboard'])->with('crew')])
            ->where('status', 'onboard')
            ->get()
            ->filter(fn ($a) => $a->end_date && $a->end_date->lte($limit))
            ->sortBy(fn ($a) => $a->end_date)
            ->values()
            ->map(function ($a) use ($eligibility) {
                $relief = $a->reliefs->first();
                $candidates = collect();
                if (! $relief) {
                    // Kandidat: crew Standby dengan rank sama yang lolos cek kelayakan untuk 9 bulan setelah tanggal relief
                    $signOn = $a->end_date->copy()->max(today());
                    $signOff = $signOn->copy()->addMonths($a->contract?->duration_months ?: 9);
                    $candidates = Crew::standby()->where('rank_id', $a->rank_id)->limit(30)->get()
                        ->filter(fn ($c) => $eligibility->check($c, $a->rank_id, $a->vessel->vessel_type_id, $signOn, $signOff)['eligible'])
                        ->take(5)->values();
                }

                return ['assignment' => $a, 'relief' => $relief, 'candidates' => $candidates, 'days_left' => (int) today()->diffInDays($a->end_date, false)];
            });

        return view('services.crew-change.index', ['rows' => $rows, 'days' => $days]);
    }
}
