<?php

namespace App\Console\Commands;

use App\Support\PrivateFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SecureLegacyFiles extends Command
{
    protected $signature = 'crewing:secure-files {--dry-run : Periksa tanpa memindahkan berkas}';

    protected $description = 'Pindahkan berkas sensitif lama ke penyimpanan privat setelah verifikasi checksum';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('private');
        $paths = collect();
        foreach (PrivateFiles::TYPES as [$model, $field]) {
            $paths = $paths->merge($model::whereNotNull($field)->pluck($field));
        }
        // Include obsolete uploads in the sensitive folders so old public links stop working too.
        $paths = $paths->merge(collect($public->allFiles())->filter(fn ($p) => preg_match(
            '~^(applicants/|contracts/|travel/(tickets|visas)/|crews/\d+/(documents|certificates|medicals)/)~', $p
        )))->unique()->filter()->values();
        $moved = 0;
        $missing = 0;
        foreach ($paths as $path) {
            if (! PrivateFiles::validPath($path)) {
                $this->error('Path berkas tidak valid; pemindahan dihentikan.');

                return self::FAILURE;
            }
            if (! $public->exists($path)) {
                if (! $private->exists($path)) {
                    $missing++;
                }

                continue;
            }
            if (! $this->option('dry-run')) {
                $sourceHash = hash_file('sha256', $public->path($path));
                if (! $private->exists($path)) {
                    $stream = $public->readStream($path);
                    try {
                        $private->writeStream($path, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }
                if (! hash_equals($sourceHash, hash_file('sha256', $private->path($path)))) {
                    throw new RuntimeException('Checksum berbeda. Salinan publik dipertahankan.');
                }
                if (! $public->delete($path)) {
                    throw new RuntimeException('Salinan publik belum berhasil dihapus.');
                }
            }
            $moved++;
        }
        $this->info(($this->option('dry-run') ? 'Akan dipindahkan: ' : 'Dipindahkan: ').$moved.' berkas.');
        if ($missing) {
            $this->warn("{$missing} referensi berkas tidak ditemukan; data perlu diperiksa.");
        }

        return $missing ? self::FAILURE : self::SUCCESS;
    }
}
