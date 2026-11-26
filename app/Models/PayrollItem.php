<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollItem extends Model
{
    use Auditable;

    protected string $auditLogName = 'payrolls';

    protected $fillable = [
        'payroll_period_id', 'crew_id', 'assignment_id', 'vessel_id', 'rank_id', 'currency_id', 'period_start', 'period_end',
        'days_onboard', 'days_in_month', 'basic_wage', 'fixed_overtime', 'leave_pay', 'other_allowance', 'gross_pay',
        'total_additions', 'total_deductions', 'net_pay', 'allotment_amount', 'cash_to_crew',
    ];

    protected function casts(): array
    {
        $money = array_fill_keys(['basic_wage', 'fixed_overtime', 'leave_pay', 'other_allowance', 'gross_pay',
            'total_additions', 'total_deductions', 'net_pay', 'allotment_amount', 'cash_to_crew'], 'decimal:2');

        return $money + ['period_start' => 'date', 'period_end' => 'date'];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class);
    }

    /** Hitung ulang total dari komponen + baris tambahan/potongan + allotment. */
    public function recalculate(): void
    {
        $this->loadMissing('lines');
        $gross = (float) $this->basic_wage + (float) $this->fixed_overtime + (float) $this->leave_pay + (float) $this->other_allowance;
        $add = (float) $this->lines->where('type', 'addition')->sum('amount');
        $ded = (float) $this->lines->where('type', 'deduction')->sum('amount');
        $net = round($gross + $add - $ded, 2);

        $allotment = 0;
        foreach ($this->crew->allotments()->where('is_active', true)->get() as $a) {
            $allotment += $a->amountFrom(max(0, $net));
        }
        $allotment = min(max(0, $net), round($allotment, 2));

        $this->forceFill([
            'gross_pay'        => round($gross, 2),
            'total_additions'  => round($add, 2),
            'total_deductions' => round($ded, 2),
            'net_pay'          => $net,
            'allotment_amount' => $allotment,
            'cash_to_crew'     => round($net - $allotment, 2),
        ])->save();
    }
}
