<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\CertificateMatrix;
use App\Models\Crew;
use App\Models\CrewDocument;
use App\Models\DocumentType;
use Illuminate\Support\Collection;

/**
 * Cek kepatuhan (compliance) crew terhadap persyaratan training/sertifikat/dokumen/medical.
 *
 * Status tiap baris requirement:
 *  - comply   : dimiliki dan masih berlaku
 *  - expiring : dimiliki tapi akan expired (<= reminder_days_warning di Company Settings)
 *  - expired  : dimiliki tapi sudah lewat masa berlaku
 *  - missing  : wajib tapi belum dimiliki
 */
class ComplianceService
{
    public const STATUSES = [
        'comply'   => ['label' => 'Comply', 'icon' => 'bi-check-circle-fill', 'color' => 'success'],
        'expiring' => ['label' => 'Akan Expired', 'icon' => 'bi-exclamation-circle-fill', 'color' => 'warning'],
        'expired'  => ['label' => 'Expired', 'icon' => 'bi-x-circle-fill', 'color' => 'danger'],
        'missing'  => ['label' => 'Belum Ada', 'icon' => 'bi-slash-circle', 'color' => 'danger'],
    ];

    /** Cache matrix per jenis kapal: [vessel_type_id => [rank_id => Collection<CertificateType>]] */
    protected array $matrixCache = [];

    protected ?Collection $mandatoryDocTypes = null;

    /**
     * Evaluasi seorang crew untuk rank + jenis kapal tertentu.
     *
     * @return array{mandatory: Collection, optional: Collection, problems: int, warnings: int, status: string}
     */
    public function evaluate(Crew $crew, ?int $rankId, ?int $vesselTypeId): array
    {
        $crew->loadMissing(['certificates.certificateType', 'documents.documentType', 'medicals']);

        $mandatory = collect();
        $requiredTypes = $rankId && $vesselTypeId ? $this->requiredCertificates($vesselTypeId, $rankId) : collect();
        $certsByType = $crew->certificates->groupBy('certificate_type_id');

        // 1. Sertifikat wajib sesuai Certificate Matrix (rank + jenis kapal)
        foreach ($requiredTypes as $type) {
            $best = $this->best($certsByType->get($type->id, collect()));
            $mandatory->push($this->row(
                group: __('Sertifikat Wajib (Matrix)'),
                category: $type->category_label,
                name: $type->name,
                code: $type->code,
                record: $best,
                number: $best?->number,
            ));
        }

        // 2. Dokumen wajib (paspor, buku pelaut, dst)
        $docsByType = $crew->documents->groupBy('document_type_id');
        foreach ($this->mandatoryDocumentTypes() as $type) {
            $best = $this->best($docsByType->get($type->id, collect()));
            $mandatory->push($this->row(
                group: __('Dokumen Wajib'),
                category: __('Dokumen'),
                name: $type->name,
                code: $type->code,
                record: $best,
                number: $best?->number,
            ));
        }

        // 3. Medical
        $medical = $crew->medicals->sortByDesc('exam_date')->first();
        $medRow = $this->row(group: 'Medical', category: 'Medical', name: 'Medical Check-Up', code: 'MED', record: $medical, number: $medical?->certificate_number);
        if ($medical && $medical->result === 'unfit') {
            $medRow['status'] = 'expired';
            $medRow['remarks'] = __('Hasil Unfit');
        } elseif ($medical && $medical->result === 'fit_with_restriction') {
            $medRow['remarks'] = __('Fit dengan catatan');
        }
        $mandatory->push($medRow);

        // 4. Sertifikat lain yang dimiliki (non-mandatory)
        $optional = $certsByType
            ->reject(fn ($list, $typeId) => $requiredTypes->contains('id', $typeId))
            ->map(function ($list) {
                $best = $this->best($list);

                return $this->row(
                    group: 'Non-Mandatory',
                    category: $best->certificateType?->category_label,
                    name: $best->certificateType?->name ?? '—',
                    code: $best->certificateType?->code,
                    record: $best,
                    number: $best->number,
                );
            })
            ->sortBy('name')->values();

        $problems = $mandatory->whereIn('status', ['missing', 'expired'])->count();
        $warnings = $mandatory->where('status', 'expiring')->count() + $optional->whereIn('status', ['expired', 'expiring'])->count();

        return [
            'mandatory' => $mandatory,
            'optional'  => $optional,
            'problems'  => $problems,
            'warnings'  => $warnings,
            'status'    => $problems ? 'problem' : ($warnings ? 'warning' : 'ok'),
            'issues'    => $mandatory->whereIn('status', ['missing', 'expired', 'expiring'])
                ->map(fn ($r) => $r['name'].' — '.__(self::STATUSES[$r['status']]['label']))->values(),
        ];
    }

    public function evaluateAssignment(Assignment $assignment): array
    {
        $assignment->loadMissing(['vessel', 'crew']);

        return $this->evaluate($assignment->crew, $assignment->rank_id, $assignment->vessel?->vessel_type_id);
    }

    /** Info kontrak: hari menuju akhir kontrak, overdue, close to EOC. */
    public function contractInfo(Assignment $assignment, int $eocDays = 30): array
    {
        $end = $assignment->end_date;
        $days = $end ? (int) today()->diffInDays($end, false) : null;

        return [
            'end_date'   => $end,
            'days_left'  => $days,
            'overdue'    => $days !== null && $days < 0 ? abs($days) : 0,
            'close_eoc'  => $days !== null && $days >= 0 && $days <= $eocDays,
            'months_onboard' => $assignment->sign_on_date ? round($assignment->sign_on_date->diffInDays(today()) / 30.4, 1) : 0,
        ];
    }

    /** Daftar sertifikat wajib untuk rank tertentu pada jenis kapal tertentu (di-cache). */
    public function requiredCertificates(int $vesselTypeId, int $rankId): Collection
    {
        if (! isset($this->matrixCache[$vesselTypeId])) {
            $this->matrixCache[$vesselTypeId] = CertificateMatrix::with('certificateType')
                ->where('vessel_type_id', $vesselTypeId)->get()
                ->groupBy('rank_id')
                ->map(fn ($rows) => $rows->pluck('certificateType')->filter()->sortBy('name')->values());
        }

        return $this->matrixCache[$vesselTypeId]->get($rankId, collect());
    }

    protected function mandatoryDocumentTypes(): Collection
    {
        return $this->mandatoryDocTypes ??= DocumentType::where('is_mandatory', true)->where('is_active', true)->orderBy('name')->get();
    }

    protected function row(string $group, ?string $category, string $name, ?string $code, $record, ?string $number): array
    {
        $status = 'missing';
        if ($record) {
            $status = match (CrewDocument::expiryLevelFor($record->expiry_date)) {
                'expired'             => 'expired',
                'critical', 'warning' => 'expiring',
                default               => 'comply',
            };
        }

        return [
            'group'    => $group,
            'category' => $category,
            'name'     => __($name),
            'code'     => $code,
            'status'   => $status,
            'record'   => $record,
            'number'   => $number,
            'issue'    => $record?->issue_date ?? $record?->exam_date ?? null,
            'expiry'   => $record?->expiry_date,
            'remarks'  => null,
        ];
    }

    /** Record dengan masa berlaku terpanjang (tanpa expiry dianggap paling panjang). */
    protected function best(Collection $items)
    {
        return $items->sortByDesc(fn ($i) => $i->expiry_date?->timestamp ?? PHP_INT_MAX)->first();
    }
}
