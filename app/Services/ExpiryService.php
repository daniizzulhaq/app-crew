<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\CrewCertificate;
use App\Models\CrewDocument;
use App\Models\CrewMedical;
use App\Models\Concerns\HasExpiry;
use Illuminate\Support\Collection;

/**
 * Gabungan dokumen, sertifikat, medical yang expired / akan expired.
 */
class ExpiryService
{
    /**
     * @param  array{type?: string, level?: string, crew_status?: string, vessel_id?: int, q?: string}  $filters
     */
    public function items(array $filters = [], ?int $withinDays = null): Collection
    {
        $withinDays ??= CompanySetting::current()->reminder_days_warning;
        $type = $filters['type'] ?? null;

        $crewFilter = function ($q) use ($filters) {
            $q->whereNull('deleted_at')
                ->when($filters['crew_status'] ?? null, fn ($w, $s) => $w->where('status', $s))
                ->when(empty($filters['crew_status']), fn ($w) => $w->whereNotIn('status', ['inactive']))
                ->when($filters['q'] ?? null, fn ($w, $s) => $w->where(fn ($x) => $x->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%")))
                ->when($filters['vessel_id'] ?? null, fn ($w, $v) => $w->whereHas('assignments', fn ($a) => $a->where('status', 'onboard')->where('vessel_id', $v)));
        };

        $rows = collect();

        if (! $type || $type === 'document') {
            CrewDocument::with(['crew.rank', 'documentType'])->expiringWithin($withinDays)->whereHas('crew', $crewFilter)->get()
                ->each(fn ($d) => $rows->push($this->row('document', __('Dokumen'), $d->documentType->name, $d->number, $d)));
        }
        if (! $type || $type === 'certificate') {
            CrewCertificate::with(['crew.rank', 'certificateType'])->expiringWithin($withinDays)->whereHas('crew', $crewFilter)->get()
                ->each(fn ($c) => $rows->push($this->row('certificate', __('Sertifikat'), $c->certificateType->name, $c->number, $c)));
        }
        if (! $type || $type === 'medical') {
            // hanya medical terakhir per crew
            CrewMedical::with(['crew.rank'])
                ->whereIn('id', CrewMedical::selectRaw('MAX(id)')->groupBy('crew_id'))
                ->expiringWithin($withinDays)->whereHas('crew', $crewFilter)->get()
                ->each(fn ($m) => $rows->push($this->row('medical', 'Medical', __('Medical Check-up'), $m->certificate_number ?? '-', $m)));
        }

        // Hanya ambil record terbaru per crew+jenis (record lama yang sudah diperbarui diabaikan)
        $rows = $rows->groupBy(fn ($r) => $r['crew']->id.'|'.$r['category'].'|'.$r['name'])
            ->map(fn ($g) => $g->sortByDesc('expiry_date')->first())
            ->filter(fn ($r) => $this->isLatest($r))
            ->values();

        if ($level = $filters['level'] ?? null) {
            $rows = $rows->where('level', $level)->values();
        }

        return $rows->sortBy('expiry_date')->values()
            ->map(fn ($row) => array_replace($row, ['name' => __($row['name'])]));
    }

    public function summary(): array
    {
        $items = $this->items();

        return [
            'expired'  => $items->where('level', 'expired')->count(),
            'critical' => $items->where('level', 'critical')->count(),
            'warning'  => $items->where('level', 'warning')->count(),
            'items'    => $items,
        ];
    }

    protected function row(string $category, string $categoryLabel, string $name, ?string $number, $model): array
    {
        return [
            'category'       => $category,
            'category_label' => $categoryLabel,
            'name'           => $name,
            'number'         => $number,
            'expiry_date'    => $model->expiry_date,
            'days'           => $model->days_to_expiry,
            'level'          => $model->expiry_level,
            'crew'           => $model->crew,
            'model'          => $model,
        ];
    }

    /** Pastikan tidak ada record lebih baru (di luar jendela expiry) untuk jenis yang sama. */
    protected function isLatest(array $row): bool
    {
        $m = $row['model'];

        return match ($row['category']) {
            'document'    => ! CrewDocument::where('crew_id', $m->crew_id)->where('document_type_id', $m->document_type_id)
                ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>', $m->expiry_date))->exists(),
            'certificate' => ! CrewCertificate::where('crew_id', $m->crew_id)->where('certificate_type_id', $m->certificate_type_id)
                ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>', $m->expiry_date))->exists(),
            default       => true,
        };
    }
}
