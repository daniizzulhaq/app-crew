<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\ReportController;
use App\Models\Principal;
use App\Models\TravelRequest;
use App\Models\Vessel;
use App\Support\Options;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/** Laporan biaya travel per crew / kapal / principal / periode. */
class TravelReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:travel-reports.view')];
    }

    public function index(Request $request)
    {
        $from = $request->date_from ?? today()->startOfMonth()->subMonths(2)->toDateString();
        $to = $request->date_to ?? today()->endOfMonth()->toDateString();
        $groupBy = in_array($request->group, ['request', 'crew', 'vessel', 'principal', 'month']) ? $request->group : 'request';

        $requests = TravelRequest::query()
            ->with(['crew', 'assignment.vessel.principal', 'tickets.currency', 'hotels.currency', 'visas.currency'])
            ->whereNot('status', 'cancelled')
            ->whereDate('travel_date', '>=', $from)->whereDate('travel_date', '<=', $to)
            ->when($request->vessel_id, fn ($q, $v) => $q->whereHas('assignment', fn ($a) => $a->where('vessel_id', $v)))
            ->when($request->principal_id, fn ($q, $v) => $q->whereHas('assignment.vessel', fn ($a) => $a->where('principal_id', $v)))
            ->orderBy('travel_date')->get();

        // Baris detail per travel request per mata uang
        $lines = collect();
        foreach ($requests as $tr) {
            $byCur = [];
            foreach ($tr->tickets as $t) { $byCur[$t->currency->code]['ticket'] = ($byCur[$t->currency->code]['ticket'] ?? 0) + (float) $t->price; }
            foreach ($tr->hotels as $h) { $byCur[$h->currency->code]['hotel'] = ($byCur[$h->currency->code]['hotel'] ?? 0) + (float) $h->cost; }
            foreach ($tr->visas as $v) { $byCur[$v->currency->code]['visa'] = ($byCur[$v->currency->code]['visa'] ?? 0) + (float) $v->cost; }
            foreach ($byCur as $cur => $c) {
                $lines->push([
                    'tr' => $tr, 'currency' => $cur,
                    'ticket' => $c['ticket'] ?? 0, 'hotel' => $c['hotel'] ?? 0, 'visa' => $c['visa'] ?? 0,
                    'total' => ($c['ticket'] ?? 0) + ($c['hotel'] ?? 0) + ($c['visa'] ?? 0),
                ]);
            }
        }

        [$headings, $rows] = $this->build($lines, $groupBy);

        if (in_array($request->format, ['xlsx', 'pdf'])) {
            $footer = $lines->groupBy('currency')->map(fn ($g, $cur) => array_merge(
                ['TOTAL '.$cur], array_fill(0, count($headings) - 5, ''),
                [$g->sum('ticket'), $g->sum('hotel'), $g->sum('visa'), $g->sum('total')]
            ))->values()->all();

            return ReportController::output($request->format, __('Laporan Biaya Travel'), $headings, $rows, 'laporan-biaya-travel',
                __('Periode ').fdate($from).' – '.fdate($to), $footer);
        }

        return view('travel.reports.index', [
            'headings'   => $headings,
            'rows'       => $rows,
            'groupBy'    => $groupBy,
            'from'       => $from,
            'to'         => $to,
            'totals'     => $lines->groupBy('currency')->map(fn ($g) => $g->sum('total')),
            'vessels'    => Vessel::orderBy('name')->pluck('name', 'id'),
            'principals' => Principal::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    protected function build($lines, string $groupBy): array
    {
        $r2 = fn ($v) => round((float) $v, 2);

        if ($groupBy === 'request') {
            return [
                [__('No. Request'), __('Tanggal'), 'Crew', __('Keperluan'), __('Kapal'), 'Principal', __('Rute'), __('Mata Uang'), __('Tiket'), 'Hotel', 'Visa', 'Total'],
                $lines->map(fn ($l) => [
                    $l['tr']->request_no, $l['tr']->travel_date->format('d/m/Y'), $l['tr']->crew->full_name, Options::label('travel_purpose', $l['tr']->purpose),
                    $l['tr']->assignment?->vessel?->name, $l['tr']->assignment?->vessel?->principal?->name, $l['tr']->origin.' - '.$l['tr']->destination,
                    $l['currency'], $r2($l['ticket']), $r2($l['hotel']), $r2($l['visa']), $r2($l['total']),
                ])->all(),
            ];
        }

        $key = match ($groupBy) {
            'crew'      => fn ($l) => $l['tr']->crew->full_name,
            'vessel'    => fn ($l) => $l['tr']->assignment?->vessel?->name ?? __('(tanpa kapal)'),
            'principal' => fn ($l) => $l['tr']->assignment?->vessel?->principal?->name ?? __('(tanpa principal)'),
            'month'     => fn ($l) => $l['tr']->travel_date->format('Y-m'),
        };
        $label = ['crew' => 'Crew', 'vessel' => __('Kapal'), 'principal' => 'Principal', 'month' => __('Bulan')][$groupBy];

        return [
            [$label, __('Jumlah Perjalanan'), __('Mata Uang'), __('Tiket'), 'Hotel', 'Visa', 'Total'],
            $lines->groupBy(fn ($l) => $key($l).'|'.$l['currency'])->map(fn ($g) => [
                $key($g->first()), $g->count(), $g->first()['currency'],
                $r2($g->sum('ticket')), $r2($g->sum('hotel')), $r2($g->sum('visa')), $r2($g->sum('total')),
            ])->sortBy(fn ($r) => $r[0])->values()->all(),
        ];
    }
}
