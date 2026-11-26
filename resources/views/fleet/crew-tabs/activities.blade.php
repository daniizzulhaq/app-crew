<div class="card-header d-flex justify-content-between align-items-center">
    <span>{{ __('Training yang pernah diikuti') }} ({{ $trainings->count() }})</span>
    @can('training-participants.view')
        <a href="{{ route('training.participants.index', ['q' => $crew->crew_no]) }}" class="btn btn-light btn-sm"><i class="bi bi-mortarboard me-1"></i>{{ __('Modul Training') }}</a>
    @endcan
</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Kode') }}</th><th>{{ __('Training / Course') }}</th><th>{{ __('Penyelenggara') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Lokasi') }}</th><th class="text-center">{{ __('Nilai') }}</th><th>{{ __('Hasil') }}</th><th>{{ __('Sertifikat') }}</th></tr></thead>
        <tbody>
        @forelse ($trainings as $p)
            @php $course = $p->schedule?->course; @endphp
            <tr>
                <td class="small text-muted">{{ $course?->code }}</td>
                <td class="fw-medium">{{ $course?->name }}
                    @if ($course?->certificateType)<div class="small text-muted">→ {{ __($course->certificateType->name) }}</div>@endif
                </td>
                <td class="small">{{ $course?->provider?->name ?? '—' }}</td>
                <td class="small text-nowrap">{{ fdate($p->schedule?->start_date) }} – {{ fdate($p->schedule?->end_date) }}</td>
                <td class="small">{{ $p->schedule?->location }}</td>
                <td class="text-center">{{ $p->score ?? '—' }}</td>
                <td>{{ badge('training_result', $p->result) }}</td>
                <td class="small">{{ $p->crewCertificate?->number ?? $p->certificate_number ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="empty-state py-3"><i class="bi bi-mortarboard"></i>{{ __('Belum pernah mengikuti training.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
