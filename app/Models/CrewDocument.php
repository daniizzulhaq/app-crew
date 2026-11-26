<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasExpiry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrewDocument extends Model
{
    use \App\Models\Concerns\HasVerification, Auditable, HasExpiry;

    protected string $auditLogName = 'crews';

    protected $fillable = ['crew_id', 'document_type_id', 'number', 'issue_place', 'issue_date', 'expiry_date', 'file_path', 'notes'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'issue_date' => 'date', 'expiry_date' => 'date'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? route('files.show', ['type' => 'documents', 'id' => $this->id]) : null;
    }
}
