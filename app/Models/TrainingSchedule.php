<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingSchedule extends Model
{
    use Auditable;

    protected string $auditLogName = 'training-schedules';

    protected $fillable = ['training_course_id', 'start_date', 'end_date', 'location', 'quota', 'status', 'notes'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'quota' => 'integer'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(TrainingParticipant::class);
    }

    public function getRemainingQuotaAttribute(): int
    {
        return max(0, $this->quota - ($this->participants_count ?? $this->participants()->count()));
    }

    public function getLabelAttribute(): string
    {
        return Options::translateValue($this->course?->name ?? '-').' · '.$this->start_date->translatedFormat('d M Y').' · '.$this->location;
    }
}
