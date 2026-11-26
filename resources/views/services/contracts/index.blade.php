@extends('layouts.app')

@section('title', 'Contracts')

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Contracts (Kontrak)'), 'breadcrumbs' => ['Services' => null, 'Contracts' => null]])

    @if ($withoutContract->isNotEmpty())
        <div class="alert alert-warning small">
            <i class="bi bi-exclamation-triangle me-1"></i><strong>{{ $withoutContract->count() }} {{ __('penempatan aktif belum memiliki kontrak:') }}</strong>
            @foreach ($withoutContract as $a)
                <a href="{{ route('services.assignments.show', $a) }}" class="ms-1">{{ $a->crew->full_name }} ({{ $a->vessel->name }})</a>{{ $loop->last ? '' : ',' }}
            @endforeach
        </div>
    @endif

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('No. kontrak / nama crew…') }}"></div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('Semua kontrak') }}</option>
                        <option value="active" @selected(request('status') === 'active')>{{ __('Aktif') }}</option>
                        <option value="ending" @selected(request('status') === 'ending')>{{ __('Berakhir ≤ 30 hari') }}</option>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('No. Kontrak') }}</th><th>{{ __('Crew') }}</th><th>{{ __('Kapal / Rank') }}</th><th>{{ __('Durasi') }}</th><th>{{ __('Periode') }}</th><th class="text-end">{{ __('Gaji / Bulan') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $c)
                    <tr>
                        <td class="fw-medium">{{ $c->contract_no }}</td>
                        <td>{{ $c->crew->full_name }}</td>
                        <td>{{ $c->assignment->vessel->name }} <span class="small text-muted d-block">{{ $c->assignment->rank->code }}</span></td>
                        <td>{{ $c->duration_months }} {{ __('bln') }}</td>
                        <td class="small">{{ fdate($c->start_date) }} – {{ $c->assignment->status === 'onboard' ? expiry_badge($c->end_date) : fdate($c->end_date) }}</td>
                        <td class="text-end">{{ money($c->total_wage, $c->currency->code) }}</td>
                        <td>{{ badge('assignment_status', $c->assignment->status) }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('services.assignments.show', $c->assignment_id) }}" class="btn btn-sm btn-light" title="{{ __('Detail') }}"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('services.contracts.pdf', $c) }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('Cetak') }}"><i class="bi bi-file-pdf"></i></a>
                            @if ($c->file_url)<a href="{{ $c->file_url }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('File') }}"><i class="bi bi-paperclip"></i></a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state">{{ __('Belum ada kontrak.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
