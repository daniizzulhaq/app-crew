<div class="card-header">{{ __('Evaluation / Penilaian Kinerja') }}</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Penilai') }}</th><th class="text-center">{{ __('Nilai') }}</th><th>{{ __('Rekrut Ulang') }}</th><th>{{ __('Catatan') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $ap)
            <tr>
                <td>{{ fdate($ap->appraisal_date) }}</td>
                <td>{{ $ap->assignment?->vessel?->name ?? '—' }}</td>
                <td class="small">{{ $ap->appraiser_name }} <span class="text-muted">{{ \App\Support\Options::label('appraiser_rank', $ap->appraiser_rank) }}</span></td>
                <td class="text-center fw-semibold">{{ $ap->average_score }} <div class="small text-muted fw-normal">{{ $ap->score_label }}</div></td>
                <td>{!! $ap->rehire_recommended ? '<span class="badge badge-success">'.e(__('Ya')).'</span>' : '<span class="badge badge-danger">'.e(__('Tidak')).'</span>' !!}</td>
                <td class="small">{{ \Illuminate\Support\Str::limit($ap->remarks ?? $ap->strengths, 80) }}</td>
                <td class="text-end">
                    @can('appraisals.view')<a href="{{ route('crew.appraisals.show', $ap) }}" class="btn btn-light btn-sm"><i class="bi bi-eye"></i></a>@endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="empty-state py-3">{{ __('Belum ada penilaian.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
