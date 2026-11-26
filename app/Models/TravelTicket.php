<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelTicket extends Model
{
    use Auditable;

    protected string $auditLogName = 'tickets';

    protected $fillable = [
        'travel_request_id', 'vendor_id', 'transport_type', 'carrier', 'flight_number', 'booking_code',
        'departure_place', 'arrival_place', 'departure_at', 'arrival_at', 'currency_id', 'price', 'file_path',
    ];

    protected function casts(): array
    {
        return ['departure_at' => 'datetime', 'arrival_at' => 'datetime', 'price' => 'decimal:2'];
    }

    public function travelRequest(): BelongsTo
    {
        return $this->belongsTo(TravelRequest::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? route('files.show', ['type' => 'tickets', 'id' => $this->id]) : null;
    }
}
