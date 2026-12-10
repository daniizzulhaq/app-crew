<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrewFamily extends Model
{
    use Auditable;

    protected string $auditLogName = 'crews';

    protected $fillable = ['crew_id', 'name', 'relationship', 'birth_place', 'birth_date', 'phone', 'address', 'is_next_of_kin'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'is_next_of_kin' => 'boolean'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }
}
