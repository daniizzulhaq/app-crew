<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\CashAdvanceRequest;
use App\Models\CashAdvance;
use App\Models\Crew;
use App\Models\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/** Cash Advance (kasbon): yang belum lunas otomatis menjadi potongan di payroll berikutnya. */
class CashAdvanceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:cash-advances.view', only: ['index']),
            new Middleware('permission:cash-advances.create', only: ['create', 'store']),
            new Middleware('permission:cash-advances.edit', only: ['edit', 'update']),
            new Middleware('permission:cash-advances.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $items = CashAdvance::query()
            ->with(['crew.rank', 'currency', 'deductionLines.item.period'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('advance_no', 'like', "%$s%")
                ->orWhereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%"))))
            ->latest('advance_date')->paginate(20)->withQueryString();

        return view('payroll.cash-advances.index', [
            'items'       => $items,
            'outstanding' => CashAdvance::outstanding()->with('currency')->get()->groupBy('currency.code')->map(fn ($g) => $g->sum(fn ($a) => $a->remaining)),
        ]);
    }

    public function create(Request $request): View
    {
        return view('payroll.cash-advances.form', $this->options() + ['item' => new CashAdvance([
            'crew_id' => $request->crew_id, 'advance_date' => today(), 'currency_id' => Currency::where('code', 'USD')->value('id'),
        ])]);
    }

    public function store(CashAdvanceRequest $request): RedirectResponse
    {
        $adv = CashAdvance::create($request->validated() + ['status' => 'unpaid', 'paid_amount' => 0]);

        return redirect()->route('payroll.cash-advances.index')->with('success', __('Kasbon :value1 dicatat. Akan dipotong otomatis pada payroll berikutnya.', ['value1' => $adv->advance_no]));
    }

    public function edit(CashAdvance $cashAdvance): View|RedirectResponse
    {
        if ($cashAdvance->status === 'settled') {
            return back()->with('error', __('Kasbon yang sudah lunas tidak dapat diubah.'));
        }

        return view('payroll.cash-advances.form', $this->options() + ['item' => $cashAdvance]);
    }

    public function update(CashAdvanceRequest $request, CashAdvance $cashAdvance): RedirectResponse
    {
        if ($cashAdvance->status === 'settled') {
            return back()->with('error', __('Kasbon yang sudah lunas tidak dapat diubah.'));
        }
        $data = $request->validated();
        if ((float) $cashAdvance->paid_amount > 0) {
            unset($data['crew_id'], $data['currency_id']);
        }
        $cashAdvance->update($data);
        $cashAdvance->applyPayment(0); // perbarui status

        return redirect()->route('payroll.cash-advances.index')->with('success', __('Kasbon diperbarui.'));
    }

    public function destroy(CashAdvance $cashAdvance): RedirectResponse
    {
        if ((float) $cashAdvance->paid_amount > 0 || $cashAdvance->deductionLines()->exists()) {
            return back()->with('error', __('Kasbon sudah dipotong di payroll dan tidak dapat dihapus.'));
        }
        $cashAdvance->delete();

        return back()->with('success', __('Kasbon dihapus.'));
    }

    protected function options(): array
    {
        return [
            'crews'      => Crew::whereNotIn('status', ['inactive'])->orderBy('full_name')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name"]),
            'currencies' => Currency::active()->orderBy('code')->pluck('code', 'id'),
        ];
    }
}
