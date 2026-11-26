<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appraisal extends Model
{
    use Auditable;

    protected string $auditLogName = 'appraisals';

    protected $fillable = [
        'crew_id', 'assignment_id', 'appraiser_name', 'appraiser_rank', 'appraisal_date', 'scores', 'average_score',
        'rehire_recommended', 'strengths', 'improvements', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'appraisal_date' => 'date', 'scores' => 'array', 'average_score' => 'decimal:2', 'rehire_recommended' => 'boolean',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function getScoreLabelAttribute(): string
    {
        $s = (float) $this->average_score;

        return match (true) {
            $s >= 4.5 => __('Sangat Baik'),
            $s >= 3.5 => __('Baik'),
            $s >= 2.5 => __('Cukup'),
            default   => __('Kurang'),
        };
    }
}
