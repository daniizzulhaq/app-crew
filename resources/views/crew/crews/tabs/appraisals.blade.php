<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Penilaian Kinerja') }}</span>
        @can('appraisals.create')
            <a href="{{ route('crew.appraisals.create', ['crew_id' => $crew->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Penilaian') }}</a>
        @endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Penilai') }}</th><th class="text-center">{{ __('Skor') }}</th><th>{{ __('Rehire') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $ap)
                <tr>
                    <td>{{ fdate($ap->appraisal_date) }}</td>
                    <td>{{ $ap->assignment?->vessel?->name ?? '—' }}</td>
                    <td>{{ $ap->appraiser_name }} <span class="text-muted small">({{ \App\Support\Options::label('appraiser_rank', $ap->appraiser_rank) }})</span></td>
                    <td class="text-center fw-medium">{{ $ap->average_score }} <span class="small text-muted d-block">{{ $ap->score_label }}</span></td>
                    <td>@if ($ap->rehire_recommended)<span class="badge text-bg-success">{{ __('Ya') }}</span>@else<span class="badge text-bg-danger">{{ __('Tidak') }}</span>@endif</td>
                    <td class="text-end"><a href="{{ route('crew.appraisals.show', $ap) }}" class="btn btn-sm btn-light">{{ __('Detail') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state">{{ __('Belum ada penilaian.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
