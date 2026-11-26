<?php

namespace App\Http\Controllers\Crew;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Vessel;
use App\Services\ExpiryService;
use App\Support\Options;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Expiry Monitoring: gabungan dokumen, sertifikat, medical.
 * Merah = expired, Oranye = <= 30 hari, Kuning = <= 90 hari (ambang dari Company Settings).
 */
class ExpiryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:expiry.view')];
    }

    public function index(Request $request, ExpiryService $service)
    {
        $filters = $request->only(['type', 'level', 'crew_status', 'vessel_id', 'q']);
        $items = $service->items($filters);

        if (in_array($request->format, ['xlsx', 'pdf'])) {
            return $this->export($request->format, $items);
        }

        $all = $service->items(array_diff_key($filters, ['level' => 1]));

        return view('crew.expiry.index', [
            'items'   => $items,
            'counts'  => ['expired' => $all->where('level', 'expired')->count(), 'critical' => $all->where('level', 'critical')->count(), 'warning' => $all->where('level', 'warning')->count()],
            'setting' => CompanySetting::current(),
            'vessels' => Vessel::active()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    protected function export(string $format, $items)
    {
        $headings = [__('No. Crew'), __('Nama Crew'), 'Rank', __('Status Crew'), __('Kategori'), __('Jenis'), __('Nomor'), __('Berlaku Sampai'), __('Sisa Hari'), 'Level'];
        $rows = $items->map(fn ($r) => [
            $r['crew']->crew_no, $r['crew']->full_name, $r['crew']->rank?->code, Options::label('crew_status', $r['crew']->status),
            $r['category_label'], $r['name'], $r['number'], $r['expiry_date']->format('d/m/Y'), $r['days'], Options::label('expiry_level', $r['level']),
        ])->all();

        $file = 'expiry-monitoring-'.now()->format('Ymd');
        if ($format === 'xlsx') {
            return Excel::download(new ArrayExport($rows, $headings, 'Expiry Monitoring'), "$file.xlsx");
        }

        return Pdf::loadView('pdf.table', [
            'title' => 'Expiry Monitoring', 'subtitle' => __('Per ').fdate(today()), 'headings' => $headings, 'rows' => $rows,
        ])->setPaper('a4', 'landscape')->stream("$file.pdf");
    }
}
