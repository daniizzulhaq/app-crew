<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crew\CrewBankAccountRequest;
use App\Http\Requests\Crew\CrewCertificateRequest;
use App\Http\Requests\Crew\CrewDocumentRequest;
use App\Http\Requests\Crew\CrewFamilyRequest;
use App\Http\Requests\Crew\CrewMedicalRequest;
use App\Http\Requests\Crew\SeaServiceRequest;
use App\Models\Bank;
use App\Models\CertificateType;
use App\Models\Crew;
use App\Models\CrewBankAccount;
use App\Models\CrewCertificate;
use App\Models\CrewDocument;
use App\Models\CrewFamily;
use App\Models\CrewMedical;
use App\Models\Currency;
use App\Models\DocumentType;
use App\Models\Rank;
use App\Models\SeaServiceRecord;
use App\Models\Vendor;
use App\Models\VesselType;
use App\Support\PrivateFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Data turunan crew pada tab detail: keluarga, rekening, dokumen, sertifikat, medical, sea service eksternal.
 * URL: /crew/crews/{crew}/records/{type}[/{id}]
 */
class CrewRecordController extends Controller implements HasMiddleware
{
    public const TYPES = [
        'families' => ['model' => CrewFamily::class,       'request' => CrewFamilyRequest::class,      'label' => 'Data keluarga',      'file' => false],
        'banks' => ['model' => CrewBankAccount::class,  'request' => CrewBankAccountRequest::class, 'label' => 'Rekening bank',      'file' => false],
        'documents' => ['model' => CrewDocument::class,     'request' => CrewDocumentRequest::class,    'label' => 'Dokumen',            'file' => true],
        'certificates' => ['model' => CrewCertificate::class,  'request' => CrewCertificateRequest::class, 'label' => 'Sertifikat',         'file' => true],
        'medicals' => ['model' => CrewMedical::class,      'request' => CrewMedicalRequest::class,     'label' => 'Data medical',       'file' => true],
        'sea-services' => ['model' => SeaServiceRecord::class, 'request' => SeaServiceRequest::class,      'label' => 'Riwayat berlayar',   'file' => false],
    ];

    public static function middleware(): array
    {
        return [new Middleware('permission:crews.edit')];
    }

    public function store(Crew $crew, string $type): RedirectResponse
    {
        $cfg = $this->config($type);
        $data = $this->payload($cfg, $crew, $type);

        DB::transaction(function () use ($cfg, $crew, $data, $type) {
            $record = $cfg['model']::create($data + ['crew_id' => $crew->id]);
            $this->afterSave($type, $record);
        });

        return redirect()->route('crew.crews.show', [$crew, 'tab' => $type])->with('success', __(':value1 berhasil ditambahkan.', ['value1' => __($cfg['label'])]));
    }

    public function edit(Crew $crew, string $type, int $id): View
    {
        $cfg = $this->config($type);
        $record = $cfg['model']::where('crew_id', $crew->id)->findOrFail($id);
        $this->guardInternalSeaService($type, $record);

        return view('crew.records.edit', $this->options($type) + [
            'crew' => $crew, 'type' => $type, 'record' => $record, 'label' => $cfg['label'], 'hasFile' => $cfg['file'],
        ]);
    }

    public function update(Crew $crew, string $type, int $id): RedirectResponse
    {
        $cfg = $this->config($type);
        $record = $cfg['model']::where('crew_id', $crew->id)->findOrFail($id);
        $this->guardInternalSeaService($type, $record);
        $data = $this->payload($cfg, $crew, $type, $record);

        $previousFile = $cfg['file'] ? $record->file_path : null;
        DB::transaction(function () use ($record, $data, $type, $previousFile) {
            $record->update($data);
            $this->afterSave($type, $record);
            if (isset($data['file_path']) && $previousFile !== $data['file_path']) {
                PrivateFiles::deleteAfterCommit($previousFile);
            }
        });

        return redirect()->route('crew.crews.show', [$crew, 'tab' => $type])->with('success', __(':value1 berhasil diperbarui.', ['value1' => __($cfg['label'])]));
    }

    public function destroy(Crew $crew, string $type, int $id): RedirectResponse
    {
        $cfg = $this->config($type);
        $record = $cfg['model']::where('crew_id', $crew->id)->findOrFail($id);
        $this->guardInternalSeaService($type, $record);

        $record->delete();
        if ($cfg['file'] && $record->file_path) {
            Storage::disk('private')->delete($record->file_path);
        }

        return redirect()->route('crew.crews.show', [$crew, 'tab' => $type])->with('success', __(':value1 berhasil dihapus.', ['value1' => __($cfg['label'])]));
    }

    /** Pilihan dropdown untuk form per jenis data. */
    public static function options(string $type): array
    {
        return match ($type) {
            'banks' => ['banks' => Bank::active()->orderBy('name')->pluck('name', 'id'), 'currencies' => Currency::active()->orderBy('code')->pluck('code', 'id')],
            'documents' => (function () {
                $types = DocumentType::active()->orderBy('name')->get();

                return [
                    'documentTypes' => $types->pluck('name', 'id'),
                    // Jenis seumur hidup: form menampilkan "Seumur Hidup" alih-alih tanggal berlaku
                    'documentLifetime' => $types->reject->has_expiry->pluck('id')->values(),
                ];
            })(),
            'certificates' => (function () {
                $types = CertificateType::active()->orderBy('name')->get();

                return [
                    'certificateTypes' => $types->mapWithKeys(fn ($c) => [$c->id => $c->code.' - '.__($c->name)]),
                    // Masa berlaku default (bulan) per jenis, untuk hitung otomatis "Berlaku Sampai" di form
                    'certificateValidity' => $types->filter(fn ($c) => $c->has_expiry && $c->validity_months)->mapWithKeys(fn ($c) => [$c->id => $c->validity_months]),
                    'certificateLifetime' => $types->reject->has_expiry->pluck('id')->values(),
                ];
            })(),
            'medicals' => ['clinics' => Vendor::ofType('medical_clinic')->pluck('name', 'id')],
            'sea-services' => [
                'ranks' => Rank::active()->ordered()->get()->mapWithKeys(fn ($r) => [$r->id => "$r->code - $r->name"]),
                'vesselTypes' => VesselType::active()->orderBy('name')->pluck('name', 'id'),
            ],
            default => [],
        };
    }

    protected function config(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type];
    }

    /** Validasi via Form Request + upload file. */
    protected function payload(array $cfg, Crew $crew, string $type, $record = null): array
    {
        /** @var FormRequest $request */
        $request = app($cfg['request']);
        $data = collect($request->validated())->except(['file', 'crew_id'])->all();

        if ($type === 'sea-services') {
            $data['source'] = 'external';
        }

        if ($cfg['file'] && $request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store("crews/{$crew->id}/$type", 'private');
        }

        return $data;
    }

    /** Hanya satu rekening utama & satu next of kin. */
    protected function afterSave(string $type, $record): void
    {
        if ($type === 'banks' && $record->is_primary) {
            CrewBankAccount::where('crew_id', $record->crew_id)->where('id', '!=', $record->id)->update(['is_primary' => false]);
        }
        if ($type === 'families' && $record->is_next_of_kin) {
            CrewFamily::where('crew_id', $record->crew_id)->where('id', '!=', $record->id)->update(['is_next_of_kin' => false]);
        }
    }

    protected function guardInternalSeaService(string $type, $record): void
    {
        if ($type === 'sea-services' && $record->source === 'internal') {
            abort(403, __('Riwayat berlayar internal dibuat otomatis dari sign off dan tidak dapat diubah manual.'));
        }
    }
}
