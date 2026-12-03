<div class="card-header d-flex justify-content-between align-items-center">
    <span>{{ __('Crew Onboard (') }}{{ $summary['onboard'] }}) <span class="text-muted small">· {{ $summary['officers'] }} {{ __('officer,') }} {{ $summary['onboard'] - $summary['officers'] }} {{ __('rating') }}</span></span>
    <span class="small text-muted d-none d-md-inline">{{ __('Klik baris untuk melihat detail crew & training') }}</span>
</div>
<div class="table-responsive">
    <table class="table table-sm table-hover table-nowrap align-middle mb-0">
        <thead>
        <tr><th>#</th><th>{{ __('Rank') }}</th><th>{{ __('Nama') }}</th><th>{{ __('Kebangsaan') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Akhir Kontrak') }}</th><th class="text-center">{{ __('Bulan') }}</th><th>{{ __('Relief') }}</th><th>{{ __('Compliance') }}</th></tr>
        </thead>
        <tbody>
        @php $dept = null; @endphp
        @forelse ($summary['rows'] as $r)
            @if ($dept !== $r['rank']?->department)
                @php $dept = $r['rank']?->department; @endphp
                <tr class="req-group"><td colspan="9">{{ $r['rank']?->department_label ?? __('Lainnya') }}</td></tr>
            @endif
            @php $a = $r['assignment']; $relief = $a->reliefs->whereIn('status', ['proposed', 'approved'])->first(); @endphp
            <tr class="row-link" data-href="{{ route('fleet.crew', [$vessel, $r['crew']]) }}">
                <td class="text-muted">{{ $loop->iteration }}</td>
                <td><strong>{{ $r['rank']?->code }}</strong></td>
                <td>
                    <a href="{{ route('fleet.crew', [$vessel, $r['crew']]) }}" class="text-decoration-none fw-medium">{{ $r['crew']->full_name }}</a>
                    <div class="text-muted small">{{ $r['crew']->crew_no }}</div>
                </td>
                <td class="small">{{ \App\Support\Options::translateValue($r['crew']->nationality?->nationality ?: $r['crew']->nationality?->name ?? '—') }}</td>
                <td class="small">{{ fdate($a->sign_on_date) }}<div class="text-muted">{{ $a->signOnPort?->name }}</div></td>
                <td>
                    {{ expiry_badge($r['contract']['end_date']) }}
                </td>
                <td class="text-center">{{ $r['contract']['months_onboard'] }}</td>
                <td class="small">
                    @if ($relief)
                        {{ $relief->crew?->full_name }} <div>{{ badge('assignment_status', $relief->status) }}</div>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td>@include('fleet.partials.crew-status', ['c' => $r['compliance']])</td>
            </tr>
        @empty
            <tr><td colspan="9"><div class="empty-state">{{ __('Belum ada crew onboard.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
