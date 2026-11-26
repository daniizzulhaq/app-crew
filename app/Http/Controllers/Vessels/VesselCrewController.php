<?php

namespace App\Http\Controllers\Vessels;

use App\Http\Controllers\Controller;
use App\Models\Vessel;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Crew list per kapal: crew onboard vs manning scale, posisi kosong ditandai.
 */
class VesselCrewController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:vessel-crew.view')];
    }

    public function index(Request $request): View
    {
        $vessels = Vessel::query()
            ->with(['vesselType', 'principal', 'manningScales.rank', 'onboardAssignments.rank', 'onboardAssignments.crew', 'onboardAssignments.contract'])
            ->when($request->principal_id, fn ($q, $v) => $q->where('principal_id', $v))
            ->active()->orderBy('name')->get()
            ->map(function ($v) {
                $cmp = $v->manningComparison();
                $v->required_total = $cmp->sum('required');
                $v->onboard_total = $v->onboardAssignments->count();
                $v->vacant_total = $cmp->sum('vacant');

                return $v;
            });

        return view('vessels.crew.index', [
            'vessels'    => $vessels,
            'principals' => \App\Models\Principal::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Vessel $vessel): View
    {
        $vessel->load(['vesselType', 'principal', 'flag']);

        return view('vessels.crew.show', [
            'vessel'     => $vessel,
            'comparison' => $vessel->manningComparison(),
            'history'    => $vessel->assignments()->with(['crew', 'rank', 'signOnPort', 'signOffPort'])
                ->where('status', 'completed')->orderByDesc('sign_off_date')->paginate(20),
        ]);
    }
}
