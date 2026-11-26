<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rank extends Model
{
    use Auditable;

    protected string $auditLogName = 'ranks';

    protected $fillable = ['code', 'name', 'department', 'is_officer', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_officer' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function crews(): HasMany
    {
        return $this->hasMany(Crew::class);
    }

    public function matrix(): HasMany
    {
        return $this->hasMany(CertificateMatrix::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderByRaw("CASE department WHEN 'deck' THEN 1 WHEN 'engine' THEN 2 ELSE 3 END")
            ->orderBy('sort_order')->orderBy('name');
    }

    public function getDepartmentLabelAttribute(): string
    {
        return Options::label('department', $this->department);
    }
}
