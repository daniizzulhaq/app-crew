@extends('layouts.app')

@section('title', __('Laporan Payroll'))

@section('page-actions')
    <a href="{{ route('payroll.reports.index', request()->query() + ['format' => 'xlsx']) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('Excel') }}</a>
    <a href="{{ route('payroll.reports.index', request()->query() + ['format' => 'pdf']) }}" target="_blank" class="btn btn-light btn-sm"><i class="bi bi-file-pdf me-1"></i>{{ __('PDF') }}</a>
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Laporan Payroll'), 'breadcrumbs' => ['Payroll' => null, 'Laporan Payroll' => null]])

    <form method="GET" class="card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">{{ __('Periode') }}</label>
                    <select name="period_id" class="form-select form-select-sm">
                        @foreach ($periods as $p)<option value="{{ $p->id }}" @selected(request('period_id', $periods->first()?->id) == $p->id)>{{ $p->label }} ({{ \App\Support\Options::label('payroll_status', $p->status) }})</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">{{ __('Kapal') }}</label>
                    <select name="vessel_id" class="form-select form-select-sm"><option value="">{{ __('Semua') }}</option>
                        @foreach ($vessels as $id => $n)<option value="{{ $id }}" @selected(request('vessel_id') == $id)>{{ $n }}</option>@endforeach</select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">{{ __('Principal') }}</label>
                    <select name="principal_id" class="form-select form-select-sm"><option value="">{{ __('Semua') }}</option>
                        @foreach ($principals as $id => $n)<option value="{{ $id }}" @selected(request('principal_id') == $id)>{{ $n }}</option>@endforeach</select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('Kelompokkan') }}</label>
                    <select name="group" class="form-select form-select-sm">
                        <option value="crew" @selected($groupBy === 'crew')>{{ __('Per crew') }}</option>
                        <option value="vessel" @selected($groupBy === 'vessel')>{{ __('Per kapal') }}</option>
                        <option value="principal" @selected($groupBy === 'principal')>{{ __('Per principal') }}</option>
                    </select>
                </div>
                <div class="col-md-1"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel"></i></button></div>
            </div>
        </div>
    </form>

    @include('partials.report-table', ['headings' => $headings, 'rows' => $data, 'numericFrom' => count($headings) - 6])

    @if ($totals->isNotEmpty())
        <div class="card mt-3"><div class="card-body small d-flex flex-wrap gap-4">
            @foreach ($totals as $cur => $t)<span><span class="text-muted">{{ $cur }} · {{ $t['count'] }} {{ __('crew · Gross') }}</span> {{ money($t['gross'], $cur, false) }} <span class="text-muted">{{ __('· Net') }}</span> <strong>{{ money($t['net'], $cur, false) }}</strong></span>@endforeach
        </div></div>
    @endif
@endsection
