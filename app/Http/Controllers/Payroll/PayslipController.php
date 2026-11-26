<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/** Payslip: slip gaji PDF per crew (atau semua crew dalam satu periode). */
class PayslipController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:payslips.view')];
    }

    public function index(Request $request): View
    {
        $periods = PayrollPeriod::whereIn('status', ['approved', 'paid'])->orderByDesc('year')->orderByDesc('month')->get();
        $period = $periods->firstWhere('id', (int) $request->period_id) ?? $periods->first();

        $items = $period
            ? $period->items()->with(['crew', 'vessel', 'rank', 'currency'])
                ->when($request->q, fn ($q, $s) => $q->whereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%")))
                ->get()->sortBy('crew.full_name')
            : collect();

        return view('payroll.payslips.index', ['periods' => $periods, 'period' => $period, 'items' => $items]);
    }

    public function show(PayrollItem $item)
    {
        abort_if($item->period->status === 'draft', 403, __('Slip gaji hanya tersedia untuk payroll yang sudah disetujui.'));

        return $this->render(new \Illuminate\Database\Eloquent\Collection([$item]),"Payslip-{$item->period->year}-{$item->period->month}-{$item->crew->crew_no}.pdf");
    }

    public function period(PayrollPeriod $period)
    {
        abort_if($period->status === 'draft', 403, __('Slip gaji hanya tersedia untuk payroll yang sudah disetujui.'));

        return $this->render($period->items()->get(), "Payslip-{$period->year}-{$period->month}-semua.pdf");
    }

    protected function render($items, string $filename)
    {
        // Cetak massal (puluhan slip) butuh memori lebih untuk DomPDF
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $items->load(['period', 'crew.rank', 'crew.bankAccounts.bank', 'crew.allotments.bank', 'vessel.principal', 'rank', 'currency', 'lines.cashAdvance']);

        return Pdf::loadView('pdf.payslip', ['items' => $items])->setPaper('a4')->stream($filename);
    }
}
