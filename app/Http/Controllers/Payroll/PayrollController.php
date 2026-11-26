<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollLineRequest;
use App\Http\Requests\Payroll\PayrollPeriodRequest;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\Vessel;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Monthly Payroll: generate per periode (crew Onboard, prorata hari), komponen lain-lain & potongan,
 * status Draft -> Disetujui (Manager) -> Dibayar (terkunci).
 */
class PayrollController extends Controller implements HasMiddleware
{
    public function __construct(protected PayrollService $service)
    {
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:payrolls.view', only: ['index', 'show', 'item']),
            new Middleware('permission:payrolls.create', only: ['store', 'generate']),
            new Middleware('permission:payrolls.edit', only: ['addLine', 'removeLine', 'markPaid', 'reopen']),
            new Middleware('permission:payrolls.approve', only: ['approve']),
            new Middleware('permission:payrolls.delete', only: ['destroy']),
        ];
    }

    public function index(): View
    {
        $periods = PayrollPeriod::query()
            ->withCount('items')
            ->with(['approver', 'payer'])
            ->orderByDesc('year')->orderByDesc('month')
            ->paginate(24);

        $totals = PayrollItem::query()
            ->join('currencies', 'currencies.id', '=', 'payroll_items.currency_id')
            ->selectRaw('payroll_period_id, currencies.code, SUM(net_pay) total')
            ->groupBy('payroll_period_id', 'currencies.code')
            ->get()->groupBy('payroll_period_id');

        return view('payroll.payrolls.index', ['periods' => $periods, 'totals' => $totals]);
    }

    public function store(PayrollPeriodRequest $request): RedirectResponse
    {
        $period = PayrollPeriod::create($request->validated() + ['status' => 'draft']);
        $count = $this->service->generate($period);

        return redirect()->route('payroll.payrolls.show', $period)->with('success', __('Payroll :value1 dibuat: :value2 crew onboard.', ['value1' => $period->label, 'value2' => $count]));
    }

    public function show(Request $request, PayrollPeriod $payroll): View
    {
        $items = $payroll->items()
            ->with(['crew', 'vessel.principal', 'rank', 'currency', 'lines'])
            ->when($request->vessel_id, fn ($q, $v) => $q->where('vessel_id', $v))
            ->when($request->q, fn ($q, $s) => $q->whereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%")))
            ->get()
            ->sortBy(fn ($i) => [$i->vessel->name, $i->rank->sort_order]);

        return view('payroll.payrolls.show', [
            'period'       => $payroll->load(['generator', 'approver', 'payer']),
            'items'        => $items,
            'totals'       => $items->groupBy('currency.code')->map(fn ($g) => [
                'gross' => $g->sum('gross_pay'), 'additions' => $g->sum('total_additions'), 'deductions' => $g->sum('total_deductions'),
                'net' => $g->sum('net_pay'), 'allotment' => $g->sum('allotment_amount'), 'cash' => $g->sum('cash_to_crew'),
            ]),
            'missingWage'  => $payroll->isEditable() ? $this->service->missingWage($payroll) : collect(),
            'vessels'      => Vessel::whereIn('id', $payroll->items()->select('vessel_id'))->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function generate(PayrollPeriod $payroll): RedirectResponse
    {
        $count = $this->service->generate($payroll);

        return back()->with('success', __('Payroll digenerate ulang: :count crew. Komponen manual tetap dipertahankan.', ['count' => $count]));
    }

    public function item(PayrollItem $item): View
    {
        return view('payroll.payrolls.item', ['item' => $item->load(['period', 'crew.bankAccounts.bank', 'crew.allotments.bank', 'vessel', 'rank', 'currency', 'lines.cashAdvance', 'assignment.contract'])]);
    }

    public function addLine(PayrollLineRequest $request, PayrollItem $item): RedirectResponse
    {
        $this->service->addLine($item, $request->validated());

        return back()->with('success', __(':type ditambahkan.', ['type' => $request->type === 'addition' ? __('Tambahan') : __('Potongan')]));
    }

    public function removeLine(PayrollItem $item, int $line): RedirectResponse
    {
        $this->service->removeLine($item, $line);

        return back()->with('success', __('Komponen dihapus.'));
    }

    public function approve(PayrollPeriod $payroll): RedirectResponse
    {
        $this->service->approve($payroll);

        return back()->with('success', __('Payroll :value1 disetujui.', ['value1' => $payroll->label]));
    }

    public function reopen(PayrollPeriod $payroll): RedirectResponse
    {
        $this->service->reopen($payroll);

        return back()->with('success', __('Payroll dikembalikan ke Draft.'));
    }

    public function markPaid(PayrollPeriod $payroll): RedirectResponse
    {
        $this->service->markPaid($payroll);

        return back()->with('success', __('Payroll :value1 ditandai Dibayar dan dikunci. Potongan kasbon telah dibukukan.', ['value1' => $payroll->label]));
    }

    public function destroy(PayrollPeriod $payroll): RedirectResponse
    {
        $this->service->ensureDraft($payroll);
        $payroll->delete();

        return redirect()->route('payroll.payrolls.index')->with('success', __('Payroll draft dihapus.'));
    }
}
