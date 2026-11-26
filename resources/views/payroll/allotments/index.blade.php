@extends('layouts.app')

@section('title', 'Allotment')

@section('page-actions')
    @can('allotments.create')<a href="{{ route('payroll.allotments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Allotment') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Allotment', 'breadcrumbs' => ['Payroll' => null, 'Allotment' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Crew / penerima…') }}"></div>
                <div class="col-md-3">
                    <select name="active" class="form-select form-select-sm">
                        <option value="">{{ __('Semua') }}</option>
                        <option value="1" @selected(request('active') === '1')>{{ __('Aktif') }}</option>
                        <option value="0" @selected(request('active') === '0')>{{ __('Nonaktif') }}</option>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Penerima') }}</th><th>{{ __('Bank') }}</th><th>{{ __('No. Rekening') }}</th><th class="text-end">{{ __('Nilai') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $a)
                    <tr>
                        <td>{{ $a->crew->full_name }} <span class="d-block small text-muted">{{ $a->crew->crew_no }} · {{ $a->crew->rank?->code }}</span></td>
                        <td>{{ $a->recipient_name }} <span class="d-block small text-muted">{{ $a->relationship }}</span></td>
                        <td>{{ $a->bank->name }}</td>
                        <td>{{ $a->account_number }} <span class="d-block small text-muted">{{ __('a.n.') }} {{ $a->account_name }}</span></td>
                        <td class="text-end fw-medium">{{ $a->type === 'percentage' ? (float) $a->value.__('% dari net') : number_format((float) $a->value, 2) }}</td>
                        <td>@if ($a->is_active)<span class="badge text-bg-success">{{ __('Aktif') }}</span>@else<span class="badge text-bg-secondary">{{ __('Nonaktif') }}</span>@endif</td>
                        <td class="text-end text-nowrap">
                            @can('allotments.edit')<a href="{{ route('payroll.allotments.edit', $a) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                            @can('allotments.delete')
                                <form method="POST" action="{{ route('payroll.allotments.destroy', $a) }}" class="d-inline" data-confirm="{{ __('Hapus allotment ini?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-send"></i>{{ __('Belum ada allotment.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
