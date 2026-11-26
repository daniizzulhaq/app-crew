<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelHotel extends Model
{
    use Auditable;

    protected string $auditLogName = 'hotels';

    protected $fillable = ['travel_request_id', 'vendor_id', 'hotel_name', 'check_in', 'check_out', 'currency_id', 'cost', 'notes'];

    protected function casts(): array
    {
        return ['check_in' => 'date', 'check_out' => 'date', 'cost' => 'decimal:2'];
    }

    public function travelRequest(): BelongsTo
    {
        return $this->belongsTo(TravelRequest::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function getNightsAttribute(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }
}
