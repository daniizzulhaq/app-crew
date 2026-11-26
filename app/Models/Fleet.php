<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fleet / Vessel Group: kelompok kapal yang dipimpin satu Fleet Manager. */
class Fleet extends Model
{
    use Auditable;

    protected string $auditLogName = 'fleets';

    protected $fillable = ['code', 'name', 'manager_id', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function vessels(): HasMany
    {
        return $this->hasMany(Vessel::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }
}
