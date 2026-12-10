<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantCertificate extends Model
{
    use Auditable;

    protected string $auditLogName = 'applicants';

    protected $fillable = ['applicant_id', 'certificate_type_id', 'number', 'issuer', 'issue_date', 'expiry_date', 'file_path', 'notes'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'expiry_date' => 'date'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? route('files.show', ['type' => 'applicant-certificates', 'id' => $this->id]) : null;
    }
}
