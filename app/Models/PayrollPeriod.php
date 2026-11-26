<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    use Auditable;

    protected string $auditLogName = 'payrolls';

    protected $fillable = [
        'year', 'month', 'status', 'generated_by', 'generated_at', 'approved_by', 'approved_at', 'paid_by', 'paid_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['generated_at' => 'datetime', 'approved_at' => 'datetime', 'paid_at' => 'datetime', 'year' => 'integer', 'month' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function getStartDateAttribute(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1)->startOfDay();
    }

    public function getEndDateAttribute(): Carbon
    {
        return $this->start_date->copy()->endOfMonth()->startOfDay();
    }

    public function getLabelAttribute(): string
    {
        return $this->start_date->translatedFormat('F Y');
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }
}
