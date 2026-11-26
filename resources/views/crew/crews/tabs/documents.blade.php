@php $type = 'documents'; @endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Dokumen') }}</span>
        @can('crews.edit')<button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</button>@endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Jenis') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Tempat Terbit') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku Sampai') }}</th><th>{{ __('File') }}</th><th>{{ __('Verifikasi') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="fw-medium">{{ __($item->documentType->name) }}</td>
                    <td>{{ $item->number }}</td>
                    <td>{{ $item->issue_place ?: '—' }}</td>
                    <td>{{ fdate($item->issue_date) }}</td>
                    <td>{{ expiry_badge($item->expiry_date) }}</td>
                    <td>@if ($item->file_url)<a href="{{ $item->file_url }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> {{ __('Lihat') }}</a>@else — @endif</td>
                    <td>@include('crew.records._verification')</td>
                    <td class="text-end text-nowrap">@include('crew.crews.tabs._row-actions')</td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state">{{ __('Belum ada dokumen.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@php $missing = \App\Models\DocumentType::where('is_mandatory', true)->where('is_active', true)->whereNotIn('id', $items->pluck('document_type_id'))->pluck('name'); @endphp
@if ($missing->isNotEmpty())
    <div class="alert alert-warning small mt-3 mb-0"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Dokumen wajib belum ada:') }} <strong>{{ $missing->map(fn ($name) => __($name))->implode(', ') }}</strong></div>
@endif
@include('crew.crews.tabs._add-modal', ['title' => __('Dokumen'), 'record' => new \App\Models\CrewDocument()])

@include('crew.records._review-modals')
