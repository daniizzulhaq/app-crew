@extends('layouts.app')

@section('title', 'Cash Advance')

@section('page-actions')
    @can('cash-advances.create')<a href="{{ route('payroll.cash-advances.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Catat Kasbon') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Cash Advance (Kasbon)'), 'breadcrumbs' => ['Payroll' => null, 'Cash Advance' => null]])

    @if ($outstanding->isNotEmpty())
        <div class="card mb-4"><div class="card-body small">
            <span class="text-muted">{{ __('Total belum lunas:') }}</span>
            @foreach ($outstanding as $cur => $total)<strong class="ms-2">{{ money($total, $cur) }}</strong>@endforeach
        </div></div>
    @endif

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('No. kasbon / crew…') }}"></div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('Semua status') }}</option>
                        @foreach (\App\Support\Options::get('cash_advance_status') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Crew') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Keperluan') }}</th><th class="text-end">{{ __('Nominal') }}</th><th class="text-end">{{ __('Terbayar') }}</th><th class="text-end">{{ __('Sisa') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $c)
                    @php $cur = $c->currency->code; @endphp
                    <tr>
                        <td class="fw-medium">{{ $c->advance_no }}</td>
                        <td>{{ $c->crew->full_name }} <span class="d-block small text-muted">{{ $c->crew->rank?->code }}</span></td>
                        <td>{{ fdate($c->advance_date) }}</td>
                        <td class="small">{{ $c->reason }}
                            @foreach ($c->deductionLines as $l)<span class="d-block text-muted">{{ __('dipotong') }} {{ $l->item->period->label }} ({{ money($l->amount, $cur, false) }}, {{ \App\Support\Options::label('payroll_status', $l->item->period->status) }})</span>@endforeach
                        </td>
                        <td class="text-end">{{ money($c->amount, $cur) }}</td>
                        <td class="text-end">{{ money($c->paid_amount, $cur, false) }}</td>
                        <td class="text-end fw-medium">{{ money($c->remaining, $cur, false) }}</td>
                        <td>{{ badge('cash_advance_status', $c->status) }}</td>
                        <td class="text-end text-nowrap">
                            @if ($c->status !== 'settled')
                                @can('cash-advances.edit')<a href="{{ route('payroll.cash-advances.edit', $c) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                            @endif
                            @can('cash-advances.delete')
                                @if ((float) $c->paid_amount === 0.0 && $c->deductionLines->isEmpty())
                                    <form method="POST" action="{{ route('payroll.cash-advances.destroy', $c) }}" class="d-inline" data-confirm="{{ __('Hapus kasbon?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty-state"><i class="bi bi-wallet2"></i>{{ __('Belum ada kasbon.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
