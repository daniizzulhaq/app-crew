<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Travel\TravelRequestRequest;
use App\Models\Assignment;
use App\Models\Crew;
use App\Models\TravelRequest;
use App\Support\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Travel Request: dari penempatan (join kapal) atau sign off (pulang). Diajukan -> Dipesan -> Selesai.
 */
class TravelRequestController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:travel-requests.view', only: ['index', 'show']),
            new Middleware('permission:travel-requests.create', only: ['create', 'store']),
            new Middleware('permission:travel-requests.edit', only: ['edit', 'update', 'changeStatus']),
            new Middleware('permission:travel-requests.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = TravelRequest::query()
            ->with(['crew', 'assignment.vessel'])
            ->withCount(['tickets', 'hotels', 'visas'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('request_no', 'like', "%$s%")->orWhere('destination', 'like', "%$s%")
                ->orWhereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%"))))
            ->orderByRaw("CASE status WHEN 'submitted' THEN 1 WHEN 'booked' THEN 2 ELSE 3 END")
            ->orderBy('travel_date')
            ->paginate(20)->withQueryString();

        return view('travel.requests.index', [
            'items'        => $items,
            'statusCounts' => TravelRequest::selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        $assignment = $request->assignment_id ? Assignment::with(['vessel', 'signOnPort', 'crew'])->find($request->assignment_id) : null;
        $purpose = $request->purpose ?? __('join');

        $tr = new TravelRequest([
            'crew_id'       => $assignment?->crew_id ?? $request->crew_id,
            'assignment_id' => $assignment?->id,
            'purpose'       => $purpose,
            'origin'        => $purpose === 'join' ? ($assignment?->crew?->city ?? 'Jakarta') : null,
            'destination'   => $purpose === 'sign_off' ? ($assignment?->crew?->city ?? 'Jakarta') : null,
            'travel_date'   => $assignment ? ($purpose === 'join' ? $assignment->planned_sign_on->copy()->subDay() : $assignment->end_date) : today()->addWeek(),
        ]);

        return view('travel.requests.form', $this->options() + ['travelRequest' => $tr]);
    }

    public function store(TravelRequestRequest $request): RedirectResponse
    {
        $tr = TravelRequest::create($request->validated() + ['status' => 'submitted', 'created_by' => auth()->id()]);

        return redirect()->route('travel.requests.show', $tr)->with('success', __('Travel request :value1 berhasil diajukan.', ['value1' => $tr->request_no]));
    }

    public function show(TravelRequest $travelRequest): View
    {
        $travelRequest->load(['crew.rank', 'assignment.vessel', 'creator', 'tickets.currency', 'tickets.agent', 'hotels.currency', 'visas.currency', 'visas.country']);

        return view('travel.requests.show', ['tr' => $travelRequest]);
    }

    public function edit(TravelRequest $travelRequest): View
    {
        return view('travel.requests.form', $this->options() + ['travelRequest' => $travelRequest]);
    }

    public function update(TravelRequestRequest $request, TravelRequest $travelRequest): RedirectResponse
    {
        $travelRequest->update($request->validated());

        return redirect()->route('travel.requests.show', $travelRequest)->with('success', __('Travel request diperbarui.'));
    }

    public function changeStatus(Request $request, TravelRequest $travelRequest): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(Options::keys('travel_status'))]]);

        if ($request->status === 'booked' && ! $travelRequest->tickets()->exists()) {
            return back()->with('error', __('Tambahkan minimal satu tiket sebelum menandai Dipesan.'));
        }

        $travelRequest->update(['status' => $request->status]);

        return back()->with('success', __('Status travel request: :status', ['status' => Options::label('travel_status', $request->status)]).'.');
    }

    public function destroy(TravelRequest $travelRequest): RedirectResponse
    {
        if ($travelRequest->tickets()->exists() || $travelRequest->hotels()->exists()) {
            return back()->with('error', __('Travel request sudah memiliki tiket/hotel. Ubah status menjadi Batal sebagai gantinya.'));
        }
        $travelRequest->delete();

        return redirect()->route('travel.requests.index')->with('success', __('Travel request dihapus.'));
    }

    protected function options(): array
    {
        return [
            'crews'       => Crew::whereNot('status', 'inactive')->orderBy('full_name')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name"]),
            'assignments' => Assignment::with(['crew', 'vessel'])->whereIn('status', ['approved', 'onboard', 'completed'])->latest()->limit(200)->get()
                ->mapWithKeys(fn ($a) => [$a->id => "$a->assignment_no · {$a->crew->full_name} · {$a->vessel->name}"]),
        ];
    }
}
