@extends('layouts.app')

@php $o = \App\Support\Options::class; @endphp
@section('title', $tr->request_no)

@section('page-actions')
    @can('travel-requests.edit')<a href="{{ route('travel.requests.edit', $tr) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah') }}</a>@endcan
    @can('travel-requests.delete')
        <form method="POST" action="{{ route('travel.requests.destroy', $tr) }}" class="d-inline" data-confirm="{{ __('Hapus travel request?') }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger"><i class="bi bi-trash"></i></button></form>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Travel Request').' '.$tr->request_no, 'breadcrumbs' => ['Travel Ticketing' => null, 'Travel Request' => route('travel.requests.index'), $tr->request_no => null]])

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between">{{ __('Detail') }} {{ badge('travel_status', $tr->status) }}</div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Crew') }}</span><a href="{{ route('crew.crews.show', $tr->crew) }}">{{ $tr->crew->full_name }}</a></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Rank') }}</span><span>{{ $tr->crew->rank?->code }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Keperluan') }}</span><span>{{ $o::label('travel_purpose', $tr->purpose) }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Rute') }}</span><span>{{ $tr->origin }} → {{ $tr->destination }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Tanggal') }}</span><span>{{ fdate($tr->travel_date) }}</span></li>
                    @if ($tr->assignment)
                        <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Penempatan') }}</span><a href="{{ route('services.assignments.show', $tr->assignment) }}">{{ $tr->assignment->assignment_no }} · {{ $tr->assignment->vessel->name }}</a></li>
                    @endif
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Dibuat oleh') }}</span><span>{{ $tr->creator?->name ?? '—' }}</span></li>
                    @if ($tr->notes)<li class="list-group-item"><span class="text-muted d-block">{{ __('Catatan') }}</span>{{ $tr->notes }}</li>@endif
                </ul>
                <div class="card-body border-top">
                    <div class="small text-muted mb-1">{{ __('Total biaya') }}</div>
                    @forelse ($tr->costsByCurrency() as $cur => $total)
                        <div class="fw-semibold">{{ money($total, $cur) }}</div>
                    @empty
                        <div class="text-muted">—</div>
                    @endforelse
                </div>
            </div>

            @can('travel-requests.edit')
                <div class="card mt-4">
                    <div class="card-header">{{ __('Ubah Status') }}</div>
                    <div class="card-body d-flex flex-wrap gap-2">
                        @foreach (['submitted' => 'light', 'booked' => 'info', 'completed' => 'success', 'cancelled' => 'outline-secondary'] as $st => $btn)
                            @if ($tr->status !== $st)
                                <form method="POST" action="{{ route('travel.requests.status', $tr) }}">@csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $st }}">
                                    <button class="btn btn-sm btn-{{ $btn }}">{{ $o::label('travel_status', $st) }}</button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endcan
        </div>

        <div class="col-lg-8">
            {{-- Tiket --}}
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ __('Tiket') }}</span>
                    @can('tickets.create')<a href="{{ route('travel.tickets.create', ['travel_request_id' => $tr->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Tiket') }}</a>@endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>{{ __('Transportasi') }}</th><th>{{ __('Kode Booking') }}</th><th>{{ __('Rute') }}</th><th>{{ __('Berangkat') }}</th><th>{{ __('Tiba') }}</th><th class="text-end">{{ __('Harga') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($tr->tickets as $tk)
                            <tr>
                                <td>{{ $tk->carrier }} {{ $tk->flight_number }} <span class="d-block small text-muted">{{ $o::label('transport_type', $tk->transport_type) }} {{ $tk->agent ? '· '.$tk->agent->name : '' }}</span></td>
                                <td class="fw-medium">{{ $tk->booking_code ?: '—' }}</td>
                                <td class="small">{{ $tk->departure_place }} → {{ $tk->arrival_place }}</td>
                                <td class="small">{{ $tk->departure_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="small">{{ $tk->arrival_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                                <td class="text-end">{{ money($tk->price, $tk->currency->code) }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($tk->file_url)<a href="{{ $tk->file_url }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('E-ticket') }}"><i class="bi bi-paperclip"></i></a>@endif
                                    @can('tickets.edit')<a href="{{ route('travel.tickets.edit', $tk) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted small text-center py-3">{{ __('Belum ada tiket.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Hotel --}}
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ __('Hotel') }}</span>
                    @can('hotels.create')<a href="{{ route('travel.hotels.create', ['travel_request_id' => $tr->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Hotel') }}</a>@endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>{{ __('Hotel') }}</th><th>{{ __('Check In') }}</th><th>{{ __('Check Out') }}</th><th>{{ __('Malam') }}</th><th class="text-end">{{ __('Biaya') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($tr->hotels as $h)
                            <tr>
                                <td>{{ $h->hotel_name }}</td><td>{{ fdate($h->check_in) }}</td><td>{{ fdate($h->check_out) }}</td><td>{{ $h->nights }}</td>
                                <td class="text-end">{{ money($h->cost, $h->currency->code) }}</td>
                                <td class="text-end">@can('hotels.edit')<a href="{{ route('travel.hotels.edit', $h) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted small text-center py-3">{{ __('Belum ada hotel.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Visa --}}
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ __('Visa') }}</span>
                    @can('visas.create')<a href="{{ route('travel.visas.create', ['travel_request_id' => $tr->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Visa') }}</a>@endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>{{ __('Negara') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Berlaku s/d') }}</th><th class="text-end">{{ __('Biaya') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($tr->visas as $v)
                            <tr>
                                <td>{{ $v->country->name }}</td><td>{{ $v->visa_type ?: '—' }}</td><td>{{ $v->visa_number }}</td><td>{{ expiry_badge($v->expiry_date) }}</td>
                                <td class="text-end">{{ money($v->cost, $v->currency->code) }}</td>
                                <td class="text-end">@can('visas.edit')<a href="{{ route('travel.visas.edit', $v) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted small text-center py-3">{{ __('Belum ada visa.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
