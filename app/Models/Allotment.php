<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Allotment extends Model
{
    use Auditable;

    protected string $auditLogName = 'allotments';

    protected $fillable = [
        'crew_id', 'recipient_name', 'relationship', 'bank_id', 'account_number', 'account_name', 'type', 'value', 'is_active',
    ];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /** Nominal allotment dari gaji bersih. */
    public function amountFrom(float $netPay): float
    {
        $amount = $this->type === 'percentage' ? $netPay * ((float) $this->value / 100) : (float) $this->value;

        return round(max(0, $amount), 2);
    }
}
