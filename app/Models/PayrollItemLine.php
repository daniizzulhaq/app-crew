<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItemLine extends Model
{
    protected $fillable = ['payroll_item_id', 'type', 'description', 'amount', 'cash_advance_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class, 'payroll_item_id');
    }

    public function cashAdvance(): BelongsTo
    {
        return $this->belongsTo(CashAdvance::class);
    }

    public function getDisplayDescriptionAttribute(): string
    {
        if ($this->cash_advance_id && $this->cashAdvance) {
            return __('Potongan kasbon :number', ['number' => $this->cashAdvance->advance_no]);
        }

        return $this->description;
    }
}
