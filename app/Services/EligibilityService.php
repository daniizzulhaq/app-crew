<?php

namespace App\Services;

use App\Models\CertificateMatrix;
use App\Models\Crew;
use App\Models\DocumentType;
use App\Support\Options;
use Carbon\CarbonInterface;

/**
 * ATURAN BISNIS #1 - CEK KELAYAKAN PENEMPATAN
 *  - crew harus Standby (bukan blacklist) dan tidak punya penempatan aktif lain
 *  - punya semua sertifikat wajib sesuai Certificate Matrix (rank + jenis kapal)
 *  - semua dokumen, sertifikat, medical masih berlaku sampai rencana sign off
 */
class EligibilityService
{
    /**
     * @return array{eligible: bool, issues: string[], required_certificates: array, checked_at: string}
     */
    public function check(
        Crew $crew,
        int $rankId,
        int $vesselTypeId,
        CarbonInterface $signOn,
        CarbonInterface $signOff,
        ?int $exceptAssignmentId = null,
        bool $requireStandby = true,
        bool $requireVerified = false,
    ): array {
        $crew->loadMissing(['documents.documentType', 'certificates.certificateType', 'medicals']);
        $issues = [];
        $fmt = fn ($d) => $d->translatedFormat('d M Y');

        // 1. Status crew
        if ($crew->status === 'blacklisted') {
            $issues[] = __('Crew masuk daftar blacklist.');
        } elseif ($requireStandby && $crew->status !== 'standby') {
            $issues[] = __('Status crew :status, harus Standby.', ['status' => Options::label('crew_status', $crew->status)]);
        }

        // 2. Satu crew tidak boleh punya dua penempatan aktif
        if ($crew->hasActiveAssignment($exceptAssignmentId)) {
            $issues[] = __('Crew masih memiliki penempatan aktif (Diajukan/Disetujui/Onboard).');
        }

        if ($signOff->lt($signOn)) {
            $issues[] = __('Rencana sign off harus setelah rencana sign on.');
        }

        // 3. Sertifikat wajib (Certificate Matrix)
        $required = CertificateMatrix::requiredFor($rankId, $vesselTypeId);
        $certsByType = $crew->certificates->groupBy('certificate_type_id');
        $requiredReport = [];

        foreach ($required as $type) {
            $best = $this->bestByExpiry($certsByType->get($type->id, collect()));
            if (! $best) {
                $issues[] = __('Sertifikat wajib :value1 belum dimiliki.', ['value1' => __($type->name)]);
                $requiredReport[] = ['name' => __($type->name), 'ok' => false, 'note' => __('Belum ada')];
            } elseif (! $best->isValidUntil($signOff)) {
                $issues[] = __('Sertifikat :value1 berlaku s/d :value2 (sebelum rencana sign off :value3).', ['value1' => __($type->name), 'value2' => $fmt($best->expiry_date), 'value3' => $fmt($signOff)]);
                $requiredReport[] = ['name' => __($type->name), 'ok' => false, 'note' => __('s/d ').$fmt($best->expiry_date)];
            } else {
                $requiredReport[] = ['name' => __($type->name), 'ok' => true, 'note' => $best->expiry_date ? __('s/d ').$fmt($best->expiry_date) : __('Seumur Hidup')];
            }
        }

        // 4. Semua sertifikat lain yang dimiliki juga harus berlaku sampai sign off
        foreach ($certsByType as $typeId => $list) {
            if ($required->contains('id', $typeId)) {
                continue;
            }
            $best = $this->bestByExpiry($list);
            if ($best && ! $best->isValidUntil($signOff)) {
                $issues[] = __('Sertifikat :value1 berlaku s/d :value2 (sebelum rencana sign off).', ['value1' => __($best->certificateType->name), 'value2' => $fmt($best->expiry_date)]);
            }
        }

        // 5. Dokumen: yang wajib harus ada, semua dokumen harus berlaku sampai sign off
        $docsByType = $crew->documents->groupBy('document_type_id');
        foreach (DocumentType::where('is_mandatory', true)->where('is_active', true)->get() as $type) {
            if (! $docsByType->has($type->id)) {
                $issues[] = __('Dokumen wajib :value1 belum ada.', ['value1' => __($type->name)]);
            }
        }
        foreach ($docsByType as $list) {
            $best = $this->bestByExpiry($list);
            if ($best && ! $best->isValidUntil($signOff)) {
                $issues[] = __('Dokumen :value1 berlaku s/d :value2 (sebelum rencana sign off).', ['value1' => __($best->documentType->name), 'value2' => $fmt($best->expiry_date)]);
            }
        }

        if ($requireVerified) {
            foreach ($docsByType as $list) {
                $document = $this->bestByExpiry($list);
                if ($document->verification_status !== 'verified') {
                    $issues[] = __('Dokumen :value1 belum diverifikasi atau ditolak.', ['value1' => __($document->documentType->name)]);
                }
            }
            foreach ($certsByType as $list) {
                $certificate = $this->bestByExpiry($list);
                if ($certificate->verification_status !== 'verified') {
                    $issues[] = __('Sertifikat :value1 belum diverifikasi atau ditolak.', ['value1' => __($certificate->certificateType->name)]);
                }
            }
        }

        // 6. Medical terakhir harus Fit dan berlaku sampai sign off
        $medical = $crew->medicals->sortByDesc('exam_date')->first();
        if (! $medical) {
            $issues[] = __('Belum ada data medical check-up.');
        } else {
            if ($requireVerified && $medical->verification_status !== 'verified') {
                $issues[] = __('Medical terakhir belum diverifikasi atau ditolak.');
            }
            if ($medical->result === 'unfit') {
                $issues[] = __('Hasil medical terakhir Unfit.');
            }
            if (! $medical->isValidUntil($signOff)) {
                $issues[] = __('Medical berlaku s/d :value1 (sebelum rencana sign off).', ['value1' => $fmt($medical->expiry_date)]);
            }
        }

        return [
            'eligible' => empty($issues),
            'issues' => array_values(array_unique($issues)),
            'required_certificates' => $requiredReport,
            'checked_at' => now()->toDateTimeString(),
            'verification_required' => $requireVerified,
            'sign_on' => $signOn->toDateString(),
            'sign_off' => $signOff->toDateString(),
        ];
    }

    /** Ambil record dengan masa berlaku terpanjang (tanpa expiry dianggap paling panjang). */
    protected function bestByExpiry($items)
    {
        return $items->sortByDesc(fn ($i) => $i->expiry_date?->timestamp ?? PHP_INT_MAX)->first();
    }
}
