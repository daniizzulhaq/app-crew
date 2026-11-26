@extends('layouts.app')

@section('title', 'Visa')

@section('page-actions')
    @can('visas.create')<a href="{{ route('travel.visas.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Visa') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Visa', 'breadcrumbs' => ['Travel Ticketing' => null, 'Visa' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Nomor visa / crew…') }}"></div>
                <div class="col-md-3">
                    <select name="valid" class="form-select form-select-sm">
                        <option value="">{{ __('Semua visa') }}</option>
                        <option value="1" @selected(request('valid') === '1')>{{ __('Masih berlaku') }}</option>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Negara') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Berlaku Sampai') }}</th><th class="text-end">{{ __('Biaya') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $v)
                    <tr>
                        <td>{{ $v->crew->full_name }} @if ($v->travelRequest)<a href="{{ route('travel.requests.show', $v->travelRequest) }}" class="d-block small text-decoration-none">{{ $v->travelRequest->request_no }}</a>@endif</td>
                        <td>{{ $v->country->name }}</td>
                        <td>{{ $v->visa_type ?: '—' }}</td>
                        <td class="fw-medium">{{ $v->visa_number }}</td>
                        <td>{{ expiry_badge($v->expiry_date) }}</td>
                        <td class="text-end">{{ money($v->cost, $v->currency->code) }}</td>
                        <td class="text-end text-nowrap">
                            @if ($v->file_url)<a href="{{ $v->file_url }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-paperclip"></i></a>@endif
                            @can('visas.edit')<a href="{{ route('travel.visas.edit', $v) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-passport"></i>{{ __('Belum ada visa.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
