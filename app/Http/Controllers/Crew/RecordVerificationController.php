<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Crew;
use App\Models\CrewRecordReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordVerificationController extends Controller
{
    public function __invoke(Request $request, Crew $crew, string $type, int $id)
    {
        abort_unless($request->user()->can('crews.verify'), 403);
        abort_unless(in_array($type, ['documents', 'certificates', 'medicals']), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['verified', 'rejected'])],
            'notes' => ['required_if:status,rejected', 'nullable', 'string', 'max:2000'],
            'version' => ['required', 'string', 'size:64'],
        ]);
        DB::transaction(function () use ($request, $crew, $type, $id, $data) {
            $model = CrewRecordController::TYPES[$type]['model'];
            $record = $model::where('crew_id', $crew->id)->lockForUpdate()->findOrFail($id);
            if (! hash_equals($record->verificationFingerprint(), $data['version'])) {
                throw ValidationException::withMessages(['verification' => __('Data berubah sejak halaman dibuka. Muat ulang dan periksa kembali.')]);
            }
            if (! $record->file_path && empty(trim($data['notes'] ?? ''))) {
                throw ValidationException::withMessages(['notes' => __('Berkas belum diunggah. Tuliskan dasar pemeriksaan atau alasan penolakan.')]);
            }
            $record->forceFill([
                'verification_status' => $data['status'], 'verified_by' => $request->user()->id,
                'verified_at' => now(), 'verification_notes' => $data['notes'] ?? null,
            ])->save();
            CrewRecordReview::create([
                'record_type' => $type, 'record_id' => $record->id, 'status' => $data['status'],
                'reviewer_id' => $request->user()->id, 'notes' => $data['notes'] ?? null,
                'snapshot' => $record->getAttributes(),
            ]);
            activity('verification')->performedOn($record)->causedBy($request->user())
                ->withProperties(['crew_id' => $crew->id, 'status' => $data['status']])->log('pemeriksaan dokumen crew');
        });

        return back()->with('success', $data['status'] === 'verified' ? __('Data berhasil diverifikasi.') : __('Data ditolak. Alasan pemeriksaan telah dicatat.'));
    }
}
