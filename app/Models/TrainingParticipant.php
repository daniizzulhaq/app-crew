<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingParticipant extends Model
{
    use Auditable;

    protected string $auditLogName = 'training-participants';

    protected $fillable = ['training_schedule_id', 'crew_id', 'result', 'score', 'certificate_number', 'crew_certificate_id', 'notes'];

    protected function casts(): array
    {
        return ['score' => 'decimal:2'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TrainingSchedule::class, 'training_schedule_id');
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function crewCertificate(): BelongsTo
    {
        return $this->belongsTo(CrewCertificate::class);
    }

    public function canGenerateCertificate(): bool
    {
        return $this->result === 'passed'
            && ! $this->crew_certificate_id
            && $this->schedule?->course?->certificate_type_id;
    }
}
