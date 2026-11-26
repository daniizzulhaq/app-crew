<?php

namespace App\Http\Controllers\Vessels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vessels\VesselRequest;
use App\Models\Country;
use App\Models\Principal;
use App\Models\Vessel;
use App\Models\VesselType;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class VesselController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:vessels.view', only: ['index', 'show']),
            new Middleware('permission:vessels.create', only: ['create', 'store']),
            new Middleware('permission:vessels.edit', only: ['edit', 'update']),
            new Middleware('permission:vessels.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $vessels = Vessel::query()
            ->with(['vesselType', 'principal', 'flag'])
            ->withCount('onboardAssignments')
            ->withSum('manningScales', 'required_count')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('imo_number', 'like', "%$s%")))
            ->when($request->vessel_type_id, fn ($q, $v) => $q->where('vessel_type_id', $v))
            ->when($request->principal_id, fn ($q, $v) => $q->where('principal_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('vessels.vessels.index', $this->options() + ['vessels' => $vessels]);
    }

    public function create(): View
    {
        return view('vessels.vessels.form', $this->options() + ['vessel' => new Vessel(['status' => 'active'])]);
    }

    public function store(VesselRequest $request): RedirectResponse
    {
        $vessel = Vessel::create($this->data($request));

        return redirect()->route('vessels.vessels.show', $vessel)->with('success', __('Kapal :value1 berhasil ditambahkan. Lengkapi manning scale-nya.', ['value1' => $vessel->name]));
    }

    public function show(Vessel $vessel): View
    {
        $vessel->load(['vesselType', 'principal', 'flag']);

        return view('vessels.vessels.show', [
            'vessel'     => $vessel,
            'comparison' => $vessel->manningComparison(),
            'history'    => $vessel->assignments()->with(['crew', 'rank', 'signOnPort', 'signOffPort'])
                ->whereIn('status', ['onboard', 'completed'])->orderByDesc('sign_on_date')->paginate(15),
            'upcoming'   => $vessel->assignments()->with(['crew', 'rank'])->whereIn('status', ['proposed', 'approved'])->orderBy('planned_sign_on')->get(),
        ]);
    }

    public function edit(Vessel $vessel): View
    {
        return view('vessels.vessels.form', $this->options() + ['vessel' => $vessel]);
    }

    public function update(VesselRequest $request, Vessel $vessel): RedirectResponse
    {
        $vessel->update($this->data($request));

        return redirect()->route('vessels.vessels.show', $vessel)->with('success', __('Data kapal berhasil diperbarui.'));
    }

    public function destroy(Vessel $vessel): RedirectResponse
    {
        if ($vessel->assignments()->exists()) {
            return back()->with('error', __('Kapal memiliki riwayat penempatan sehingga tidak dapat dihapus. Ubah status menjadi "Dijual" sebagai gantinya.'));
        }

        try {
            $vessel->delete();
        } catch (QueryException) {
            return back()->with('error', __('Kapal tidak dapat dihapus karena masih digunakan.'));
        }

        return redirect()->route('vessels.vessels.index')->with('success', __('Kapal berhasil dihapus.'));
    }

    /** Fleet kapal hanya boleh diatur oleh user dengan permission vessel-pics.edit. */
    protected function data(VesselRequest $request): array
    {
        $data = $request->validated();
        if (! $request->user()->can('vessel-pics.edit')) {
            unset($data['fleet_id']);
        }

        return $data;
    }

    protected function options(): array
    {
        return [
            'fleets'      => \App\Models\Fleet::active()->with('manager')->orderBy('name')->get()
                ->mapWithKeys(fn ($f) => [$f->id => $f->name.($f->manager ? ' — '.$f->manager->name : '')])->all(),
            'vesselTypes' => VesselType::active()->orderBy('name')->pluck('name', 'id')->all(),
            'principals'  => Principal::active()->orderBy('name')->pluck('name', 'id')->all(),
            'countries'   => Country::orderBy('name')->pluck('name', 'id')->all(),
        ];
    }
}
