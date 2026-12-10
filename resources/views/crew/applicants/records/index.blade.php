@php
    $isDocument = $type === 'documents';
    $label = $isDocument ? __('Dokumen') : __('Sertifikat');
    $editable = ! $applicant->crew_id && auth()->user()->can('applicants.edit');
@endphp

@if ($applicant->crew_id)
    <div class="alert alert-info small">
        {{ __('Pelamar sudah menjadi kru. Kelola dokumen dan sertifikat melalui profil kru.') }}
        @can('crews.view')<a href="{{ route('crew.crews.show', [$applicant->crew_id, 'tab' => $type]) }}">{{ __('Profil Lengkap') }}</a>@endcan
    </div>
@else
    <div class="alert alert-info small">{{ __('Dokumen dan sertifikat dapat diisi sejak melamar dan otomatis disalin saat pelamar dijadikan kru.') }}</div>
@endif

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ $label }}</span>
        @if ($editable)
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#applicantRecordModal"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</button>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Jenis') }}</th><th>{{ __('Nomor') }}</th><th>{{ $isDocument ? __('Tempat Terbit') : __('Penerbit') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku Sampai') }}</th><th>{{ __('File') }}</th><th>{{ __('Catatan') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="fw-medium">{{ __($isDocument ? $item->documentType->name : $item->certificateType->name) }}</td>
                    <td>{{ $item->number }}</td>
                    <td>{{ ($isDocument ? $item->issue_place : $item->issuer) ?: '-' }}</td>
                    <td>{{ fdate($item->issue_date) }}</td>
                    <td>{{ expiry_badge($item->expiry_date) }}</td>
                    <td>@if ($item->file_url)<a href="{{ $item->file_url }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> {{ __('Lihat') }}</a>@else - @endif</td>
                    <td class="small">{{ $item->notes ?: '-' }}</td>
                    <td class="text-end text-nowrap">
                        @if ($editable)
                            <a href="{{ route('crew.applicant-records.edit', [$applicant, $type, $item->id]) }}" class="btn btn-sm btn-light" title="{{ __('Ubah') }}"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('crew.applicant-records.destroy', [$applicant, $type, $item->id]) }}" class="d-inline" data-confirm="{{ __('Hapus data ini?') }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-light text-danger" title="{{ __('Hapus') }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state">{{ $isDocument ? __('Belum ada dokumen.') : __('Belum ada sertifikat.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($editable)
    @php $record = $isDocument ? new \App\Models\ApplicantDocument : new \App\Models\ApplicantCertificate; @endphp
    <div class="modal fade" id="applicantRecordModal" tabindex="-1" aria-labelledby="applicantRecordTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" action="{{ route('crew.applicant-records.store', [$applicant, $type]) }}" enctype="multipart/form-data" class="modal-content" novalidate>
                @csrf
                <div class="modal-header">
                    <h5 id="applicantRecordTitle" class="modal-title fs-6">{{ __('Tambah') }} {{ $label }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body">
                    @include('crew.records.fields.'.$type)
                    <div class="form-text mt-3">{{ __('PDF/JPG/PNG, maksimal 5 MB.') }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                </div>
            </form>
        </div>
    </div>
    @if ($errors->any())
        @push('scripts')
            <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('applicantRecordModal')).show());</script>
        @endpush
    @endif
@endif
