<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashAdvance extends Model
{
    use Auditable, HasNumber;

    protected string $auditLogName = 'cash-advances';

    protected static string $numberColumn = 'advance_no';
    protected static string $numberPrefix = 'KSB';

    protected $fillable = ['advance_no', 'crew_id', 'advance_date', 'currency_id', 'amount', 'paid_amount', 'reason', 'status'];

    protected function casts(): array
    {
        return ['advance_date' => 'date', 'amount' => 'decimal:2', 'paid_amount' => 'decimal:2'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function deductionLines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class);
    }

    public function scopeOutstanding(Builder $q): Builder
    {
        return $q->whereIn('status', ['unpaid', 'partial']);
    }

    public function getRemainingAttribute(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 2);
    }

    /** Sisa yang belum dipotong di payroll lain yang belum dibayar (selain periode tertentu). */
    public function remainingExcludingPeriod(int $periodId): float
    {
        $pending = PayrollItemLine::query()
            ->where('cash_advance_id', $this->id)
            ->whereHas('item.period', fn ($q) => $q->where('id', '!=', $periodId)->where('status', '!=', 'paid'))
            ->sum('amount');

        return max(0, round($this->remaining - (float) $pending, 2));
    }

    /** Dipanggil saat payroll dibayar. */
    public function applyPayment(float $amount): void
    {
        $paid = min((float) $this->amount, (float) $this->paid_amount + $amount);
        $this->update([
            'paid_amount' => $paid,
            'status'      => $paid >= (float) $this->amount ? 'settled' : ($paid > 0 ? 'partial' : 'unpaid'),
        ]);
    }
}
