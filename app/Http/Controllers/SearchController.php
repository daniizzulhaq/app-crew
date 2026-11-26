<?php

namespace App\Http\Controllers;

use App\Models\Crew;
use App\Models\Vessel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pencarian cepat di topbar: crew (nama, no. crew, telepon, email, no. dokumen) dan kapal (nama, IMO).
 * Hasil mengikuti hak akses user: kapal di modul Fleet hanya yang menjadi tanggung jawabnya.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->q);
        $user = $request->user();
        $result = ['crews' => [], 'vessels' => []];

        if (mb_strlen($q) < 2) {
            return response()->json($result);
        }

        if ($user->can('crews.view')) {
            $result['crews'] = Crew::query()->search($q)
                ->with(['rank', 'activeAssignment.vessel'])
                ->orderBy('full_name')->limit(6)->get()
                ->map(fn (Crew $c) => [
                    'title'    => $c->full_name,
                    'subtitle' => collect([$c->crew_no, $c->rank?->code, $c->status_label, $c->activeAssignment?->vessel?->name])->filter()->implode(' · '),
                    'initials' => $c->initials,
                    'url'      => route('crew.crews.show', $c),
                ]);
        }

        $vesselQuery = fn () => Vessel::query()->with(['vesselType', 'fleet'])
            ->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('imo_number', 'like', "%$q%"))
            ->orderBy('name')->limit(5);

        if ($user->can('fleet.view')) {
            $vessels = $vesselQuery()->visibleTo($user)->get();
            $route = fn ($v) => route('fleet.vessel', $v);
        } elseif ($user->can('vessels.view')) {
            $vessels = $vesselQuery()->get();
            $route = fn ($v) => route('vessels.vessels.show', $v);
        }

        if (isset($vessels)) {
            $result['vessels'] = $vessels->map(fn (Vessel $v) => [
                'title'    => $v->name,
                'subtitle' => collect(['IMO '.$v->imo_number, $v->vesselType?->name, $v->fleet?->name])->filter()->implode(' · '),
                'url'      => $route($v),
            ]);
        }

        return response()->json($result);
    }
}
