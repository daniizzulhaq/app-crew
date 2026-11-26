<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduler
|--------------------------------------------------------------------------
| Jalankan di server (cron, setiap menit):
|   * * * * * cd /path/ke/project && php artisan schedule:run >> /dev/null 2>&1
| Di Windows (lokal) gunakan:  php artisan schedule:work
*/

// ATURAN #6 - email ringkasan dokumen/sertifikat/medical expired & akan expired, setiap hari 07:00
Schedule::command('crewing:expiry-reminder')
    ->dailyAt('07:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

// Bersihkan activity log lebih dari 2 tahun (tetap simpan audit trail cukup lama)
Schedule::command('activitylog:clean --days=730')->monthly();

Schedule::call(fn () => Cache::forever('operations.scheduler', now()->toIso8601String()))
    ->name('crewing-scheduler-heartbeat')->everyMinute();

Schedule::command('crewing:backup')->dailyAt('01:00')
    ->timezone(config('app.timezone'))->withoutOverlapping()->onOneServer();
