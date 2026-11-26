<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WageScale extends Model
{
    use Auditable;

    protected string $auditLogName = 'wage-scales';

    protected $fillable = [
        'rank_id', 'principal_id', 'vessel_type_id', 'currency_id', 'basic_wage', 'fixed_overtime', 'leave_pay',
        'other_allowance', 'effective_date', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date', 'is_active' => 'boolean',
            'basic_wage' => 'decimal:2', 'fixed_overtime' => 'decimal:2', 'leave_pay' => 'decimal:2', 'other_allowance' => 'decimal:2',
        ];
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }

    public function vesselType(): BelongsTo
    {
        return $this->belongsTo(VesselType::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function getTotalAttribute(): float
    {
        return (float) $this->basic_wage + (float) $this->fixed_overtime + (float) $this->leave_pay + (float) $this->other_allowance;
    }

    /**
     * Cari skala gaji paling spesifik:
     * principal + jenis kapal  >  principal saja  >  jenis kapal saja  >  umum (keduanya kosong).
     */
    public static function findFor(int $rankId, ?int $principalId, ?int $vesselTypeId, $date = null): ?self
    {
        $date ??= today();

        return static::query()
            ->where('rank_id', $rankId)
            ->where('is_active', true)
            ->whereDate('effective_date', '<=', $date)
            ->where(fn ($q) => $q->whereNull('principal_id')->orWhere('principal_id', $principalId))
            ->where(fn ($q) => $q->whereNull('vessel_type_id')->orWhere('vessel_type_id', $vesselTypeId))
            ->orderByRaw('(principal_id IS NOT NULL) + (vessel_type_id IS NOT NULL) DESC')
            ->orderByRaw('principal_id IS NOT NULL DESC')
            ->orderByDesc('effective_date')
            ->first();
    }
}
