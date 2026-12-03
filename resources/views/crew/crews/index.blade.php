@extends('layouts.app')

@section('title', __('Daftar Crew'))

@section('page-actions')
    @can('crews.view')
        <a href="{{ route('reports.crews', request()->query() + ['format' => 'xlsx']) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('Excel') }}</a>
        <a href="{{ route('reports.crews', request()->query() + ['format' => 'pdf']) }}" class="btn btn-light btn-sm" target="_blank"><i class="bi bi-file-pdf me-1"></i>{{ __('PDF') }}</a>
    @endcan
    @can('crews.create')
        <a href="{{ route('crew.crews.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Crew') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Daftar Crew'), 'breadcrumbs' => ['Manajemen Crew' => null, 'Daftar Crew' => null], 'desc' => __('Kelola personel, pantau status, dan temukan crew yang Anda butuhkan.')])

    <nav class="crew-status-tabs" aria-label="{{ __('Filter status crew') }}">
        <a href="{{ route('crew.crews.index', request()->except(['status', 'page'])) }}" class="{{ request('status') ? '' : 'active' }}" @unless(request('status')) aria-current="page" @endunless>
            {{ __('Semua Crew') }} <span>{{ $statusCounts->sum() }}</span>
        </a>
        @foreach (\App\Support\Options::get('crew_status') as $key => $label)
            <a href="{{ route('crew.crews.index', array_merge(request()->except('page'), ['status' => $key])) }}"
               class="{{ request('status') === $key ? 'active' : '' }}" @if(request('status') === $key) aria-current="page" @endif>
                {{ __($label) }} <span>{{ $statusCounts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div class="card crew-directory">
        <div class="directory-heading"><div><h2>{{ __('Database Personel') }} <span class="count-pill d-inline-grid ms-1">{{ $crews->total() }}</span></h2><p>{{ __('Klik nama crew untuk melihat profil dan kelengkapan dokumen.') }}</p></div><i class="bi bi-people"></i></div>
        <form method="GET" class="filter-bar">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="row g-2 align-items-end">
                <div class="col-md-3 directory-search"><label for="crewSearch" class="form-label">{{ __('Cari personel') }}</label><i class="bi bi-search" aria-hidden="true"></i><input id="crewSearch" type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Nama, no. crew, atau paspor...') }}"></div>
                <div class="col-6 col-md-2">
                    <label for="crewRank" class="form-label">{{ __('Jabatan / Rank') }}</label>
                    <select id="crewRank" name="rank_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua rank') }}</option>
                        @foreach ($ranks as $id => $name)<option value="{{ $id }}" @selected(request('rank_id') == $id)>{{ \App\Support\Options::translateValue($name) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="crewDepartment" class="form-label">{{ __('Departemen') }}</label>
                    <select id="crewDepartment" name="department" class="form-select form-select-sm">
                        <option value="">{{ __('Semua departemen') }}</option>
                        @foreach (\App\Support\Options::get('department') as $k => $v)<option value="{{ $k }}" @selected(request('department') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="crewVessel" class="form-label">{{ __('Kapal') }}</label>
                    <select id="crewVessel" name="vessel_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua kapal') }}</option>
                        @foreach ($vessels as $id => $name)<option value="{{ $id }}" @selected(request('vessel_id') == $id)>{{ $name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="crewPrincipal" class="form-label">{{ __('Principal') }}</label>
                    <select id="crewPrincipal" name="principal_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua principal') }}</option>
                        @foreach ($principals as $id => $name)<option value="{{ $id }}" @selected(request('principal_id') == $id)>{{ $name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button class="btn btn-sm btn-primary" aria-label="{{ __('Terapkan filter') }}" title="{{ __('Terapkan filter') }}"><i class="bi bi-funnel"></i><span class="d-md-none ms-1">{{ __('Terapkan filter') }}</span></button>
                    @if (request()->hasAny(['q', 'rank_id', 'vessel_id', 'principal_id', 'department']))
                        <a href="{{ route('crew.crews.index', ['status' => request('status')]) }}" class="btn btn-sm btn-light">{{ __('Reset') }}</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Usia') }}</th><th>{{ __('Kapal / Principal') }}</th><th>{{ __('Telepon') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($crews as $c)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($c->photo_url)
                                    <img src="{{ $c->photo_url }}" class="rounded-circle" width="32" height="32" style="object-fit:cover" alt="">
                                @else
                                    <span class="avatar">{{ $c->initials }}</span>
                                @endif
                                <div>
                                    <a href="{{ route('crew.crews.show', $c) }}" class="fw-medium text-decoration-none">{{ $c->full_name }}</a>
                                    <div class="text-muted small">{{ $c->crew_no }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $c->rank?->code }} <span class="text-muted small d-block">{{ \App\Support\Options::translateValue($c->rank?->name) }}</span></td>
                        <td>{{ $c->age ?? '—' }}</td>
                        <td>
                            @if ($c->activeAssignment)
                                {{ $c->activeAssignment->vessel->name }}
                                <span class="text-muted small d-block">{{ $c->activeAssignment->vessel->principal?->name }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="small">{{ $c->phone ?: '—' }}</td>
                        <td>{{ badge('crew_status', $c->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i>{{ __('Tidak ada crew yang sesuai filter.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-summary"><span>{{ __('Menampilkan :from–:to dari :total crew', ['from' => $crews->firstItem() ?? 0, 'to' => $crews->lastItem() ?? 0, 'total' => $crews->total()]) }}</span>@if ($crews->hasPages()){{ $crews->links() }}@else<span><i class="bi bi-check2-circle me-1"></i>{{ __('Semua hasil ditampilkan') }}</span>@endif</div>
    </div>
@endsection
