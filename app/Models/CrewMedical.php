<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasExpiry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrewMedical extends Model
{
    use \App\Models\Concerns\HasVerification, Auditable, HasExpiry;

    protected string $auditLogName = 'crews';

    protected $fillable = ['crew_id', 'vendor_id', 'certificate_number', 'exam_date', 'expiry_date', 'result', 'file_path', 'notes'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'exam_date' => 'date', 'expiry_date' => 'date'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? route('files.show', ['type' => 'medicals', 'id' => $this->id]) : null;
    }
}
