<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vendor extends Model
{
    use Auditable;

    protected string $auditLogName = 'vendors';

    protected $fillable = ['name', 'type', 'country_id', 'city', 'address', 'contact_person', 'phone', 'email', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function scopeOfType(Builder $q, string $type): Builder
    {
        return $q->where('type', $type)->where('is_active', true)->orderBy('name');
    }

    public function getTypeLabelAttribute(): string
    {
        return Options::label('vendor_type', $this->type);
    }
}
