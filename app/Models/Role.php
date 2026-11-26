<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use Auditable;

    public const SUPER_ADMIN = 'Super Admin';

    /** Role bawaan sistem yang tidak boleh dihapus/diubah namanya. */
    public const PROTECTED = ['Super Admin', 'Staff Crewing', 'Staff Payroll', 'Staff Travel', 'Manager'];

    protected string $auditLogName = 'roles';
    protected array $auditExcept = ['guard_name'];

    protected $fillable = ['name', 'guard_name', 'description'];

    public function isProtected(): bool
    {
        return in_array($this->name, self::PROTECTED);
    }

    public function isSuperAdmin(): bool
    {
        return $this->name === self::SUPER_ADMIN;
    }
}
