@extends('layouts.app')

@section('title', 'Hotel')

@section('page-actions')
    @can('hotels.create')<a href="{{ route('travel.hotels.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Hotel') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Hotel', 'breadcrumbs' => ['Travel Ticketing' => null, 'Hotel' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Nama hotel / crew…') }}"></div>
                <div class="col-6 col-md-2"><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-2"><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm"></div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Hotel') }}</th><th>{{ __('Check In') }}</th><th>{{ __('Check Out') }}</th><th>{{ __('Malam') }}</th><th class="text-end">{{ __('Biaya') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $h)
                    <tr>
                        <td>{{ $h->travelRequest->crew->full_name }} <a href="{{ route('travel.requests.show', $h->travel_request_id) }}" class="d-block small text-decoration-none">{{ $h->travelRequest->request_no }}</a></td>
                        <td>{{ $h->hotel_name }}</td>
                        <td>{{ fdate($h->check_in) }}</td>
                        <td>{{ fdate($h->check_out) }}</td>
                        <td>{{ $h->nights }}</td>
                        <td class="text-end">{{ money($h->cost, $h->currency->code) }}</td>
                        <td class="text-end">@can('hotels.edit')<a href="{{ route('travel.hotels.edit', $h) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-building"></i>{{ __('Belum ada data hotel.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
