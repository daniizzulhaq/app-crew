<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Blacklist extends Model
{
    use Auditable;

    protected string $auditLogName = 'blacklist';

    protected $fillable = [
        'crew_id', 'reason', 'blacklisted_at', 'blacklisted_by', 'previous_status', 'lifted_at', 'lifted_by', 'lift_reason',
    ];

    protected function casts(): array
    {
        return ['blacklisted_at' => 'date', 'lifted_at' => 'date'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class)->withTrashed();
    }

    public function blacklistedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blacklisted_by');
    }

    public function liftedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lifted_by');
    }

    public function isActive(): bool
    {
        return $this->lifted_at === null;
    }
}
