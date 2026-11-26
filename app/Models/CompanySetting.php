<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CompanySetting extends Model
{
    use Auditable;

    protected const CACHE_KEY = 'company_settings';

    protected string $auditLogName = 'settings';

    protected $fillable = [
        'company_name',
        'short_name',
        'logo',
        'address',
        'phone',
        'email',
        'website',
        'npwp',
        'siuppak_number',
        'notification_emails',
        'reminder_days_critical',
        'reminder_days_warning',
    ];

    protected function casts(): array
    {
        return [
            'reminder_days_critical' => 'integer',
            'reminder_days_warning'  => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Ambil pengaturan aktif (singleton, di-cache). */
    public static function current(): self
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            if (! Schema::hasTable('company_settings')) {
                return new self(['company_name' => config('app.name')]);
            }

            return self::query()->first() ?? self::create([
                'company_name'           => config('app.name'),
                'reminder_days_critical' => 30,
                'reminder_days_warning'  => 90,
            ]);
        });
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    /** Daftar email notifikasi dalam bentuk array. */
    public function getNotificationEmailListAttribute(): array
    {
        return collect(explode(',', (string) $this->notification_emails))
            ->map(fn ($e) => trim($e))
            ->filter()
            ->values()
            ->all();
    }
}
