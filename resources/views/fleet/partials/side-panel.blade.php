{{-- Panel kanan kapal (compliance problems, overdue, close to EOC). Butuh: $vessel, $summary --}}
<div class="fleet-side">
    <div class="card mb-3">
        <div class="side-title">{{ __('Check Compliance Problems') }}</div>
        <div class="list-group list-group-flush">
            @forelse ($summary['problems']->merge($summary['warnings']) as $r)
                <a href="{{ route('fleet.crew', [$vessel, $r['crew']]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                   title="{{ $r['compliance']['issues']->implode("\n") }}">
                    <span><strong class="text-muted me-1">{{ $r['rank']?->code }}</strong>{{ $r['crew']->full_name }}</span>
                    @if ($r['compliance']['problems'])
                        <span class="badge badge-danger">{{ $r['compliance']['problems'] }}</span>
                    @else
                        <span class="badge badge-warning">{{ $r['compliance']['warnings'] }}</span>
                    @endif
                </a>
            @empty
                <div class="list-group-item text-success small"><i class="bi bi-check-circle me-1"></i>{{ __('Semua crew comply.') }}</div>
            @endforelse
        </div>
    </div>

    <div class="card mb-3">
        <div class="side-title">{{ __('Ship Staff Overdue') }}</div>
        <div class="list-group list-group-flush">
            @forelse ($summary['overdue'] as $r)
                <a href="{{ route('fleet.crew', [$vessel, $r['crew']]) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                    <span><strong class="text-muted me-1">{{ $r['rank']?->code }}</strong>{{ $r['crew']->full_name }}</span>
                    <span class="text-danger fw-semibold" title="{{ __('Hari lewat dari akhir kontrak') }}">{{ $r['contract']['overdue'] }}</span>
                </a>
            @empty
                <div class="list-group-item text-muted small">{{ __('Tidak ada.') }}</div>
            @endforelse
        </div>
    </div>

    <div class="card mb-3">
        <div class="side-title">{{ __('Ship Staff Close to EOC') }}</div>
        <div class="list-group list-group-flush">
            @forelse ($summary['eoc'] as $r)
                <a href="{{ route('fleet.crew', [$vessel, $r['crew']]) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                    <span><strong class="text-muted me-1">{{ $r['rank']?->code }}</strong>{{ $r['crew']->full_name }}</span>
                    <span class="text-warning fw-semibold" title="{{ __('Hari menuju akhir kontrak') }}">{{ $r['contract']['days_left'] }}</span>
                </a>
            @empty
                <div class="list-group-item text-muted small">{{ __('Tidak ada (≤ :days hari).', ['days' => \App\Http\Controllers\Fleet\FleetController::EOC_DAYS]) }}</div>
            @endforelse
        </div>
    </div>
</div>
