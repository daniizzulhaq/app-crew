<?php

namespace App\Mail;

use App\Models\CompanySetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExpiryDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $summary, public CompanySetting $setting)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf(__('[%s] Reminder Kedaluwarsa: %d expired, %d segera expired - %s'),
                $this->setting->short_name ?: $this->setting->company_name,
                $this->summary['expired'], $this->summary['critical'], now()->translatedFormat('d M Y')),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.expiry-digest');
    }
}
