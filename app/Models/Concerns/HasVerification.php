<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasVerification
{
    public static function bootHasVerification(): void
    {
        static::updating(function ($record) {
            $content = array_diff(array_keys($record->getDirty()), [
                'verification_status', 'verified_by', 'verified_at', 'verification_notes', 'updated_at',
            ]);
            if ($content) {
                $record->forceFill(['verification_status' => 'pending', 'verified_by' => null, 'verified_at' => null, 'verification_notes' => null]);
            }
        });
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function verificationFingerprint(): string
    {
        $content = array_diff_key($this->getAttributes(), array_flip([
            'verification_status', 'verified_by', 'verified_at', 'verification_notes', 'updated_at', 'created_at',
        ]));
        ksort($content);

        return hash('sha256', json_encode($content, JSON_THROW_ON_ERROR));
    }
}
