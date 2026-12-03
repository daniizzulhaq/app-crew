@php $type = 'sea-services'; @endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Riwayat Berlayar') }} <span class="text-muted fw-normal small">{{ __('· total') }} {{ \App\Models\SeaServiceRecord::formatDuration($items->sum(fn ($s) => $s->days)) }}</span></span>
        @can('crews.edit')<button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Eksternal') }}</button>@endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Kapal') }}</th><th>{{ __('Perusahaan') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Masa') }}</th><th>{{ __('Sumber') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td><span class="fw-medium">{{ $item->vessel_name }}</span> <span class="small text-muted d-block">{{ \App\Support\Options::translateValue($item->vesselType?->name) }} {{ $item->gt ? '· GT '.number_format($item->gt) : '' }} {{ $item->flag ? '· '.$item->flag : '' }}</span></td>
                    <td>{{ $item->company_name ?: '—' }}</td>
                    <td>{{ $item->rank?->code ?? '—' }}</td>
                    <td>{{ fdate($item->sign_on_date) }}</td>
                    <td>{{ fdate($item->sign_off_date) }}</td>
                    <td class="text-nowrap">{{ \App\Models\SeaServiceRecord::formatDuration($item->days) }}</td>
                    <td>{{ \App\Support\Options::label('sea_service_source', $item->source) }}</td>
                    <td class="text-end text-nowrap">
                        @if ($item->source === 'external') @include('crew.crews.tabs._row-actions') @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state">{{ __('Belum ada riwayat berlayar.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white small text-muted">{{ __('Riwayat internal dibuat otomatis saat sign off dan tidak dapat diubah manual.') }}</div>
</div>
@include('crew.crews.tabs._add-modal', ['title' => __('Riwayat Berlayar Eksternal'), 'record' => new \App\Models\SeaServiceRecord(['rank_id' => $crew->rank_id])])
