<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\ApplicantExperience;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Applicant extends Model
{
    use Auditable;

    protected string $auditLogName = 'applicants';

    /** Alur status yang diizinkan */
    public const FLOW = [
        'new' => ['selection', 'rejected'],
        'selection' => ['interview', 'rejected'],
        'interview' => ['accepted', 'rejected'],
        'accepted' => [],
        'rejected' => ['new'],
    ];

    protected $fillable = [
        'full_name', 'email', 'phone', 'birth_date', 'birth_place', 'applied_rank_id', 'nationality_id',
        'address', 'experience_summary', 'experience_entries', 'cv_path', 'applied_at', 'status', 'interview_at', 'notes', 'crew_id',
    ];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'applied_at' => 'date', 'interview_at' => 'datetime', 'experience_entries' => 'array'];
    }

    /** Nomor identitas pelaut (HPO-00001) langsung dibuat saat pelamar diinput. */
    protected static function booted(): void
    {
        static::creating(function (Applicant $applicant) {
            if (! $applicant->crew_no) {
                $applicant->crew_no = \App\Support\SeafarerNumber::next();
            }
        });
    }

    public function appliedRank(): BelongsTo
    {
        return $this->belongsTo(Rank::class, 'applied_rank_id');
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'nationality_id');
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::FLOW[$this->status] ?? []);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(ApplicantCertificate::class);
    }

    public function canConvert(): bool
    {
        return $this->status === 'accepted' && ! $this->crew_id;
    }

    public function getCvUrlAttribute(): ?string
    {
        return $this->cv_path ? route('files.show', ['type' => 'applicants', 'id' => $this->id]) : null;
    }

    public function getExperienceTextAttribute(): string
    {
        $lines = array_filter([$this->experience_summary]);
        foreach ($this->experience_entries ?? [] as $entry) {
            $lines[] = implode(' | ', array_map(
                fn ($key) => $entry[$key] ?? '—', array_keys(ApplicantExperience::COLUMNS)
            ));
        }

        return implode("\n", $lines);
    }
}
