<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crew\CrewRecordController;
use App\Http\Requests\Crew\SeaServiceRequest;
use App\Models\Crew;
use App\Models\SeaServiceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Sea Service Records: internal (otomatis dari sign off) & eksternal (input manual).
 */
class SeaServiceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:sea-services.view', only: ['index']),
            new Middleware('permission:sea-services.create', only: ['create', 'store']),
            new Middleware('permission:sea-services.edit', only: ['edit', 'update']),
            new Middleware('permission:sea-services.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = SeaServiceRecord::query()
            ->with(['crew', 'rank', 'vesselType'])
            ->when($request->source, fn ($q, $v) => $q->where('source', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('vessel_name', 'like', "%$s%")->orWhere('company_name', 'like', "%$s%")
                ->orWhereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%"))))
            ->latest('sign_on_date')->paginate(25)->withQueryString();

        return view('services.sea-services.index', ['items' => $items]);
    }

    public function create(): View
    {
        return view('services.sea-services.form', $this->options() + ['record' => new SeaServiceRecord()]);
    }

    public function store(SeaServiceRequest $request): RedirectResponse
    {
        SeaServiceRecord::create($request->validated() + ['source' => 'external']);

        return redirect()->route('services.sea-services.index')->with('success', __('Riwayat berlayar eksternal berhasil ditambahkan.'));
    }

    public function edit(SeaServiceRecord $seaService): View
    {
        abort_if($seaService->source === 'internal', 403, __('Riwayat internal tidak dapat diubah manual.'));

        return view('services.sea-services.form', $this->options() + ['record' => $seaService]);
    }

    public function update(SeaServiceRequest $request, SeaServiceRecord $seaService): RedirectResponse
    {
        abort_if($seaService->source === 'internal', 403);
        $seaService->update($request->validated());

        return redirect()->route('services.sea-services.index')->with('success', __('Riwayat berlayar berhasil diperbarui.'));
    }

    public function destroy(SeaServiceRecord $seaService): RedirectResponse
    {
        abort_if($seaService->source === 'internal', 403);
        $seaService->delete();

        return back()->with('success', __('Riwayat berlayar dihapus.'));
    }

    protected function options(): array
    {
        return CrewRecordController::options('sea-services') + [
            'crewOptions' => Crew::orderBy('full_name')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name"]),
        ];
    }
}
