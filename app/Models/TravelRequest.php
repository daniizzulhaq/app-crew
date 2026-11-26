<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TravelRequest extends Model
{
    use Auditable, HasNumber;

    protected string $auditLogName = 'travel-requests';

    protected static string $numberColumn = 'request_no';
    protected static string $numberPrefix = 'TRV';

    protected $fillable = [
        'request_no', 'crew_id', 'assignment_id', 'purpose', 'origin', 'destination', 'travel_date', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['travel_date' => 'date'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(TravelTicket::class);
    }

    public function hotels(): HasMany
    {
        return $this->hasMany(TravelHotel::class);
    }

    public function visas(): HasMany
    {
        return $this->hasMany(TravelVisa::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->request_no.' · '.($this->crew?->full_name ?? '-').' · '.$this->origin.' → '.$this->destination;
    }

    /** Ubah status Diajukan -> Dipesan saat ada tiket/hotel pertama. */
    public function markBookedIfSubmitted(): void
    {
        if ($this->status === 'submitted') {
            $this->update(['status' => 'booked']);
        }
    }

    /** Total biaya per mata uang: ['IDR' => 1500000, 'USD' => 200] */
    public function costsByCurrency(): array
    {
        $this->loadMissing(['tickets.currency', 'hotels.currency', 'visas.currency']);
        $totals = [];
        foreach ($this->tickets as $t) {
            $totals[$t->currency->code] = ($totals[$t->currency->code] ?? 0) + (float) $t->price;
        }
        foreach ($this->hotels as $h) {
            $totals[$h->currency->code] = ($totals[$h->currency->code] ?? 0) + (float) $h->cost;
        }
        foreach ($this->visas as $v) {
            $totals[$v->currency->code] = ($totals[$v->currency->code] ?? 0) + (float) $v->cost;
        }

        return $totals;
    }
}
