<?php

namespace App\Console\Commands;

use App\Models\OperationRun;
use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class BackupCrewing extends Command
{
    protected $signature = 'crewing:backup';

    protected $description = 'Backup terenkripsi database dan berkas, lalu periksa integritas arsip';

    public function handle(BackupService $backup): int
    {
        $lock = Cache::lock('crewing-backup', 3600);
        if (! $lock->get()) {
            $this->error('Backup lain masih berjalan.');

            return self::FAILURE;
        }
        $run = Schema::hasTable('operation_runs') ? OperationRun::create(['type' => 'backup', 'status' => 'running']) : null;
        try {
            $path = $backup->create();
            $run?->update(['status' => 'success', 'message' => 'Backup terenkripsi dan pemeriksaan checksum berhasil.', 'metadata' => ['file' => basename($path)]]);
            Cache::forever('operations.backup', ['at' => now()->toIso8601String(), 'file' => basename($path)]);
            $this->info('Backup terenkripsi dan checksum berhasil: '.basename($path));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $run?->update(['status' => 'failed', 'message' => 'Backup gagal. Periksa ruang penyimpanan, izin folder, dan kunci backup.']);
            $this->error('Backup gagal: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
