<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crew\ApplicantCertificateRequest;
use App\Http\Requests\Crew\ApplicantDocumentRequest;
use App\Models\Applicant;
use App\Models\ApplicantCertificate;
use App\Models\ApplicantDocument;
use App\Support\PrivateFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ApplicantRecordController extends Controller implements HasMiddleware
{
    public const TYPES = [
        'documents' => ['model' => ApplicantDocument::class, 'request' => ApplicantDocumentRequest::class, 'label' => 'Dokumen'],
        'certificates' => ['model' => ApplicantCertificate::class, 'request' => ApplicantCertificateRequest::class, 'label' => 'Sertifikat'],
    ];

    public static function middleware(): array
    {
        return [new Middleware('permission:applicants.edit')];
    }

    public function store(Applicant $applicant, string $type): RedirectResponse
    {
        return $this->save($applicant, $type);
    }

    public function edit(Applicant $applicant, string $type, int $id): View
    {
        $this->guardEditable($applicant);
        $record = $applicant->{$type}()->findOrFail($id);

        return view('crew.applicants.records.edit', CrewRecordController::options($type) + [
            'applicant' => $applicant, 'type' => $type, 'record' => $record, 'label' => self::TYPES[$type]['label'],
        ]);
    }

    public function update(Applicant $applicant, string $type, int $id): RedirectResponse
    {
        return $this->save($applicant, $type, $id);
    }

    private function save(Applicant $applicant, string $type, ?int $id = null): RedirectResponse
    {
        $request = app(self::TYPES[$type]['request']);
        $data = $request->safe()->except('file');
        $newFile = null;
        try {
            DB::transaction(function () use ($applicant, $type, $id, $request, $data, &$newFile) {
                $locked = Applicant::whereKey($applicant->id)->lockForUpdate()->firstOrFail();
                $this->guardEditable($locked);
                $record = $id ? $locked->{$type}()->findOrFail($id) : $locked->{$type}()->make();
                $previousFile = $record->file_path;
                if ($request->hasFile('file')) {
                    $newFile = $request->file('file')->store("applicants/{$locked->id}/{$type}", 'private');
                    $data['file_path'] = $newFile;
                }
                $record->fill($data)->save();
                if ($newFile) {
                    PrivateFiles::deleteAfterCommit($previousFile);
                }
            });
        } catch (\Throwable $exception) {
            if ($newFile) {
                Storage::disk('private')->delete($newFile);
            }
            throw $exception;
        }

        return redirect()->route('crew.applicants.show', [$applicant, 'tab' => $type])
            ->with('success', __('Data berhasil disimpan.'));
    }

    public function destroy(Applicant $applicant, string $type, int $id): RedirectResponse
    {
        DB::transaction(function () use ($applicant, $type, $id) {
            $locked = Applicant::whereKey($applicant->id)->lockForUpdate()->firstOrFail();
            $this->guardEditable($locked);
            $record = $locked->{$type}()->findOrFail($id);
            $path = $record->file_path;
            $record->delete();
            PrivateFiles::deleteAfterCommit($path);
        });

        return redirect()->route('crew.applicants.show', [$applicant, 'tab' => $type])
            ->with('success', __('Data berhasil dihapus.'));
    }

    private function guardEditable(Applicant $applicant): void
    {
        abort_if($applicant->crew_id, 409, __('Pelamar sudah menjadi kru. Kelola dokumen dan sertifikat melalui profil kru.'));
    }
}
