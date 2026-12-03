@extends('layouts.app')

@section('title', 'Crew Change Planning')

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Crew Change Planning', 'breadcrumbs' => ['Services' => null, 'Crew Change Planning' => null]])

    <ul class="nav nav-pills mb-3 small">
        @foreach ([30, 60, 90] as $d)
            <li class="nav-item"><a class="nav-link {{ $days === $d ? 'active' : '' }}" href="{{ route('services.crew-change.index', ['days' => $d]) }}">{{ __('Berakhir ≤') }} {{ $d }} {{ __('hari') }}</a></li>
        @endforeach
    </ul>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>{{ __('Crew Onboard') }}</th><th>{{ __('Kapal / Rank') }}</th><th>{{ __('Akhir Kontrak') }}</th><th>{{ __('Sisa') }}</th><th>{{ __('Pengganti (Relief)') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($rows as $row)
                    @php $a = $row['assignment']; @endphp
                    <tr>
                        <td><a href="{{ route('services.assignments.show', $a) }}" class="fw-medium text-decoration-none">{{ $a->crew->full_name }}</a><span class="d-block small text-muted">{{ __('sign on') }} {{ fdate($a->sign_on_date) }}</span></td>
                        <td>{{ $a->vessel->name }} <span class="d-block small text-muted">{{ $a->rank->code }} – {{ \App\Support\Options::translateValue($a->rank->name) }}</span></td>
                        <td>{{ expiry_badge($a->end_date, false) }}</td>
                        <td class="{{ $row['days_left'] < 0 ? 'text-danger fw-medium' : '' }}">{{ $row['days_left'] < 0 ? __('lewat ').abs($row['days_left']).__(' hr') : $row['days_left'].__(' hr') }}</td>
                        <td>
                            @if ($row['relief'])
                                <a href="{{ route('services.assignments.show', $row['relief']) }}" class="text-decoration-none">{{ $row['relief']->crew->full_name }}</a>
                                {{ badge('assignment_status', $row['relief']->status) }}
                                <span class="d-block small text-muted">{{ __('rencana join') }} {{ fdate($row['relief']->planned_sign_on) }}</span>
                            @elseif ($row['candidates']->isNotEmpty())
                                <div class="small text-muted mb-1">{{ __('Kandidat lolos kelayakan:') }}</div>
                                @foreach ($row['candidates'] as $c)
                                    <div class="small">
                                        <a href="{{ route('crew.crews.show', $c) }}" class="text-decoration-none">{{ $c->full_name }}</a>
                                        @can('assignments.create')
                                            · <a href="{{ route('services.assignments.create', ['crew_id' => $c->id, 'vessel_id' => $a->vessel_id, 'rank_id' => $a->rank_id, 'relief_for_id' => $a->id, 'planned_sign_on' => $a->end_date->copy()->max(today())->toDateString(), 'planned_sign_off' => $a->end_date->copy()->max(today())->addMonths($a->contract?->duration_months ?: 9)->toDateString()]) }}">{{ __('tunjuk') }}</a>
                                        @endcan
                                    </div>
                                @endforeach
                            @else
                                <span class="text-danger small"><i class="bi bi-exclamation-circle me-1"></i>{{ __('Belum ada kandidat yang lolos') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('crew.eligible.index', ['rank_id' => $a->rank_id, 'vessel_type_id' => $a->vessel->vessel_type_id, 'sign_on' => $a->end_date->copy()->max(today())->toDateString(), 'duration' => $a->contract?->duration_months ?: 9]) }}" class="btn btn-sm btn-light text-nowrap">
                                <i class="bi bi-search me-1"></i>{{ __('Cari Pengganti') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-calendar-check"></i>{{ __('Tidak ada kontrak yang berakhir dalam') }} {{ $days }} {{ __('hari.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
