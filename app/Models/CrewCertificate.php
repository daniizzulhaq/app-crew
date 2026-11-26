<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasExpiry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrewCertificate extends Model
{
    use \App\Models\Concerns\HasVerification, Auditable, HasExpiry;

    protected string $auditLogName = 'crews';

    protected $fillable = ['crew_id', 'certificate_type_id', 'number', 'issuer', 'issue_date', 'expiry_date', 'file_path', 'notes'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'issue_date' => 'date', 'expiry_date' => 'date'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? route('files.show', ['type' => 'certificates', 'id' => $this->id]) : null;
    }
}
