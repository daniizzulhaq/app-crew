<div class="card-header">{{ __('Dokumen') }} ({{ $crew->documents->count() }})</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Dokumen') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Tempat Terbit') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku s/d') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($crew->documents->sortBy('documentType.name') as $d)
            <tr>
                <td class="fw-medium">{{ __($d->documentType?->name) }} @if ($d->documentType?->is_mandatory)<span class="badge badge-light ms-1">{{ __('Wajib') }}</span>@endif</td>
                <td class="small">{{ $d->number }}</td>
                <td class="small">{{ $d->issue_place ?: '—' }}</td>
                <td class="small">{{ fdate($d->issue_date) }}</td>
                <td>{{ expiry_badge($d->expiry_date) }}</td>
                <td class="text-end">@if ($d->file_url)<a href="{{ $d->file_url }}" target="_blank" class="btn btn-light btn-sm"><i class="bi bi-paperclip"></i></a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state py-3">{{ __('Belum ada dokumen.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
