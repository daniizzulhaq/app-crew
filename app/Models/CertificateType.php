<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CertificateType extends Model
{
    use Auditable;

    protected string $auditLogName = 'certificate-types';

    protected $fillable = ['code', 'name', 'category', 'has_expiry', 'validity_months', 'is_active'];

    protected function casts(): array
    {
        return ['has_expiry' => 'boolean', 'is_active' => 'boolean', 'validity_months' => 'integer'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function getCategoryLabelAttribute(): string
    {
        return Options::label('certificate_category', $this->category);
    }
}
