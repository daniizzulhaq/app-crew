<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    use Auditable;

    protected string $auditLogName = 'countries';

    protected $fillable = ['code', 'name', 'nationality', 'phone_code'];

    public function ports(): HasMany
    {
        return $this->hasMany(Port::class);
    }
}
