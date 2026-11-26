<?php

namespace App\Http\Controllers\Vessels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vessels\ManningScaleRequest;
use App\Models\ManningScale;
use App\Models\Rank;
use App\Models\Vessel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ManningScaleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:manning-scales.view', only: ['index']),
            new Middleware('permission:manning-scales.edit', only: ['edit', 'update']),
        ];
    }

    public function index(Request $request): View
    {
        $vessels = Vessel::query()
            ->with(['vesselType', 'principal'])
            ->withCount('manningScales')
            ->withSum('manningScales', 'required_count')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->active()->orderBy('name')->paginate(20)->withQueryString();

        return view('vessels.manning-scales.index', ['vessels' => $vessels]);
    }

    public function edit(Vessel $vessel): View
    {
        return view('vessels.manning-scales.edit', [
            'vessel'  => $vessel->load('vesselType'),
            'ranks'   => Rank::active()->ordered()->get(),
            'current' => $vessel->manningScales()->pluck('required_count', 'rank_id'),
            'others'  => Vessel::where('id', '!=', $vessel->id)->whereHas('manningScales')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(ManningScaleRequest $request, Vessel $vessel): RedirectResponse
    {
        // Salin dari kapal lain
        if ($request->filled('copy_from')) {
            $source = Vessel::findOrFail($request->copy_from);
            $scales = $source->manningScales()->pluck('required_count', 'rank_id')->all();
        } else {
            $scales = $request->validated('scales', []);
        }

        DB::transaction(function () use ($vessel, $scales) {
            $vessel->manningScales()->whereNotIn('rank_id', array_keys(array_filter($scales)))->get()->each->delete();
            foreach ($scales as $rankId => $count) {
                if ((int) $count > 0) {
                    ManningScale::updateOrCreate(['vessel_id' => $vessel->id, 'rank_id' => $rankId], ['required_count' => (int) $count]);
                }
            }
        });

        return redirect()->route('vessels.manning-scales.edit', $vessel)->with('success', __('Manning scale :value1 berhasil disimpan.', ['value1' => $vessel->name]));
    }
}
