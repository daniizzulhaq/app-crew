<?php

namespace App\Console\Commands;

use App\Mail\ExpiryDigestMail;
use App\Models\CompanySetting;
use App\Models\OperationRun;
use App\Services\ExpiryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * ATURAN #6 - Kirim email ringkasan dokumen/sertifikat/medical yang expired & akan expired
 * ke email notifikasi di Company Settings. Dijadwalkan harian (routes/console.php).
 */
class SendExpiryReminder extends Command
{
    protected $signature = 'crewing:expiry-reminder {--dry-run : Tampilkan ringkasan tanpa mengirim email}';

    protected $description = 'Kirim ringkasan harian dokumen, sertifikat & medical crew yang expired / akan expired';

    public function handle(ExpiryService $service): int
    {
        if ($this->option('dry-run')) {
            $summary = $service->summary();
            $this->info("Dry run ? expired: {$summary['expired']}; kritis: {$summary['critical']}; peringatan: {$summary['warning']}. Tidak ada email dikirim.");

            return self::SUCCESS;
        }
        $run = OperationRun::create(['type' => 'expiry-reminder', 'status' => 'running']);
        try {
            $setting = CompanySetting::current();
            $summary = $service->summary();
            $counts = ['expired' => $summary['expired'], 'critical' => $summary['critical'], 'warning' => $summary['warning']];
            if ($summary['items']->isEmpty()) {
                $run->update(['status' => 'skipped', 'message' => 'Tidak ada dokumen yang memerlukan pengingat.', 'metadata' => $counts]);
                $this->info('Tidak ada item yang perlu diingatkan.');

                return self::SUCCESS;
            }
            $recipients = $setting->notification_email_list;
            if (! $recipients || (in_array(config('mail.default'), ['log', 'array']) && ! app()->runningUnitTests())) {
                $run->update(['status' => 'failed', 'message' => 'Email tidak dikirim. Periksa penerima di Pengaturan Perusahaan dan konfigurasi transport email.', 'metadata' => $counts]);
                $this->error('Penerima atau transport email belum siap. Tidak ada email dikirim.');

                return self::FAILURE;
            }
            Mail::to($recipients)->send(new ExpiryDigestMail($summary, $setting));
            $run->update(['status' => 'success', 'message' => 'Pengingat diterima layanan email.', 'metadata' => $counts + ['recipient_count' => count($recipients)]]);
            activity('expiry')->event('sent')->withProperties($counts)->log('email reminder kedaluwarsa dikirim');
            $this->info('Pengingat diterima layanan email.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $run->update(['status' => 'failed', 'message' => 'Pengingat gagal diproses. Periksa layanan email dan koneksi database.']);
            Log::warning('Expiry reminder failed', ['exception_class' => $e::class]);
            $this->error('Pengiriman gagal. Lihat Kesehatan Sistem untuk status proses.');

            return self::FAILURE;
        }
    }
}
