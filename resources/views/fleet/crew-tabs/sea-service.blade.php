<div class="card-header">{{ __('Sea Service —') }} {{ __('total') }} {{ \App\Models\SeaServiceRecord::formatDuration($stats['sea_days']) }}</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Kapal') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('Perusahaan') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Durasi') }}</th><th>{{ __('Sumber') }}</th></tr></thead>
        <tbody>
        @forelse ($items as $s)
            <tr>
                <td class="fw-medium">{{ $s->vessel_name }}</td>
                <td class="small">{{ \App\Support\Options::translateValue($s->vesselType?->name ?? '—') }}</td>
                <td class="small">{{ $s->company_name ?: '—' }}</td>
                <td>{{ $s->rank?->code ?? '—' }}</td>
                <td class="small">{{ fdate($s->sign_on_date) }}</td>
                <td class="small">{{ fdate($s->sign_off_date) }}</td>
                <td class="small">{{ \App\Models\SeaServiceRecord::formatDuration($s->days) }}</td>
                <td class="small">{{ \App\Support\Options::label('sea_service_source', $s->source) }}</td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="empty-state py-3">{{ __('Belum ada riwayat berlayar.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
