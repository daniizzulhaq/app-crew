@extends('layouts.app')

@section('title', __('Fleet'))

@include('fleet.partials.styles')

@section('page-actions')
    @can('vessels.create')
        <a href="{{ route('vessels.vessels.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Kapal') }}</a>
    @endcan
    @can('fleets.view')
        <a href="{{ route('fleet.groups.index') }}" class="btn btn-light btn-sm"><i class="bi bi-collection me-1"></i>{{ __('Fleet / Vessel Group') }}</a>
    @endcan
    @can('vessel-pics.view')
        <a href="{{ route('fleet.pics.index') }}" class="btn btn-light btn-sm"><i class="bi bi-people me-1"></i>{{ __('PIC Kapal') }}</a>
    @endcan
@endsection

@section('content')
    @php $pageTitle = $canAll ? __('Fleet Overview') : __('Kapal Saya'); @endphp
    @include('layouts.partials.page-header', [
        'title' => $pageTitle,
        'breadcrumbs' => [__('Fleet Management') => null, $pageTitle => null],
    ])

    @unless ($canAll)
        <div class="alert alert-info small py-2">
            <i class="bi bi-person-badge me-1"></i>{!! __('Anda melihat <strong>:count kapal</strong> yang menjadi tanggung jawab <strong>:name</strong>.', ['count' => $vessels->count(), 'name' => e(auth()->user()->name)]) !!}
            @if ($vessels->isNotEmpty())
                <div class="mt-1 d-flex flex-wrap gap-1">
                    @foreach ($vessels as $v)
                        <span class="badge badge-light">{{ $v->name }}: {{ implode(', ', $myRoles[$v->id] ?? []) }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    @endunless

    {{-- KPI --}}
    <div class="row g-3 mb-3">
        @foreach ([
            [__('Kapal'), $totals['vessels'], 'bi-water', ''],
            [__('Crew Onboard'), $totals['onboard'], 'bi-people', ''],
            [__('Posisi Kosong'), $totals['vacant'], 'bi-person-dash', $totals['vacant'] ? 'kpi-danger' : ''],
            [__('Compliance Problem'), $totals['problems'], 'bi-shield-exclamation', $totals['problems'] ? 'kpi-danger' : ''],
            [__('Overdue Kontrak'), $totals['overdue'], 'bi-alarm', $totals['overdue'] ? 'kpi-danger' : ''],
            [__('Close to EOC'), $totals['eoc'], 'bi-hourglass-split', $totals['eoc'] ? 'kpi-warning' : ''],
        ] as [$label, $value, $icon, $cls])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="fleet-kpi {{ $cls }}">
                    <div class="kpi-label"><i class="bi {{ $icon }} me-1"></i>{{ __($label) }}</div>
                    <div class="kpi-value">{{ $value }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" class="card mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-2">
                <label for="fleetFilter" class="form-label small mb-1">{{ __('Fleet / Vessel Group') }}</label>
                <select id="fleetFilter" name="fleet_id" class="form-select form-select-sm">
                    <option value="">- {{ __('Semua') }} -</option>
                    @if ($canAll)<option value="none" @selected(request('fleet_id') === 'none')>{{ __('Tanpa Fleet') }}</option>@endif
                    @foreach ($fleets as $f)<option value="{{ $f->id }}" @selected(request('fleet_id') == $f->id)>{{ $f->name }}</option>@endforeach
                </select>
            </div>
            @if ($canAll)
                <div class="col-md-2">
                    <label for="fleetManagerFilter" class="form-label small mb-1">{{ __('PIC / Fleet Manager') }}</label>
                    <select id="fleetManagerFilter" name="user_id" class="form-select form-select-sm">
                        <option value="">- {{ __('Semua') }} -</option>
                        @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-2">
                <label for="fleetTypeFilter" class="form-label small mb-1">{{ __('Jenis Kapal') }}</label>
                <select id="fleetTypeFilter" name="vessel_type_id" class="form-select form-select-sm">
                    <option value="">- {{ __('Semua') }} -</option>
                    @foreach ($vesselTypes as $id => $n)<option value="{{ $id }}" @selected(request('vessel_type_id') == $id)>{{ $n }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="fleetPrincipalFilter" class="form-label small mb-1">{{ __('Principal') }}</label>
                <select id="fleetPrincipalFilter" name="principal_id" class="form-select form-select-sm">
                    <option value="">- {{ __('Semua') }} -</option>
                    @foreach ($principals as $id => $n)<option value="{{ $id }}" @selected(request('principal_id') == $id)>{{ $n }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="fleetDateFrom" class="form-label small mb-1">{{ __('Dari') }}</label>
                <input id="fleetDateFrom" type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label for="fleetDateTo" class="form-label small mb-1">{{ __('Sampai') }}</label>
                <input id="fleetDateTo" type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button class="btn btn-primary btn-sm w-100" title="{{ __('Cari') }}"><i class="bi bi-search"></i></button>
                <a href="{{ route('fleet.index') }}" class="btn btn-light btn-sm" title="{{ __('Reset') }}"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>
    </form>

    <div class="row g-3">
        <div class="col-xl-9">
            {{-- Planned events --}}
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between">
                    <span><i class="bi bi-calendar-event me-1"></i>{{ __('Planned Events (Crew Change)') }}</span>
                    <span class="text-muted small">{{ fdate($from) }} – {{ fdate($to) }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>#</th><th>{{ __('Kapal') }}</th><th>{{ __('Fleet') }}</th><th>{{ __('Mulai') }}</th><th>{{ __('Selesai') }}</th><th class="text-center">{{ __('Off') }}</th><th class="text-center">{{ __('On') }}</th><th>{{ __('Pelabuhan') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($events as $e)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-medium">{{ $e->vessel->name }}</td>
                                <td class="small">{{ $e->vessel->fleet?->name ?? '—' }}</td>
                                <td>{{ fdate($e->starting) }}</td>
                                <td>{{ fdate($e->ending) }}</td>
                                <td class="text-center">{{ $e->off }}</td>
                                <td class="text-center">{{ $e->on }}</td>
                                <td class="small">{{ $e->ports ?: '—' }}</td>
                                <td class="text-end"><a href="{{ route('fleet.vessel', [$e->vessel, 'tab' => 'planned-changes']) }}" class="btn btn-light btn-sm" title="{{ __('Detail') }}"><i class="bi bi-journal-text"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9"><div class="empty-state py-3">{{ __('Tidak ada rencana crew change di periode ini.') }}</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Kartu kapal --}}
            <div class="row g-3">
                @forelse ($vessels as $v)
                    @php $s = $v->summary; $pct = $s['required'] ? min(100, round($s['onboard'] / $s['required'] * 100)) : 0; @endphp
                    <div class="col-md-6 col-xxl-4">
                        <a href="{{ route('fleet.vessel', $v) }}" class="card h-100 text-decoration-none text-body vessel-tile">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div>
                                        <div class="fw-semibold">{{ $v->name }}</div>
                                        <div class="text-muted small">{{ \App\Support\Options::translateValue($v->vesselType?->name) }} · {{ $v->flag?->name ?? __('Tanpa bendera') }}</div>
                                    </div>
                                    {{ badge('vessel_status', $v->status) }}
                                </div>
                                @php $op = $v->pics->where('role', 'crew_operator')->sortByDesc('is_primary')->first(); @endphp
                                <div class="small mb-2 lh-sm">
                                    <div><i class="bi bi-collection text-muted me-1"></i>{{ $v->fleet?->name ?? __('Tanpa Fleet') }}
                                        @if ($v->fleet?->manager)<span class="text-muted">{{ __('· FM') }} {{ $v->fleet->manager->name }}</span>@endif</div>
                                    <div><i class="bi bi-person-badge text-muted me-1"></i>{{ __('Crew Operator') }}:
                                        @if ($op){{ $op->user?->name }}@else<span class="text-danger">{{ __('belum ada') }}</span>@endif</div>
                                </div>
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>{{ __('Onboard') }} {{ $s['onboard'] }} / {{ $s['required'] }}</span><span>{{ $pct }}%</span>
                                </div>
                                <div class="progress mb-2" style="height:6px">
                                    <div class="progress-bar {{ $s['vacant'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ $pct }}%"></div>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    @if ($s['vacant'])<span class="badge badge-danger">{{ __(':count kosong', ['count' => $s['vacant']]) }}</span>@endif
                                    @if ($s['problems']->count())<span class="badge badge-danger"><i class="bi bi-shield-exclamation me-1"></i>{{ $s['problems']->count() }} {{ __('compliance') }}</span>@endif
                                    @if ($s['overdue']->count())<span class="badge badge-orange"><i class="bi bi-alarm me-1"></i>{{ $s['overdue']->count() }} {{ __('overdue') }}</span>@endif
                                    @if ($s['eoc']->count())<span class="badge badge-warning"><i class="bi bi-hourglass-split me-1"></i>{{ $s['eoc']->count() }} {{ __('EOC') }}</span>@endif
                                    @if (! $s['vacant'] && ! $s['problems']->count() && ! $s['overdue']->count() && ! $s['eoc']->count())
                                        <span class="badge badge-success"><i class="bi bi-check-circle me-1"></i>{{ __('Semua aman') }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card"><div class="empty-state">
                            <i class="bi bi-water"></i>
                            {{ $canAll ? __('Tidak ada kapal sesuai filter.') : __('Belum ada kapal yang ditugaskan kepada Anda. Hubungi admin untuk pembagian kapal.') }}
                        </div></div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Daftar kapal per fleet (panel kanan) --}}
        <div class="col-xl-3 fleet-side">
            @foreach ($byFleet as $fleetName => $list)
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#mgr-{{ $loop->index }}" role="button">
                        <span><i class="bi bi-collection me-1"></i>{{ $fleetName }}
                            @if ($list->first()->fleet?->manager)<span class="d-block fw-normal small opacity-75">{{ __('FM:') }} {{ $list->first()->fleet->manager->name }}</span>@endif
                        </span>
                        <span class="badge bg-light text-dark">{{ $list->count() }}</span>
                    </div>
                    <div class="collapse show" id="mgr-{{ $loop->index }}">
                        <div class="list-group list-group-flush">
                            @foreach ($list as $v)
                                <a href="{{ route('fleet.vessel', $v) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                                    <span>{{ strtoupper($v->name) }}</span>
                                    <span class="text-muted" title="{{ __('Crew Onboard') }}">{{ $v->summary['onboard'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
