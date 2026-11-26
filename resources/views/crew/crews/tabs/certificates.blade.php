@php $type = 'certificates'; @endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Sertifikat') }}</span>
        @can('crews.edit')<button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</button>@endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Sertifikat') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Penerbit') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku Sampai') }}</th><th>{{ __('File') }}</th><th>{{ __('Verifikasi') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td><span class="fw-medium">{{ $item->certificateType->code }}</span> <span class="small text-muted d-block">{{ __($item->certificateType->name) }}</span></td>
                    <td>{{ $item->number }}</td>
                    <td>{{ $item->issuer ?: '—' }}</td>
                    <td>{{ fdate($item->issue_date) }}</td>
                    <td>{{ expiry_badge($item->expiry_date) }}</td>
                    <td>@if ($item->file_url)<a href="{{ $item->file_url }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> {{ __('Lihat') }}</a>@else — @endif</td>
                    <td>@include('crew.records._verification')</td>
                    <td class="text-end text-nowrap">@include('crew.crews.tabs._row-actions')</td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state">{{ __('Belum ada sertifikat.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('crew.crews.tabs._add-modal', ['title' => __('Sertifikat'), 'record' => new \App\Models\CrewCertificate()])

@include('crew.records._review-modals')
