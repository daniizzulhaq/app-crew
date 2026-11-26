<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Crew extends Model
{
    use Auditable, SoftDeletes;

    protected string $auditLogName = 'crews';

    public const ACTIVE_ASSIGNMENT_STATUSES = ['proposed', 'approved', 'onboard'];

    protected $fillable = [
        'crew_no', 'full_name', 'gender', 'birth_place', 'birth_date', 'nationality_id', 'religion', 'marital_status',
        'id_card_number', 'address', 'city', 'phone', 'email', 'rank_id', 'status', 'height_cm', 'weight_kg',
        'boiler_suit_size', 'shoe_size', 'photo', 'joined_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'joined_at' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (Crew $crew) {
            if (! $crew->crew_no) {
                $last = static::withTrashed()->where('crew_no', 'like', 'CRW-%')->orderByDesc('crew_no')->value('crew_no');
                $crew->crew_no = 'CRW-'.str_pad((string) ((int) substr((string) $last, 4) + 1), 5, '0', STR_PAD_LEFT);
            }
        });
    }

    // ---------- Relasi ----------
    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'nationality_id');
    }

    public function families(): HasMany
    {
        return $this->hasMany(CrewFamily::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(CrewBankAccount::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CrewDocument::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(CrewCertificate::class);
    }

    public function medicals(): HasMany
    {
        return $this->hasMany(CrewMedical::class);
    }

    public function latestMedical(): HasOne
    {
        return $this->hasOne(CrewMedical::class)->latestOfMany('exam_date');
    }

    public function seaServices(): HasMany
    {
        return $this->hasMany(SeaServiceRecord::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(Assignment::class)->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)->latestOfMany();
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function trainingParticipations(): HasMany
    {
        return $this->hasMany(TrainingParticipant::class);
    }

    public function appraisals(): HasMany
    {
        return $this->hasMany(Appraisal::class);
    }

    public function blacklists(): HasMany
    {
        return $this->hasMany(Blacklist::class);
    }

    public function activeBlacklist(): HasOne
    {
        return $this->hasOne(Blacklist::class)->whereNull('lifted_at')->latestOfMany();
    }

    public function allotments(): HasMany
    {
        return $this->hasMany(Allotment::class);
    }

    public function cashAdvances(): HasMany
    {
        return $this->hasMany(CashAdvance::class);
    }

    public function applicant(): HasOne
    {
        return $this->hasOne(Applicant::class);
    }

    // ---------- Scope ----------
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $q->when($term, fn ($q) => $q->where(fn ($w) => $w
            ->where('full_name', 'like', "%$term%")
            ->orWhere('crew_no', 'like', "%$term%")
            ->orWhere('phone', 'like', "%$term%")
            ->orWhere('email', 'like', "%$term%")
            ->orWhereHas('documents', fn ($d) => $d->where('number', 'like', "%$term%"))));
    }

    public function scopeStandby(Builder $q): Builder
    {
        return $q->where('status', 'standby');
    }

    // ---------- Helper ----------
    public function hasActiveAssignment(?int $exceptId = null): bool
    {
        return $this->assignments()
            ->whereIn('status', self::ACTIVE_ASSIGNMENT_STATUSES)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();
    }

    public function isBlacklisted(): bool
    {
        return $this->status === 'blacklisted';
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    public function getStatusLabelAttribute(): string
    {
        return Options::label('crew_status', $this->status);
    }

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', $this->full_name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
    }

    /** Total masa layar (hari) dari sea service records. */
    public function getTotalSeaDaysAttribute(): int
    {
        return (int) $this->seaServices->sum(fn ($s) => $s->days);
    }
}
