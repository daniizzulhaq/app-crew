<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasExpiry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelVisa extends Model
{
    use Auditable, HasExpiry;

    protected string $auditLogName = 'visas';

    protected $fillable = [
        'travel_request_id', 'crew_id', 'country_id', 'visa_type', 'visa_number', 'issue_date', 'expiry_date',
        'currency_id', 'cost', 'file_path',
    ];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'expiry_date' => 'date', 'cost' => 'decimal:2'];
    }

    public function travelRequest(): BelongsTo
    {
        return $this->belongsTo(TravelRequest::class);
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? route('files.show', ['type' => 'visas', 'id' => $this->id]) : null;
    }
}
