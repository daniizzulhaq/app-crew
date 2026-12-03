@extends('layouts.app')

@section('title', $vessel->name)

@include('fleet.partials.styles')

@section('page-actions')
    <select class="form-select form-select-sm" style="width:auto" onchange="if (this.value) location.href = this.value" aria-label="{{ __('Pindah kapal') }}">
        @foreach ($jump as $id => $name)
            <option value="{{ route('fleet.vessel', [$id, 'tab' => $tab]) }}" @selected($id === $vessel->id)>{{ $name }}</option>
        @endforeach
    </select>
    <a href="{{ route('reports.vessel-crew', $vessel) }}" class="btn btn-light btn-sm" target="_blank"><i class="bi bi-file-pdf me-1"></i>{{ __('Crew List PDF') }}</a>
    @can('assignments.create')
        <a href="{{ route('services.assignments.create', ['vessel_id' => $vessel->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Penempatan') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $vessel->name,
        'breadcrumbs' => [__('Fleet Management') => null, 'Fleet' => route('fleet.index'), $vessel->name => null],
    ])

    {{-- Ringkasan kapal --}}
    <div class="card mb-3">
        <div class="card-body small d-flex flex-wrap row-gap-1 column-gap-4 py-2">
            <span><span class="text-muted">{{ __('IMO') }}</span> <strong>{{ $vessel->imo_number }}</strong></span>
            <span><span class="text-muted">{{ __('Jenis') }}</span> {{ \App\Support\Options::translateValue($vessel->vesselType?->name) }}</span>
            <span><span class="text-muted">{{ __('Principal') }}</span> {{ $vessel->principal?->name }}</span>
            <span><span class="text-muted">{{ __('Flag') }}</span> {{ $vessel->flag?->name ?? '—' }}</span>
            <span><span class="text-muted">{{ __('Fleet') }}</span> <strong>{{ $vessel->fleet?->name ?? '—' }}</strong></span>
            <span><span class="text-muted">{{ __('Fleet Manager') }}</span> <strong>{{ $vessel->fleet?->manager?->name ?? '—' }}</strong></span>
            @php $op = $vessel->pics->where('role', 'crew_operator')->sortByDesc('is_primary')->first(); @endphp
            <span><span class="text-muted">{{ __('Crew Operator') }}</span> <strong><i class="bi bi-person-badge me-1"></i>{{ $op?->user?->name ?? __('Belum ada') }}</strong></span>
            <span><span class="text-muted">{{ __('Onboard') }}</span> <strong>{{ $summary['onboard'] }}</strong> / {{ $summary['required'] }}
                @if ($summary['vacant'])<span class="badge badge-danger ms-1">{{ __(':count kosong', ['count' => $summary['vacant']]) }}</span>@endif</span>
            <span>{{ badge('vessel_status', $vessel->status) }}</span>
        </div>
    </div>

    <ul class="nav fleet-tabs">
        @foreach ($tabs as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('fleet.vessel', [$vessel, 'tab' => $key]) }}">{{ __($label) }}</a>
            </li>
        @endforeach
        <li class="vessel-title d-none d-lg-block">{{ strtoupper($vessel->name) }}</li>
    </ul>

    <div class="vessel-layout {{ $tab === 'training-matrix' ? 'is-wide' : '' }}">
        <div class="card rounded-top-0 min-w-0">
            @include('fleet.vessel-tabs.'.$tab)
        </div>
        @unless ($tab === 'training-matrix')
            @include('fleet.partials.side-panel')
        @endunless
    </div>
@endsection

