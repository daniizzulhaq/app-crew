<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeaServiceRecord extends Model
{
    use Auditable;

    protected string $auditLogName = 'sea-services';

    protected $fillable = [
        'crew_id', 'assignment_id', 'source', 'vessel_name', 'vessel_type_id', 'company_name', 'flag', 'gt',
        'engine_type', 'rank_id', 'sign_on_date', 'sign_off_date', 'sign_off_reason', 'remarks',
    ];

    protected function casts(): array
    {
        return ['sign_on_date' => 'date', 'sign_off_date' => 'date', 'gt' => 'integer'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function vesselType(): BelongsTo
    {
        return $this->belongsTo(VesselType::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function getDaysAttribute(): int
    {
        return (int) $this->sign_on_date->diffInDays($this->sign_off_date ?? today()) + 1;
    }

    /** Format masa layar: "1 th 3 bln 12 hr". */
    public static function formatDuration(int $days): string
    {
        $y = intdiv($days, 365);
        $m = intdiv($days % 365, 30);
        $d = ($days % 365) % 30;

        return trim(($y ? __(':years th', ['years' => $y]).' ' : '').($m ? __(':months bln', ['months' => $m]).' ' : '').($d || (! $y && ! $m) ? __(':days hr', ['days' => $d]) : ''));
    }
}
