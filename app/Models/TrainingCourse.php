<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingCourse extends Model
{
    use Auditable;

    protected string $auditLogName = 'courses';

    protected $fillable = ['code', 'name', 'vendor_id', 'duration_days', 'certificate_type_id', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'duration_days' => 'integer'];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(TrainingSchedule::class);
    }
}
