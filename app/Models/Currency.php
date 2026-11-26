<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use Auditable;

    protected string $auditLogName = 'currencies';

    protected $fillable = ['code', 'name', 'symbol', 'rate_to_idr', 'is_active'];

    protected function casts(): array
    {
        return ['rate_to_idr' => 'decimal:4', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public static function idr(): ?self
    {
        return static::where('code', 'IDR')->first();
    }
}
