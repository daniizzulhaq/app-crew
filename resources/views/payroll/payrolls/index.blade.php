@extends('layouts.app')

@section('title', 'Monthly Payroll')

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Monthly Payroll', 'breadcrumbs' => ['Payroll' => null, 'Monthly Payroll' => null]])

    @can('payrolls.create')
        <form method="POST" action="{{ route('payroll.payrolls.store') }}" class="card mb-4">
            @csrf
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-2">
                        <label class="form-label small">{{ __('Bulan') }}</label>
                        <select name="month" class="form-select form-select-sm @error('month') is-invalid @enderror">
                            @foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected(old('month', now()->month) == $m)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small">{{ __('Tahun') }}</label>
                        <input type="number" name="year" value="{{ old('year', now()->year) }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small">{{ __('Catatan') }}</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3"><button class="btn btn-primary btn-sm w-100"><i class="bi bi-gear me-1"></i>{{ __('Generate Payroll') }}</button></div>
                    @error('month')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-text">{{ __('Payroll dibuat untuk crew yang Onboard pada periode tersebut (prorata hari onboard). Kasbon yang belum lunas otomatis dipotong.') }}</div>
            </div>
        </form>
    @endcan

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Periode') }}</th><th class="text-center">{{ __('Crew') }}</th><th>{{ __('Total Net') }}</th><th>{{ __('Disetujui') }}</th><th>{{ __('Dibayar') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($periods as $p)
                    <tr>
                        <td><a href="{{ route('payroll.payrolls.show', $p) }}" class="fw-medium text-decoration-none">{{ $p->label }}</a></td>
                        <td class="text-center">{{ $p->items_count }}</td>
                        <td class="small">@foreach ($totals->get($p->id, collect()) as $t)<div>{{ money($t->total, $t->code) }}</div>@endforeach</td>
                        <td class="small">{{ $p->approver?->name ?? '—' }} <span class="d-block text-muted">{{ $p->approved_at?->translatedFormat('d M Y') }}</span></td>
                        <td class="small">{{ $p->payer?->name ?? '—' }} <span class="d-block text-muted">{{ $p->paid_at?->translatedFormat('d M Y') }}</span></td>
                        <td>{{ badge('payroll_status', $p->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-cash-stack"></i>{{ __('Belum ada payroll.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($periods->hasPages())<div class="card-footer bg-white">{{ $periods->links() }}</div>@endif
    </div>
@endsection
