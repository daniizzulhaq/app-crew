<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManningScale extends Model
{
    use Auditable;

    protected string $auditLogName = 'manning-scales';

    protected $fillable = ['vessel_id', 'rank_id', 'required_count'];

    protected function casts(): array
    {
        return ['required_count' => 'integer'];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }
}
