<?php

namespace App\Models\Concerns;

use App\Models\CompanySetting;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Untuk model yang memiliki kolom expiry_date (dokumen, sertifikat, medical, visa).
 * Level: expired (merah), critical <= 30 hari (oranye), warning <= 90 hari (kuning), valid, none.
 */
trait HasExpiry
{
    public static function expiryLevelFor(?CarbonInterface $date): string
    {
        if (! $date) {
            return 'none';
        }

        $setting = CompanySetting::current();
        $days = (int) today()->diffInDays($date, false);

        return match (true) {
            $days < 0                                    => 'expired',
            $days <= $setting->reminder_days_critical    => 'critical',
            $days <= $setting->reminder_days_warning     => 'warning',
            default                                      => 'valid',
        };
    }

    public function getExpiryLevelAttribute(): string
    {
        return self::expiryLevelFor($this->expiry_date);
    }

    public function getDaysToExpiryAttribute(): ?int
    {
        return $this->expiry_date ? (int) today()->diffInDays($this->expiry_date, false) : null;
    }

    /** Masih berlaku sampai tanggal tertentu (tanpa expiry = selalu berlaku). */
    public function isValidUntil(CarbonInterface $date): bool
    {
        return ! $this->expiry_date || $this->expiry_date->gte($date);
    }

    /** Expired atau akan expired dalam N hari. */
    public function scopeExpiringWithin(Builder $query, int $days): Builder
    {
        return $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', today()->addDays($days));
    }
}
