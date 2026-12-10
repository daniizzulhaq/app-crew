<?php

namespace App\Support;

use App\Models\Applicant;
use App\Models\ApplicantCertificate;
use App\Models\ApplicantDocument;
use App\Models\Contract;
use App\Models\CrewCertificate;
use App\Models\CrewDocument;
use App\Models\CrewMedical;
use App\Models\TravelTicket;
use App\Models\TravelVisa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PrivateFiles
{
    public const TYPES = [
        'documents' => [CrewDocument::class, 'file_path', 'crews.view'],
        'certificates' => [CrewCertificate::class, 'file_path', 'crews.view'],
        'medicals' => [CrewMedical::class, 'file_path', 'crews.view'],
        'contracts' => [Contract::class, 'file_path', 'contracts.view'],
        'applicants' => [Applicant::class, 'cv_path', 'applicants.view'],
        'applicant-documents' => [ApplicantDocument::class, 'file_path', 'applicants.view'],
        'applicant-certificates' => [ApplicantCertificate::class, 'file_path', 'applicants.view'],
        'tickets' => [TravelTicket::class, 'file_path', 'tickets.view'],
        'visas' => [TravelVisa::class, 'file_path', 'visas.view'],
    ];

    public static function validPath(string $path): bool
    {
        return $path !== '' && ! str_contains($path, '\\') && ! str_contains($path, ':')
            && ! str_starts_with($path, '/') && ! preg_match('~(^|/)\.{1,2}(/|$)~', $path);
    }

    public static function deleteAfterCommit(?string $path): void
    {
        if (! $path || ! self::validPath($path)) {
            return;
        }
        DB::afterCommit(function () use ($path) {
            try {
                Storage::disk('private')->delete($path);
            } catch (\Throwable) {
                // A cleanup failure must never invalidate a newly saved document.
                Log::warning('Private file cleanup deferred', ['path' => $path]);
            }
        });
    }
}
