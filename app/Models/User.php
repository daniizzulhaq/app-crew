<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, Auditable;

    protected string $auditLogName = 'users';
    protected array $auditExcept = ['last_login_at', 'email_verified_at'];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'position',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Fleet yang dipimpin user ini (sebagai Fleet Manager). */
    public function managedFleets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Fleet::class, 'manager_id');
    }

    /** Penugasan user sebagai PIC kapal. */
    public function vesselPics(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VesselPic::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    /** Nama role pertama (aplikasi memakai 1 role per user). */
    public function getRoleNameAttribute(): ?string
    {
        return $this->roles->first()?->name;
    }
}
