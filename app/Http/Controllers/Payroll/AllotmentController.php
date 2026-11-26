<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\AllotmentRequest;
use App\Models\Allotment;
use App\Models\Bank;
use App\Models\Crew;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/** Allotment: pengiriman sebagian gaji ke keluarga. */
class AllotmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:allotments.view', only: ['index']),
            new Middleware('permission:allotments.create', only: ['create', 'store']),
            new Middleware('permission:allotments.edit', only: ['edit', 'update']),
            new Middleware('permission:allotments.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = Allotment::query()
            ->with(['crew.rank', 'bank'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('recipient_name', 'like', "%$s%")
                ->orWhereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%"))))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->active === '1'))
            ->latest()->paginate(20)->withQueryString();

        return view('payroll.allotments.index', ['items' => $items]);
    }

    public function create(Request $request): View
    {
        $crew = Crew::with('families')->find($request->crew_id);
        $nok = $crew?->families->firstWhere('is_next_of_kin', true);

        return view('payroll.allotments.form', $this->options() + ['item' => new Allotment([
            'crew_id' => $crew?->id, 'recipient_name' => $nok?->name, 'account_name' => $nok?->name,
            'relationship' => $nok ? \App\Support\Options::label('relationship', $nok->relationship) : null,
            'type' => 'percentage', 'value' => 50, 'is_active' => true,
        ])]);
    }

    public function store(AllotmentRequest $request): RedirectResponse
    {
        Allotment::create($request->validated());

        return redirect()->route('payroll.allotments.index')->with('success', __('Allotment berhasil ditambahkan.'));
    }

    public function edit(Allotment $allotment): View
    {
        return view('payroll.allotments.form', $this->options() + ['item' => $allotment]);
    }

    public function update(AllotmentRequest $request, Allotment $allotment): RedirectResponse
    {
        $allotment->update($request->validated());

        return redirect()->route('payroll.allotments.index')->with('success', __('Allotment berhasil diperbarui. Berlaku untuk payroll yang digenerate berikutnya.'));
    }

    public function destroy(Allotment $allotment): RedirectResponse
    {
        $allotment->delete();

        return back()->with('success', __('Allotment dihapus.'));
    }

    protected function options(): array
    {
        return [
            'crews' => Crew::whereNotIn('status', ['inactive'])->orderBy('full_name')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name"]),
            'banks' => Bank::active()->orderBy('name')->pluck('name', 'id'),
        ];
    }
}
