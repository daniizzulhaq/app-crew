@extends('layouts.app')

@section('title', 'Payslip')

@section('page-actions')
    @if ($period)<a href="{{ route('payroll.payslips.period', $period) }}" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>{{ __('Cetak Semua') }}</a>@endif
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Payslip (Slip Gaji)'), 'breadcrumbs' => ['Payroll' => null, 'Payslip' => null]])

    @if ($periods->isEmpty())
        <div class="card"><div class="empty-state"><i class="bi bi-receipt"></i>{{ __('Belum ada payroll yang disetujui.') }}</div></div>
    @else
        <div class="card">
            <form method="GET" class="filter-bar">
                <div class="row g-2">
                    <div class="col-md-3">
                        <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($periods as $p)<option value="{{ $p->id }}" @selected($p->id === $period->id)>{{ $p->label }} · {{ \App\Support\Options::label('payroll_status', $p->status) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari crew…') }}"></div>
                    <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button></div>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Rank') }}</th><th class="text-end">{{ __('Net Pay') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $i)
                        <tr>
                            <td>{{ $i->crew->full_name }} <span class="d-block small text-muted">{{ $i->crew->crew_no }}</span></td>
                            <td>{{ $i->vessel->name }}</td>
                            <td>{{ $i->rank->code }}</td>
                            <td class="text-end">{{ money($i->net_pay, $i->currency->code) }}</td>
                            <td class="text-end"><a href="{{ route('payroll.payslips.show', $i) }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-file-pdf me-1"></i>{{ __('PDF') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state">{{ __('Tidak ada data.') }}</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
