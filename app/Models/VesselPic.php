<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penanggung jawab (Person In Charge) sebuah kapal dengan peran tertentu. */
class VesselPic extends Model
{
    use Auditable;

    protected string $auditLogName = 'vessels';

    protected $fillable = ['vessel_id', 'user_id', 'role', 'is_primary', 'assigned_at', 'notes'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'assigned_at' => 'date'];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getRoleLabelAttribute(): string
    {
        return Options::label('pic_role', $this->role);
    }
}
