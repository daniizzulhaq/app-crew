@extends('layouts.app')

@php $o = \App\Support\Options::class; @endphp
@section('title', 'Expiry Monitoring')

@section('page-actions')
    <a href="{{ route('crew.expiry.index', request()->query() + ['format' => 'xlsx']) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('Excel') }}</a>
    <a href="{{ route('crew.expiry.index', request()->query() + ['format' => 'pdf']) }}" class="btn btn-light btn-sm" target="_blank"><i class="bi bi-file-pdf me-1"></i>{{ __('PDF') }}</a>
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Expiry Monitoring', 'breadcrumbs' => ['Crew' => null, 'Expiry Monitoring' => null]])

    <div class="row g-3 mb-4">
        @foreach (['expired' => ['Expired', 'danger', 'bi-x-octagon'], 'critical' => ['≤ '.$setting->reminder_days_critical.__(' hari'), 'orange', 'bi-exclamation-triangle'], 'warning' => ['≤ '.$setting->reminder_days_warning.__(' hari'), 'warning', 'bi-clock']] as $lvl => [$label, $color, $icon])
            <div class="col-md-4">
                <a href="{{ route('crew.expiry.index', array_merge(request()->except('level'), ['level' => request('level') === $lvl ? null : $lvl])) }}"
                   class="card stat-card text-decoration-none text-body h-100 {{ request('level') === $lvl ? 'border-2 border-dark' : '' }}">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="stat-icon stat-{{ $color }}"><i class="bi {{ $icon }}"></i></span>
                        <div><div class="stat-value">{{ $counts[$lvl] }}</div><div class="stat-label">{{ __($label) }}</div></div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" class="filter-bar">
            <input type="hidden" name="level" value="{{ request('level') }}">
            <div class="row g-2">
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Nama / no. crew…') }}"></div>
                <div class="col-6 col-md-2">
                    <select name="type" class="form-select form-select-sm">
                        <option value="">{{ __('Semua kategori') }}</option>
                        <option value="document" @selected(request('type') === 'document')>{{ __('Dokumen') }}</option>
                        <option value="certificate" @selected(request('type') === 'certificate')>{{ __('Sertifikat') }}</option>
                        <option value="medical" @selected(request('type') === 'medical')>{{ __('Medical') }}</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="crew_status" class="form-select form-select-sm">
                        <option value="">{{ __('Semua status crew') }}</option>
                        @foreach ($o::get('crew_status') as $k => $v)<option value="{{ $k }}" @selected(request('crew_status') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select name="vessel_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua kapal (onboard)') }}</option>
                        @foreach ($vessels as $id => $n)<option value="{{ $id }}" @selected(request('vessel_id') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
                    @if (request()->query())<a href="{{ route('crew.expiry.index') }}" class="btn btn-sm btn-light">{{ __('Reset') }}</a>@endif
                </div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Status Crew') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Berlaku Sampai') }}</th></tr></thead>
                <tbody>
                @forelse ($items as $r)
                    <tr>
                        <td><a href="{{ route('crew.crews.show', [$r['crew'], 'tab' => ['document' => 'documents', 'certificate' => 'certificates', 'medical' => 'medicals'][$r['category']]]) }}" class="fw-medium text-decoration-none">{{ $r['crew']->full_name }}</a>
                            <span class="d-block small text-muted">{{ $r['crew']->crew_no }}</span></td>
                        <td>{{ $r['crew']->rank?->code }}</td>
                        <td>{{ badge('crew_status', $r['crew']->status) }}</td>
                        <td>{{ $r['category_label'] }}</td>
                        <td>{{ $r['name'] }}</td>
                        <td class="small">{{ $r['number'] }}</td>
                        <td>{{ expiry_badge($r['expiry_date']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-shield-check"></i>{{ __('Tidak ada dokumen/sertifikat/medical yang expired atau akan expired.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-muted">
            <span class="badge badge-danger me-1">{{ __(' ') }}</span>{{ __('Expired') }}
            <span class="badge badge-orange ms-3 me-1">{{ __(' ') }}</span>≤ {{ $setting->reminder_days_critical }} {{ __('hari') }}
            <span class="badge badge-warning ms-3 me-1">{{ __(' ') }}</span>≤ {{ $setting->reminder_days_warning }} {{ __('hari · Email ringkasan dikirim otomatis setiap hari pukul 07:00.') }}
        </div>
    </div>
@endsection
