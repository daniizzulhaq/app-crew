<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Crew;
use App\Models\PayrollPeriod;
use App\Models\TravelRequest;
use App\Models\Vessel;
use App\Services\ExpiryService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

/**
 * Dashboard: crew per status, posisi kosong, dokumen expired/akan expired, kontrak berakhir <= 30 hari,
 * penempatan & payroll menunggu approval, travel yang belum dipesan.
 */
class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:dashboard.view')];
    }

    public function __invoke(ExpiryService $expiry): View
    {
        $user = auth()->user();
        $can = fn ($p) => $user->can($p);

        $data = [
            'crewByStatus' => Crew::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status'),
            'crewTotal'    => Crew::count(),
        ];

        if ($can('vessel-crew.view') || $can('vessels.view')) {
            $vessels = Vessel::active()->with(['manningScales.rank', 'onboardAssignments.rank', 'onboardAssignments.crew', 'onboardAssignments.contract'])->get();
            $data['vesselTotal'] = $vessels->count();
            $data['fleetSnapshot'] = $vessels->map(function (Vessel $vessel) {
                $comparison = $vessel->manningComparison();

                return [
                    'vessel' => $vessel,
                    'onboard' => $vessel->onboardAssignments->count(),
                    'required' => $comparison->sum('required'),
                    'vacant' => $comparison->sum('vacant'),
                ];
            })->sortByDesc('vacant')->values();
            $data['vacancies'] = $vessels->map(fn ($v) => ['vessel' => $v, 'rows' => $v->manningComparison()->where('vacant', '>', 0)])
                ->filter(fn ($v) => $v['rows']->isNotEmpty())->values();
            $data['vacantTotal'] = $data['vacancies']->sum(fn ($v) => $v['rows']->sum('vacant'));
        }

        if ($can('expiry.view') || $can('crews.view')) {
            $summary = $expiry->summary();
            $data['expiry'] = $summary;
        }

        if ($can('contracts.view') || $can('assignments.view') || $can('crew-change.view')) {
            $data['endingContracts'] = Assignment::with(['crew', 'vessel', 'rank', 'contract', 'reliefs'])
                ->where('status', 'onboard')->get()
                ->filter(fn ($a) => $a->end_date && $a->end_date->lte(today()->addDays(30)))
                ->sortBy(fn ($a) => $a->end_date)->values();
        }

        if ($can('assignments.view')) {
            $data['pendingAssignments'] = Assignment::with(['crew', 'vessel', 'rank'])->where('status', 'proposed')->oldest()->get();
            $data['readyToSignOn'] = Assignment::where('status', 'approved')->count();
        }

        if ($can('payrolls.view')) {
            $data['pendingPayrolls'] = PayrollPeriod::withCount('items')->whereIn('status', ['draft', 'approved'])->orderByDesc('year')->orderByDesc('month')->get();
        }

        if ($can('travel-requests.view')) {
            $data['unbookedTravel'] = TravelRequest::with(['crew', 'assignment.vessel'])->where('status', 'submitted')->orderBy('travel_date')->get();
        }

        if ($can('activity-logs.view')) {
            $data['recentActivities'] = Activity::with('causer')->latest('id')->limit(8)->get();
        }

        return view('dashboard', $data);
    }
}
