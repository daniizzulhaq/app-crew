@extends('layouts.app')

@section('title', 'Wage Scale')

@section('page-actions')
    @can('wage-scales.create')<a href="{{ route('payroll.wage-scales.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Wage Scale (Skala Gaji)'), 'breadcrumbs' => ['Payroll' => null, 'Wage Scale' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-3">
                    <select name="principal_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua principal') }}</option>
                        <option value="general" @selected(request('principal_id') === 'general')>{{ __('Umum (tanpa principal)') }}</option>
                        @foreach ($principals as $id => $n)<option value="{{ $id }}" @selected(request('principal_id') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="vessel_type_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua jenis kapal') }}</option>
                        @foreach ($vesselTypes as $id => $n)<option value="{{ $id }}" @selected(request('vessel_type_id') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="department" class="form-select form-select-sm">
                        <option value="">{{ __('Semua departemen') }}</option>
                        @foreach (\App\Support\Options::get('department') as $k => $v)<option value="{{ $k }}" @selected(request('department') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Rank') }}</th><th>{{ __('Principal') }}</th><th>{{ __('Jenis Kapal') }}</th><th class="text-end">{{ __('Gaji Pokok') }}</th><th class="text-end">{{ __('Fixed OT') }}</th><th class="text-end">{{ __('Leave Pay') }}</th><th class="text-end">{{ __('Tunjangan') }}</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Berlaku') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $w)
                    @php $cur = $w->currency->code; @endphp
                    <tr class="{{ $w->is_active ? '' : 'text-muted' }}">
                        <td class="fw-medium">{{ $w->rank->code }} <span class="small text-muted d-block fw-normal">{{ \App\Support\Options::translateValue($w->rank->name) }}</span></td>
                        <td>{{ $w->principal?->name ?? 'Umum' }}</td>
                        <td>{{ $w->vesselType?->name ?? __('Semua') }}</td>
                        <td class="text-end">{{ money($w->basic_wage, $cur) }}</td>
                        <td class="text-end">{{ money($w->fixed_overtime, $cur, false) }}</td>
                        <td class="text-end">{{ money($w->leave_pay, $cur, false) }}</td>
                        <td class="text-end">{{ money($w->other_allowance, $cur, false) }}</td>
                        <td class="text-end fw-medium">{{ money($w->total, $cur) }}</td>
                        <td class="small">{{ fdate($w->effective_date) }} @unless ($w->is_active)<span class="badge text-bg-secondary">{{ __('Nonaktif') }}</span>@endunless</td>
                        <td class="text-end text-nowrap">
                            @can('wage-scales.edit')<a href="{{ route('payroll.wage-scales.edit', $w) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                            @can('wage-scales.delete')
                                <form method="POST" action="{{ route('payroll.wage-scales.destroy', $w) }}" class="d-inline" data-confirm="{{ __('Hapus wage scale ini?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10"><div class="empty-state"><i class="bi bi-cash"></i>{{ __('Belum ada wage scale.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
