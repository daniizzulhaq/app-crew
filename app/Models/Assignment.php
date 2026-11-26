<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Assignment extends Model
{
    use Auditable, HasNumber;

    protected string $auditLogName = 'assignments';
    protected array $auditExcept = ['eligibility_snapshot'];

    protected static string $numberColumn = 'assignment_no';
    protected static string $numberPrefix = 'ASG';

    protected $fillable = [
        'assignment_no', 'crew_id', 'vessel_id', 'rank_id', 'planned_sign_on', 'planned_sign_off', 'relief_for_id',
        'status', 'sign_on_date', 'sign_on_port_id', 'sign_off_date', 'sign_off_port_id', 'sign_off_reason',
        'approved_by', 'approved_at', 'cancel_reason', 'eligibility_snapshot', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'planned_sign_on'      => 'date',
            'planned_sign_off'     => 'date',
            'sign_on_date'         => 'date',
            'sign_off_date'        => 'date',
            'approved_at'          => 'datetime',
            'eligibility_snapshot' => 'array',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function reliefFor(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'relief_for_id');
    }

    public function reliefs(): HasMany
    {
        return $this->hasMany(Assignment::class, 'relief_for_id');
    }

    public function signOnPort(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'sign_on_port_id');
    }

    public function signOffPort(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'sign_off_port_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }

    public function seaService(): HasOne
    {
        return $this->hasOne(SeaServiceRecord::class);
    }

    public function travelRequests(): HasMany
    {
        return $this->hasMany(TravelRequest::class);
    }

    public function appraisal(): HasOne
    {
        return $this->hasOne(Appraisal::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('status', Crew::ACTIVE_ASSIGNMENT_STATUSES);
    }

    /** Tanggal akhir efektif: kontrak > rencana sign off. */
    public function getEndDateAttribute()
    {
        return $this->contract?->end_date ?? $this->planned_sign_off;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['proposed', 'approved']);
    }
}
