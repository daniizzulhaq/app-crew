<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Vessel extends Model
{
    use Auditable;

    protected string $auditLogName = 'vessels';

    protected $fillable = [
        'name', 'imo_number', 'call_sign', 'vessel_type_id', 'principal_id', 'flag_country_id',
        'gt', 'dwt', 'year_built', 'status', 'notes', 'fleet_id',
    ];

    protected function casts(): array
    {
        return ['gt' => 'integer', 'dwt' => 'integer', 'year_built' => 'integer'];
    }

    /** Fleet / Vessel Group kapal ini (dipimpin Fleet Manager). */
    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    /** Penanggung jawab kapal (Crew Operator, Superintendent, dst). */
    public function pics(): HasMany
    {
        return $this->hasMany(VesselPic::class)
            ->orderByRaw("CASE role WHEN 'crewing_manager' THEN 1 WHEN 'crew_operator' THEN 2 WHEN 'technical_superintendent' THEN 3 WHEN 'marine_superintendent' THEN 4 ELSE 5 END")
            ->orderByDesc('is_primary');
    }

    /**
     * Kapal yang boleh dilihat user di modul Fleet:
     *  - punya permission fleet.view_all  -> semua kapal
     *  - Fleet Manager                    -> semua kapal di fleet yang dipimpinnya
     *  - PIC kapal                        -> kapal di mana dia menjadi PIC
     */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if ($user && $user->can('fleet.view_all')) {
            return $q;
        }
        $uid = $user?->id ?? 0;

        return $q->where(fn ($w) => $w
            ->whereHas('fleet', fn ($f) => $f->where('manager_id', $uid))
            ->orWhereHas('pics', fn ($p) => $p->where('user_id', $uid)));
    }

    public function isVisibleTo(?User $user): bool
    {
        return $user && ($user->can('fleet.view_all') || static::whereKey($this->id)->visibleTo($user)->exists());
    }

    /** Peran user terhadap kapal ini, mis. ['Fleet Manager', 'Crew Operator']. */
    public function responsibilitiesOf(User $user): array
    {
        $this->loadMissing(['fleet', 'pics']);
        $roles = [];
        if ($this->fleet?->manager_id === $user->id) {
            $roles[] = __('Fleet Manager');
        }
        foreach ($this->pics->where('user_id', $user->id) as $pic) {
            $roles[] = $pic->role_label.($pic->is_primary ? ' ★' : '');
        }

        return $roles;
    }

    public function vesselType(): BelongsTo
    {
        return $this->belongsTo(VesselType::class);
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }

    public function flag(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'flag_country_id');
    }

    public function manningScales(): HasMany
    {
        return $this->hasMany(ManningScale::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function onboardAssignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->where('status', 'onboard');
    }

    /**
     * Status kapal yang tidak lagi dikelola HPO: Dijual, atau Nonaktif
     * (HPO sudah tidak mengelola/memasok kru ke kapal tersebut).
     */
    public const UNMANAGED_STATUSES = ['sold', 'inactive'];

    /** Kapal yang masih dikelola HPO (bisa menerima penempatan kru). */
    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNotIn('status', self::UNMANAGED_STATUSES);
    }

    public function isManaged(): bool
    {
        return ! in_array($this->status, self::UNMANAGED_STATUSES, true);
    }

    /**
     * Perbandingan manning scale vs crew onboard per rank.
     * Return: collection [rank, required, onboard(collection assignment), vacant]
     */
    public function manningComparison(): Collection
    {
        $this->loadMissing(['manningScales.rank', 'onboardAssignments.crew', 'onboardAssignments.rank', 'onboardAssignments.contract']);
        $onboardByRank = $this->onboardAssignments->groupBy('rank_id');

        $rows = $this->manningScales->map(fn ($ms) => [
            'rank'     => $ms->rank,
            'required' => $ms->required_count,
            'onboard'  => $onboardByRank->get($ms->rank_id, collect()),
        ]);

        // Crew onboard dengan rank yang tidak ada di manning scale
        foreach ($onboardByRank as $rankId => $list) {
            if (! $this->manningScales->contains('rank_id', $rankId)) {
                $rows->push(['rank' => $list->first()->rank, 'required' => 0, 'onboard' => $list]);
            }
        }

        return $rows->map(fn ($r) => $r + ['vacant' => max(0, $r['required'] - $r['onboard']->count())])
            ->sortBy(fn ($r) => [$r['rank']->department === 'deck' ? 1 : ($r['rank']->department === 'engine' ? 2 : 3), $r['rank']->sort_order])
            ->values();
    }

    public function getVacantCountAttribute(): int
    {
        return (int) $this->manningComparison()->sum('vacant');
    }
}
