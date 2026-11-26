<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RestoreCrewing extends Command
{
    protected $signature = 'crewing:restore {archive} {--check-only : Hanya periksa integritas dan kecocokan struktur} {--confirm-database= : Nama database tujuan, wajib untuk pemulihan}';

    protected $description = 'Periksa atau pulihkan backup terenkripsi; pemulihan mengganti seluruh isi database';

    public function handle(BackupService $backup): int
    {
        $path = (string) $this->argument('archive');
        if (! is_file($path)) {
            $path = config('backups.path').'/'.basename($path);
        }
        $backup->inspect($path, true);
        if ($this->option('check-only')) {
            $this->info('Integritas arsip dan struktur database sesuai.');

            return self::SUCCESS;
        }
        if ($this->option('confirm-database') !== DB::connection()->getDatabaseName()) {
            $this->error('Pemulihan dibatalkan. --confirm-database harus sama dengan database tujuan.');

            return self::FAILURE;
        }
        if (! app()->isDownForMaintenance()) {
            $this->error('Jalankan php artisan down sebelum memulihkan database.');

            return self::FAILURE;
        }
        $backup->restore($path);
        $this->info('Database dan berkas pada snapshot berhasil dipulihkan.');

        return self::SUCCESS;
    }
}
