<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class BackupRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['backups.path' => storage_path('framework/testing/backups-'.Str::uuid()), 'backups.password' => 'recovery-test-secret']);
        Storage::fake('public');
        Storage::fake('private');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('backups.path'));
        parent::tearDown();
    }

    public function test_backup_terenkripsi_dapat_memulihkan_database_dan_berkas(): void
    {
        $user = User::factory()->create(['name' => 'Snapshot User']);
        Storage::disk('private')->put('contracts/sample.pdf', 'private snapshot');
        Storage::disk('public')->put('company/logo.png', 'public snapshot');
        $service = app(BackupService::class);
        $path = $service->create();
        $zip = new ZipArchive;
        $zip->open($path);
        $this->assertFalse($zip->getFromName('database.json'));
        $zip->close();
        $snapshot = $service->inspect($path, true);
        $this->assertArrayHasKey('users', $snapshot['database']['tables']);
        $user->update(['name' => 'Changed']);
        Storage::disk('private')->put('contracts/sample.pdf', 'changed file');
        Storage::disk('public')->delete('company/logo.png');
        $service->restore($path);
        $this->assertSame('Snapshot User', DB::table('users')->where('id', $user->id)->value('name'));
        $this->assertSame('private snapshot', Storage::disk('private')->get('contracts/sample.pdf'));
        $this->assertSame('public snapshot', Storage::disk('public')->get('company/logo.png'));
    }

    public function test_kunci_salah_dan_restore_tanpa_konfirmasi_tidak_mengubah_data(): void
    {
        $user = User::factory()->create(['name' => 'Snapshot']);
        $service = app(BackupService::class);
        $path = $service->create();
        $user->update(['name' => 'Keep this']);
        $this->artisan('crewing:restore', ['archive' => $path])->assertFailed();
        $this->assertSame('Keep this', $user->fresh()->name);
        config(['backups.password' => 'wrong-secret']);
        try {
            $service->restore($path);
            $this->fail('Arsip dengan kunci salah harus ditolak.');
        } catch (\JsonException|\RuntimeException $e) {
            $this->assertSame('Keep this', $user->fresh()->name);
        }
    }

    public function test_berkas_yang_diubah_dalam_arsip_ditolak_sebelum_restore(): void
    {
        $user = User::factory()->create(['name' => 'Keep current data']);
        Storage::disk('private')->put('contracts/one.pdf', 'original file');
        $service = app(BackupService::class);
        $path = $service->create();
        $zip = new ZipArchive;
        $zip->open($path);
        $zip->addFromString('files/private/contracts/one.pdf', 'tampered file');
        $zip->close();
        try {
            $service->restore($path);
            $this->fail('Berkas yang diubah harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Keep current data', $user->fresh()->name);
            $this->assertSame('original file', Storage::disk('private')->get('contracts/one.pdf'));
        }
    }
}
