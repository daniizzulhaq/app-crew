<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DocumentType extends Model
{
    use Auditable;

    protected string $auditLogName = 'document-types';

    protected $fillable = ['code', 'name', 'has_expiry', 'is_mandatory', 'is_active'];

    protected function casts(): array
    {
        return ['has_expiry' => 'boolean', 'is_mandatory' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }
}
