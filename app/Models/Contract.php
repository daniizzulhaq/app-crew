<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    use Auditable;

    protected string $auditLogName = 'contracts';

    protected $fillable = [
        'assignment_id', 'crew_id', 'contract_no', 'duration_months', 'start_date', 'end_date', 'currency_id',
        'basic_wage', 'fixed_overtime', 'leave_pay', 'other_allowance', 'file_path', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'end_date' => 'date', 'duration_months' => 'integer',
            'basic_wage' => 'decimal:2', 'fixed_overtime' => 'decimal:2', 'leave_pay' => 'decimal:2', 'other_allowance' => 'decimal:2',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function getTotalWageAttribute(): float
    {
        return (float) $this->basic_wage + (float) $this->fixed_overtime + (float) $this->leave_pay + (float) $this->other_allowance;
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? route('files.show', ['type' => 'contracts', 'id' => $this->id]) : null;
    }

    public static function nextNumber(): string
    {
        $prefix = 'CTR-'.now()->format('Y').'-';
        $last = static::where('contract_no', 'like', $prefix.'%')->orderByDesc('contract_no')->value('contract_no');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }
}
