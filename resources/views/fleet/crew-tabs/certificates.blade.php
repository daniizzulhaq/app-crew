<div class="card-header">{{ __('Sertifikat') }} ({{ $crew->certificates->count() }})</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Sertifikat') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Penerbit') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku s/d') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($crew->certificates->sortBy('certificateType.name') as $c)
            <tr>
                <td class="fw-medium">{{ __($c->certificateType?->name) }}</td>
                <td class="small">{{ $c->certificateType?->category_label }}</td>
                <td class="small">{{ $c->number }}</td>
                <td class="small">{{ $c->issuer ?: '—' }}</td>
                <td class="small">{{ fdate($c->issue_date) }}</td>
                <td>{{ expiry_badge($c->expiry_date) }}</td>
                <td class="text-end">@if ($c->file_url)<a href="{{ $c->file_url }}" target="_blank" class="btn btn-light btn-sm"><i class="bi bi-paperclip"></i></a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="empty-state py-3">{{ __('Belum ada sertifikat.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
