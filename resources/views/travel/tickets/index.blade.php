@extends('layouts.app')

@section('title', 'Tickets')

@section('page-actions')
    @can('tickets.create')<a href="{{ route('travel.tickets.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tiket') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Tickets', 'breadcrumbs' => ['Travel Ticketing' => null, 'Tickets' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Kode booking, maskapai, crew…') }}"></div>
                <div class="col-6 col-md-2">
                    <select name="transport_type" class="form-select form-select-sm">
                        <option value="">{{ __('Semua jenis') }}</option>
                        @foreach (\App\Support\Options::get('transport_type') as $k => $v)<option value="{{ $k }}" @selected(request('transport_type') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2"><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm" title="{{ __('Berangkat dari') }}"></div>
                <div class="col-6 col-md-2"><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm" title="{{ __('Berangkat sampai') }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Transportasi') }}</th><th>{{ __('Kode Booking') }}</th><th>{{ __('Rute') }}</th><th>{{ __('Berangkat') }}</th><th class="text-end">{{ __('Harga') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $t)
                    <tr>
                        <td>{{ $t->travelRequest->crew->full_name }} <a href="{{ route('travel.requests.show', $t->travel_request_id) }}" class="d-block small text-decoration-none">{{ $t->travelRequest->request_no }}</a></td>
                        <td>{{ $t->carrier }} {{ $t->flight_number }} <span class="d-block small text-muted">{{ \App\Support\Options::label('transport_type', $t->transport_type) }}</span></td>
                        <td class="fw-medium">{{ $t->booking_code ?: '—' }}</td>
                        <td class="small">{{ $t->departure_place }} → {{ $t->arrival_place }}</td>
                        <td class="small">{{ $t->departure_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="text-end">{{ money($t->price, $t->currency->code) }}</td>
                        <td class="text-end text-nowrap">
                            @if ($t->file_url)<a href="{{ $t->file_url }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-paperclip"></i></a>@endif
                            @can('tickets.edit')<a href="{{ route('travel.tickets.edit', $t) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-ticket-perforated"></i>{{ __('Belum ada tiket.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
