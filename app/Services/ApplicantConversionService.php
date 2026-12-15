<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\Crew;
use App\Support\PrivateFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplicantConversionService
{
    public function convert(Applicant $applicant): Crew
    {
        $copiedFiles = [];
        try {
            return DB::transaction(function () use ($applicant, &$copiedFiles) {
                $applicant = Applicant::whereKey($applicant->id)->lockForUpdate()->firstOrFail();
                if (! $applicant->canConvert()) {
                    throw ValidationException::withMessages(['applicant' => __('Hanya pelamar berstatus Diterima yang belum dikonversi yang dapat dijadikan crew.')]);
                }
                // Nomor identitas HPO pelamar dibawa ke profil kru
                $crewNo = $applicant->crew_no && ! Crew::withTrashed()->where('crew_no', $applicant->crew_no)->exists() ? $applicant->crew_no : null;
                $crew = Crew::create([
                    'crew_no' => $crewNo, 'full_name' => $applicant->full_name, 'email' => $applicant->email, 'phone' => $applicant->phone,
                    'birth_date' => $applicant->birth_date, 'birth_place' => $applicant->birth_place,
                    'nationality_id' => $applicant->nationality_id, 'address' => $applicant->address,
                    'rank_id' => $applicant->applied_rank_id, 'status' => 'standby', 'joined_at' => today(),
                    'notes' => $applicant->experience_text ?: null,
                ]);
                foreach (['documents', 'certificates'] as $type) {
                    foreach ($applicant->{$type}()->get() as $record) {
                        $data = $record->only(array_diff($record->getFillable(), ['applicant_id']));
                        if ($record->file_path) {
                            $disk = Storage::disk('private');
                            if (! PrivateFiles::validPath($record->file_path) || ! $disk->exists($record->file_path)) {
                                throw ValidationException::withMessages(['applicant' => __('Berkas pelamar tidak ditemukan. Unggah ulang berkas sebelum dijadikan kru.')]);
                            }
                            $path = "crews/{$crew->id}/{$type}/".Str::uuid().'.'.pathinfo($record->file_path, PATHINFO_EXTENSION);
                            $copiedFiles[] = $path;
                            if (! $disk->copy($record->file_path, $path)) {
                                throw new \RuntimeException('Unable to copy applicant file.');
                            }
                            $data['file_path'] = $path;
                        }
                        $crew->{$type}()->create($data);
                    }
                }
                $applicant->update(['crew_id' => $crew->id]);

                return $crew;
            });
        } catch (\Throwable $exception) {
            if ($copiedFiles) {
                Storage::disk('private')->delete($copiedFiles);
            }
            throw $exception;
        }
    }
}
