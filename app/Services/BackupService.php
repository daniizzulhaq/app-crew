<?php

namespace App\Services;

use App\Support\PrivateFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class BackupService
{
    private function tables(): array
    {
        $schema = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'])
            ? DB::connection()->getDatabaseName() : null;

        return Schema::getTableListing($schema, false);
    }

    private function password(): string
    {
        $key = (string) config('backups.password');
        if ($key === '') {
            throw new RuntimeException('Kunci backup belum tersedia. Atur BACKUP_PASSWORD atau APP_KEY.');
        }

        return hash('sha256', $key);
    }

    public function create(): string
    {
        $password = $this->password();
        $root = config('backups.path');
        File::ensureDirectoryExists($root, 0700);
        $path = $root.'/crewing-'.now()->format('Ymd-His').'-'.Str::random(8).'.zip';
        $staging = $root.'/.staging-'.Str::uuid();
        File::ensureDirectoryExists($staging, 0700);
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Arsip backup tidak dapat dibuat.');
        }
        $zip->setPassword($password);
        try {
            $database = DB::transaction(function () {
                $tables = [];
                foreach ($this->tables() as $table) {
                    $rows = in_array($table, ['cache', 'cache_locks', 'sessions']) ? [] : DB::table($table)->get()->map(fn ($row) => collect((array) $row)->map(
                        fn ($value) => is_string($value) ? ['base64' => base64_encode($value)] : $value
                    )->all())->all();
                    $tables[$table] = ['columns' => Schema::getColumnListing($table), 'rows' => $rows];
                }

                return $tables;
            });
            $json = json_encode(['version' => 1, 'created_at' => now()->toIso8601String(), 'tables' => $database], JSON_THROW_ON_ERROR);
            $zip->addFromString('database.json', $json);
            $this->encryptEntry($zip, 'database.json', $password);
            $manifest = ['database_sha256' => hash('sha256', $json), 'files' => []];
            foreach (['public', 'private'] as $diskName) {
                $disk = Storage::disk($diskName);
                foreach ($disk->allFiles() as $relative) {
                    if (! PrivateFiles::validPath($relative)) {
                        throw new RuntimeException('Path berkas backup tidak valid.');
                    }
                    $entry = 'files/'.$diskName.'/'.$relative;
                    $copy = $staging.'/'.Str::uuid();
                    if (! copy($disk->path($relative), $copy)) {
                        throw new RuntimeException('Berkas backup tidak dapat disalin.');
                    }
                    $zip->addFile($copy, $entry);
                    $this->encryptEntry($zip, $entry, $password);
                    $manifest['files'][$entry] = hash_file('sha256', $copy);
                }
            }
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            $this->encryptEntry($zip, 'manifest.json', $password);
            if (! $zip->close()) {
                throw new RuntimeException('Arsip backup tidak dapat diselesaikan.');
            }
            $this->inspect($path);

            return $path;
        } catch (\Throwable $e) {
            try {
                $zip->close();
            } catch (\Throwable) {
            }
            if (is_file($path)) {
                unlink($path);
            }
            throw $e;
        } finally {
            File::deleteDirectory($staging);
        }
    }

    private function encryptEntry(ZipArchive $zip, string $entry, string $password): void
    {
        if (! $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $password)) {
            throw new RuntimeException('Enkripsi AES-256 tidak tersedia; backup dihentikan.');
        }
    }

    public function inspect(string $path, bool $requireSchema = false): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Arsip backup tidak valid.');
        }
        $zip->setPassword($this->password());
        try {
            $manifest = json_decode($zip->getFromName('manifest.json') ?: '', true, flags: JSON_THROW_ON_ERROR);
            $json = $zip->getFromName('database.json');
            if (! $json || ! hash_equals($manifest['database_sha256'], hash('sha256', $json))) {
                throw new RuntimeException('Checksum database tidak sesuai.');
            }
            $database = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            if (($database['version'] ?? null) !== 1) {
                throw new RuntimeException('Versi backup tidak didukung.');
            }
            foreach ($manifest['files'] as $entry => $hash) {
                if (! preg_match('~^files/(public|private)/(.+)$~', $entry, $m) || ! PrivateFiles::validPath($m[2])) {
                    throw new RuntimeException('Path arsip tidak aman.');
                }
                $stream = $zip->getStream($entry);
                if (! $stream) {
                    throw new RuntimeException('Berkas arsip tidak dapat dibaca.');
                }
                $ctx = hash_init('sha256');
                hash_update_stream($ctx, $stream);
                fclose($stream);
                if (! hash_equals($hash, hash_final($ctx))) {
                    throw new RuntimeException('Checksum berkas tidak sesuai.');
                }
            }
            if ($requireSchema) {
                $current = $this->tables();
                $saved = array_keys($database['tables']);
                sort($current);
                sort($saved);
                if ($current !== $saved) {
                    throw new RuntimeException('Struktur tabel berbeda. Gunakan versi migrasi yang sesuai dengan backup.');
                }
                foreach ($database['tables'] as $table => $data) {
                    $columns = Schema::getColumnListing($table);
                    $expected = $data['columns'];
                    sort($columns);
                    sort($expected);
                    if ($columns !== $expected) {
                        throw new RuntimeException('Kolom database berbeda dari backup.');
                    }
                }
            }

            return ['database' => $database, 'manifest' => $manifest];
        } finally {
            $zip->close();
        }
    }

    public function restore(string $path): void
    {
        $snapshot = $this->inspect($path, true);
        $zip = new ZipArchive;
        $zip->open($path);
        $zip->setPassword($this->password());
        $rollback = config('backups.path').'/.restore-'.Str::uuid();
        File::ensureDirectoryExists($rollback, 0700);
        $written = [];
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($snapshot, $zip, $rollback, &$written) {
                foreach ($snapshot['database']['tables'] as $table => $data) {
                    DB::table($table)->delete();
                }
                foreach ($snapshot['database']['tables'] as $table => $data) {
                    foreach (array_chunk($data['rows'], 100) as $rows) {
                        $decoded = array_map(fn ($row) => array_map(fn ($v) => is_array($v) ? base64_decode($v['base64'], true) : $v, $row), $rows);
                        DB::table($table)->insert($decoded);
                    }
                }
                foreach ($snapshot['manifest']['files'] as $entry => $hash) {
                    preg_match('~^files/(public|private)/(.+)$~', $entry, $m);
                    $disk = Storage::disk($m[1]);
                    $relative = $m[2];
                    $previous = null;
                    if ($disk->exists($relative)) {
                        $previous = $rollback.'/'.Str::uuid();
                        if (! copy($disk->path($relative), $previous)) {
                            throw new RuntimeException('Salinan pemulihan berkas gagal dibuat.');
                        }
                    }
                    $written[] = [$m[1], $relative, $previous];
                    $stream = $zip->getStream($entry);
                    try {
                        $disk->writeStream($relative, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            foreach (array_reverse($written) as [$disk, $relative, $previous]) {
                if ($previous) {
                    Storage::disk($disk)->put($relative, file_get_contents($previous));
                } else {
                    Storage::disk($disk)->delete($relative);
                }
            }
            throw $e;
        } finally {
            Schema::enableForeignKeyConstraints();
            $zip->close();
            File::deleteDirectory($rollback);
        }
    }
}
