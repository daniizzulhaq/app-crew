@extends('layouts.app')

@section('title', __('PIC Kapal'))

@include('fleet.partials.styles')

@section('page-actions')
    @can('fleets.view')
        <a href="{{ route('fleet.groups.index') }}" class="btn btn-light btn-sm"><i class="bi bi-collection me-1"></i>{{ __('Fleet / Vessel Group') }}</a>
    @endcan
    @can('vessels.create')
        <a href="{{ route('vessels.vessels.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Kapal') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('PIC Kapal (Penanggung Jawab)'),
        'breadcrumbs' => [__('Fleet Management') => null, __('PIC Kapal') => null],
    ])

    @if ($noFleet->isNotEmpty())
        <div class="alert alert-warning small py-2 mb-2">
            <i class="bi bi-exclamation-triangle me-1"></i>{{ __(':count kapal aktif belum masuk fleet:', ['count' => $noFleet->count()]) }}
            <strong>{{ $noFleet->pluck('name')->implode(', ') }}</strong>
        </div>
    @endif
    @if ($noPic->isNotEmpty())
        <div class="alert alert-warning small py-2">
            <i class="bi bi-person-exclamation me-1"></i>{{ __(':count kapal belum punya Crew Operator:', ['count' => $noPic->count()]) }}
            <strong>{{ $noPic->pluck('name')->implode(', ') }}</strong>
        </div>
    @endif

    {{-- Ringkasan per orang --}}
    <div class="card mb-3">
        <div class="card-header">{{ __('Tanggung Jawab per Orang') }}</div>
        <div class="card-body">
            <div class="row g-3">
                @forelse ($people as $p)
                    <div class="col-md-6 col-xl-4">
                        <div class="border rounded p-2 h-100 mgr-card">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="avatar">{{ collect(explode(' ', $p->user->name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span>
                                <div class="me-auto lh-sm">
                                    <div class="fw-semibold small">{{ $p->user->name }}</div>
                                    <div class="text-muted" style="font-size:.75rem">{{ $p->user->position ?: $p->user->role_name }}</div>
                                </div>
                                <a href="{{ route('fleet.pics.index', ['user_id' => $p->user->id]) }}" class="badge badge-primary text-decoration-none">{{ trans_choice(':count kapal', $p->items->count(), ['count' => $p->items->count()]) }}</a>
                            </div>
                            @foreach ($p->items as $i)
                                <div class="small d-flex justify-content-between border-top py-1">
                                    <a href="{{ route('fleet.vessel', $i['vessel']) }}" class="text-decoration-none">{{ $i['vessel']->name }}</a>
                                    <span class="text-muted">{{ implode(', ', $i['roles']) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-muted small">{{ __('Belum ada penugasan.') }}</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Tabel per kapal --}}
    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari kapal...') }}"></div>
                <div class="col-md-3">
                    <select name="fleet_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua fleet') }}</option>
                        <option value="none" @selected(request('fleet_id') === 'none')>{{ __('Tanpa Fleet') }}</option>
                        @foreach ($fleets as $f)<option value="{{ $f->id }}" @selected(request('fleet_id') == $f->id)>{{ $f->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="user_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua orang') }}</option>
                        @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filter') }}</button>
                    @if (request()->query())<a href="{{ route('fleet.pics.index') }}" class="btn btn-sm btn-light">{{ __('Reset') }}</a>@endif
                </div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th style="width:22%">{{ __('Kapal') }}</th><th style="width:20%">{{ __('Fleet / Fleet Manager') }}</th><th>{{ __('PIC Kapal') }}</th></tr></thead>
                <tbody>
                @forelse ($vessels as $v)
                    <tr>
                        <td>
                            <a href="{{ route('fleet.vessel', $v) }}" class="fw-medium text-decoration-none">{{ $v->name }}</a>
                            <div class="small text-muted">{{ \App\Support\Options::translateValue($v->vesselType?->name) }} · {{ $v->onboard_assignments_count }} {{ __('onboard') }}</div>
                            <div>{{ badge('vessel_status', $v->status) }}</div>
                        </td>
                        <td class="small">
                            @can('vessel-pics.edit')
                                <form method="POST" action="{{ route('fleet.pics.assign-fleet', $v) }}">
                                    @csrf @method('PATCH')
                                    <select name="fleet_id" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="{{ __('Fleet') }}">
                                        <option value="">- {{ __('Tanpa Fleet') }} -</option>
                                        @foreach ($fleets as $f)<option value="{{ $f->id }}" @selected($v->fleet_id === $f->id)>{{ $f->name }}</option>@endforeach
                                    </select>
                                </form>
                            @else
                                {{ $v->fleet?->name ?? '—' }}
                            @endcan
                            <div class="mt-1"><span class="text-muted">{{ __('FM:') }}</span> {{ $v->fleet?->manager?->name ?? '—' }}</div>
                        </td>
                        <td>
                            @include('fleet.partials.pic-list', ['pics' => $v->pics])
                            @can('vessel-pics.edit')
                                <a class="small text-decoration-none" data-bs-toggle="collapse" href="#add-{{ $v->id }}" role="button"><i class="bi bi-plus-circle me-1"></i>{{ __('Tambah PIC') }}</a>
                                <div class="collapse" id="add-{{ $v->id }}">
                                    @include('fleet.partials.pic-form', ['vessel' => $v])
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3"><div class="empty-state">{{ __('Tidak ada kapal.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
