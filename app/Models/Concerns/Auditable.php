<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Trait audit trail standar aplikasi.
 *
 * Pemakaian di model:
 *   use Auditable;
 *   protected string $auditLogName = 'crews';      // = kunci modul di config/crewing.php
 *   protected array  $auditExcept  = ['updated_at']; // opsional
 *
 * Jika model punya kolom crew_id (atau model Crew itu sendiri), crew_id
 * disimpan di properties sehingga bisa ditampilkan di tab Log Aktivitas crew.
 */
trait Auditable
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->auditLogName ?? $this->getTable())
            ->logFillable()
            ->logExcept(array_merge(['password', 'remember_token', 'updated_at', 'created_at'], $this->auditExcept ?? []))
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created'  => 'dibuat',
                'updated'  => 'diubah',
                'deleted'  => 'dihapus',
                'restored' => 'dipulihkan',
                default    => $event,
            });
    }

    public function beforeActivityLogged(Model $activity, string $event): void
    {
        $crewId = $this instanceof \App\Models\Crew ? $this->getKey() : ($this->crew_id ?? null);

        if ($crewId) {
            $activity->properties = collect($activity->properties ?? [])->put('crew_id', (int) $crewId);
        }
    }
}
