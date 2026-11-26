<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\WageScaleRequest;
use App\Models\Currency;
use App\Models\Principal;
use App\Models\Rank;
use App\Models\VesselType;
use App\Models\WageScale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class WageScaleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:wage-scales.view', only: ['index']),
            new Middleware('permission:wage-scales.create', only: ['create', 'store']),
            new Middleware('permission:wage-scales.edit', only: ['edit', 'update']),
            new Middleware('permission:wage-scales.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = WageScale::query()
            ->with(['rank', 'principal', 'vesselType', 'currency'])
            ->join('ranks', 'ranks.id', '=', 'wage_scales.rank_id')
            ->when($request->principal_id === 'general', fn ($q) => $q->whereNull('principal_id'))
            ->when($request->principal_id && $request->principal_id !== 'general', fn ($q) => $q->where('principal_id', $request->principal_id))
            ->when($request->vessel_type_id, fn ($q, $v) => $q->where('vessel_type_id', $v))
            ->when($request->department, fn ($q, $v) => $q->where('ranks.department', $v))
            ->orderByRaw("CASE ranks.department WHEN 'deck' THEN 1 WHEN 'engine' THEN 2 ELSE 3 END")
            ->orderBy('ranks.sort_order')->orderByDesc('effective_date')
            ->select('wage_scales.*')
            ->paginate(30)->withQueryString();

        return view('payroll.wage-scales.index', $this->options() + ['items' => $items]);
    }

    public function create(): View
    {
        return view('payroll.wage-scales.form', $this->options() + ['item' => new WageScale([
            'is_active' => true, 'effective_date' => today()->startOfYear(), 'currency_id' => Currency::where('code', 'USD')->value('id'),
        ])]);
    }

    public function store(WageScaleRequest $request): RedirectResponse
    {
        WageScale::create($request->validated());

        return redirect()->route('payroll.wage-scales.index')->with('success', __('Wage scale berhasil ditambahkan.'));
    }

    public function edit(WageScale $wageScale): View
    {
        return view('payroll.wage-scales.form', $this->options() + ['item' => $wageScale]);
    }

    public function update(WageScaleRequest $request, WageScale $wageScale): RedirectResponse
    {
        $wageScale->update($request->validated());

        return redirect()->route('payroll.wage-scales.index')->with('success', __('Wage scale berhasil diperbarui.'));
    }

    public function destroy(WageScale $wageScale): RedirectResponse
    {
        $wageScale->delete();

        return back()->with('success', __('Wage scale dihapus.'));
    }

    protected function options(): array
    {
        return [
            'ranks'       => Rank::active()->ordered()->get()->mapWithKeys(fn ($r) => [$r->id => "$r->code - $r->name"]),
            'principals'  => Principal::orderBy('name')->pluck('name', 'id'),
            'vesselTypes' => VesselType::orderBy('name')->pluck('name', 'id'),
            'currencies'  => Currency::active()->orderBy('code')->pluck('code', 'id'),
        ];
    }
}
