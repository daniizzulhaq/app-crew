<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\ReportController;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\Principal;
use App\Models\Vessel;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/** Laporan payroll per periode / kapal / principal (Excel & PDF). */
class PayrollReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:payroll-reports.view')];
    }

    public function index(Request $request)
    {
        $periods = PayrollPeriod::orderByDesc('year')->orderByDesc('month')->get();
        $groupBy = in_array($request->group, ['crew', 'vessel', 'principal']) ? $request->group : 'crew';

        $items = PayrollItem::query()
            ->with(['period', 'crew', 'vessel.principal', 'rank', 'currency'])
            ->when($request->period_id, fn ($q, $v) => $q->where('payroll_period_id', $v))
            ->when(! $request->period_id && $periods->first(), fn ($q) => $q->where('payroll_period_id', $periods->first()->id))
            ->when($request->vessel_id, fn ($q, $v) => $q->where('vessel_id', $v))
            ->when($request->principal_id, fn ($q, $v) => $q->whereHas('vessel', fn ($w) => $w->where('principal_id', $v)))
            ->get();

        $rows = $this->rows($items, $groupBy);

        if (in_array($request->format, ['xlsx', 'pdf'])) {
            $period = $periods->firstWhere('id', (int) $request->period_id) ?? $periods->first();
            $footer = $items->groupBy('currency.code')->map(fn ($g, $cur) => array_merge(
                ['TOTAL '.$cur], array_fill(0, count($rows['headings']) - 7, ''),
                [$g->sum('gross_pay'), $g->sum('total_additions'), $g->sum('total_deductions'), $g->sum('net_pay'), $g->sum('allotment_amount'), $g->sum('cash_to_crew')]
            ))->values()->all();

            return ReportController::output($request->format, __('Laporan Payroll'), $rows['headings'], $rows['data'], 'laporan-payroll',
                __('Periode ').($period?->label ?? '-').__(' · per ').['crew' => 'crew', 'vessel' => __('kapal'), 'principal' => 'principal'][$groupBy], $footer);
        }

        return view('payroll.reports.index', [
            'periods'    => $periods,
            'vessels'    => Vessel::orderBy('name')->pluck('name', 'id'),
            'principals' => Principal::orderBy('name')->pluck('name', 'id'),
            'headings'   => $rows['headings'],
            'data'       => $rows['data'],
            'groupBy'    => $groupBy,
            'totals'     => $items->groupBy('currency.code')->map(fn ($g) => ['net' => $g->sum('net_pay'), 'gross' => $g->sum('gross_pay'), 'count' => $g->count()]),
        ]);
    }

    protected function rows($items, string $groupBy): array
    {
        $money = fn ($v) => round((float) $v, 2);

        if ($groupBy === 'crew') {
            return [
                'headings' => [__('Periode'), __('No. Crew'), __('Nama'), 'Rank', __('Kapal'), 'Principal', __('Hari'), __('Mata Uang'), 'Gross', __('Tambahan'), __('Potongan'), 'Net', 'Allotment', __('Tunai ke Crew')],
                'data'     => $items->sortBy(fn ($i) => [$i->vessel->name, $i->rank->sort_order])->map(fn ($i) => [
                    $i->period->label, $i->crew->crew_no, $i->crew->full_name, $i->rank->code, $i->vessel->name, $i->vessel->principal?->name,
                    $i->days_onboard, $i->currency->code, $money($i->gross_pay), $money($i->total_additions), $money($i->total_deductions),
                    $money($i->net_pay), $money($i->allotment_amount), $money($i->cash_to_crew),
                ])->values()->all(),
            ];
        }

        $key = $groupBy === 'vessel' ? fn ($i) => $i->vessel->name : fn ($i) => $i->vessel->principal?->name ?? '-';

        return [
            'headings' => [$groupBy === 'vessel' ? __('Kapal') : 'Principal', __('Periode'), __('Jumlah Crew'), __('Mata Uang'), '', __('Hari Total'), __('Rata-rata Hari'), 'Gross', __('Tambahan'), __('Potongan'), 'Net', 'Allotment', __('Tunai ke Crew')],
            'data'     => $items->groupBy(fn ($i) => $key($i).'|'.$i->currency->code)->map(function ($g) use ($key, $money) {
                $f = $g->first();

                return [
                    $key($f), $f->period->label, $g->count(), $f->currency->code, '', $g->sum('days_onboard'), round($g->avg('days_onboard'), 1),
                    $money($g->sum('gross_pay')), $money($g->sum('total_additions')), $money($g->sum('total_deductions')),
                    $money($g->sum('net_pay')), $money($g->sum('allotment_amount')), $money($g->sum('cash_to_crew')),
                ];
            })->sortBy(fn ($r) => $r[0])->values()->all(),
        ];
    }
}
