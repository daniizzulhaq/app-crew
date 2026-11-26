@extends('layouts.app')

@php $o = \App\Support\Options::class; @endphp
@section('title', 'Travel Request')

@section('page-actions')
    @can('travel-requests.create')<a href="{{ route('travel.requests.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Travel Request') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Travel Request', 'breadcrumbs' => ['Travel Ticketing' => null, 'Travel Request' => null]])

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('travel.requests.index', request()->except(['status', 'page'])) }}" class="btn btn-sm {{ request('status') ? 'btn-light' : 'btn-dark' }}">{{ __('Semua') }}</a>
        @foreach ($o::get('travel_status') as $k => $label)
            <a href="{{ route('travel.requests.index', array_merge(request()->except('page'), ['status' => $k])) }}" class="btn btn-sm {{ request('status') === $k ? 'btn-dark' : 'btn-light' }}">
                {{ __($label) }} <span class="opacity-75">{{ $statusCounts[$k] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" class="filter-bar">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('No. request, crew, tujuan…') }}"></div>
                <div class="col-md-3">
                    <select name="purpose" class="form-select form-select-sm">
                        <option value="">{{ __('Semua keperluan') }}</option>
                        @foreach ($o::get('travel_purpose') as $k => $v)<option value="{{ $k }}" @selected(request('purpose') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Crew') }}</th><th>{{ __('Keperluan') }}</th><th>{{ __('Rute') }}</th><th>{{ __('Tanggal') }}</th><th class="text-center">{{ __('Tiket / Hotel / Visa') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($items as $t)
                    <tr>
                        <td><a href="{{ route('travel.requests.show', $t) }}" class="fw-medium text-decoration-none">{{ $t->request_no }}</a></td>
                        <td>{{ $t->crew->full_name }} <span class="d-block small text-muted">{{ $t->assignment?->vessel?->name }}</span></td>
                        <td>{{ $o::label('travel_purpose', $t->purpose) }}</td>
                        <td>{{ $t->origin }} <i class="bi bi-arrow-right small text-muted"></i> {{ $t->destination }}</td>
                        <td>{{ fdate($t->travel_date) }}</td>
                        <td class="text-center small">{{ $t->tickets_count }} / {{ $t->hotels_count }} / {{ $t->visas_count }}</td>
                        <td>{{ badge('travel_status', $t->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-airplane"></i>{{ __('Belum ada travel request.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
