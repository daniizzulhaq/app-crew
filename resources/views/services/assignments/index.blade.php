@extends('layouts.app')

@section('title', 'Assignments')

@section('page-actions')
    @can('assignments.create')
        <a href="{{ route('services.assignments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Penempatan Baru') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Assignments (Penempatan)'), 'breadcrumbs' => ['Services' => null, 'Assignments' => null]])

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('services.assignments.index', request()->except(['status', 'page'])) }}" class="btn btn-sm {{ request('status') ? 'btn-light' : 'btn-dark' }}">{{ __('Semua') }}</a>
        @foreach (\App\Support\Options::get('assignment_status') as $k => $label)
            <a href="{{ route('services.assignments.index', array_merge(request()->except('page'), ['status' => $k])) }}" class="btn btn-sm {{ request('status') === $k ? 'btn-dark' : 'btn-light' }}">
                {{ __($label) }} <span class="opacity-75">{{ $statusCounts[$k] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" class="filter-bar">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('No. penempatan / nama crew…') }}"></div>
                <div class="col-md-3">
                    <select name="vessel_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua kapal') }}</option>
                        @foreach ($vessels as $id => $n)<option value="{{ $id }}" @selected(request('vessel_id') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Crew') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Rencana Sign On') }}</th><th>{{ __('Rencana Sign Off') }}</th><th>{{ __('Kontrak') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($items as $a)
                    <tr>
                        <td><a href="{{ route('services.assignments.show', $a) }}" class="fw-medium text-decoration-none">{{ $a->assignment_no }}</a></td>
                        <td>{{ $a->crew->full_name }} <span class="d-block small text-muted">{{ $a->crew->crew_no }}</span></td>
                        <td>{{ $a->vessel->name }}</td>
                        <td>{{ $a->rank->code }}</td>
                        <td>{{ fdate($a->planned_sign_on) }}</td>
                        <td>{{ fdate($a->planned_sign_off) }}</td>
                        <td class="small">{{ $a->contract?->contract_no ?? '—' }}</td>
                        <td>{{ badge('assignment_status', $a->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-briefcase"></i>{{ __('Belum ada penempatan.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
