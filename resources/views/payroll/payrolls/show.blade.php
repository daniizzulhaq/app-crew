@extends('layouts.app')

@php $p = $period; @endphp
@section('title', __('Payroll').' '.$p->label)

@section('page-actions')
    @can('payroll-reports.view')
        <a href="{{ route('payroll.reports.index', ['period_id' => $p->id, 'format' => 'xlsx']) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('Excel') }}</a>
    @endcan
    @if ($p->status !== 'draft')
        @can('payslips.view')<a href="{{ route('payroll.payslips.period', $p) }}" target="_blank" class="btn btn-light btn-sm"><i class="bi bi-file-pdf me-1"></i>{{ __('Semua Slip') }}</a>@endcan
    @endif
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Payroll').' '.$p->label, 'breadcrumbs' => ['Payroll' => null, 'Monthly Payroll' => route('payroll.payrolls.index'), $p->label => null]])

    {{-- Status & aksi --}}
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="me-auto">
                <div class="d-flex align-items-center gap-2">
                    @foreach (['draft', 'approved', 'paid'] as $i => $st)
                        @php $done = array_search($p->status, ['draft', 'approved', 'paid']) >= $i; @endphp
                        <span class="{{ $done ? 'fw-semibold text-primary' : 'text-muted' }}"><i class="bi {{ $done ? 'bi-check-circle-fill' : 'bi-circle' }} me-1"></i>{{ \App\Support\Options::label('payroll_status', $st) }}</span>
                        @if (! $loop->last)<i class="bi bi-chevron-right small text-muted"></i>@endif
                    @endforeach
                </div>
                <div class="small text-muted mt-1">
                    {{ __('Digenerate') }} {{ $p->generated_at?->translatedFormat('d M Y H:i') }} {{ __('oleh') }} {{ $p->generator?->name ?? '-' }}
                    @if ($p->approved_at) {{ __('· disetujui') }} {{ $p->approver?->name }} @endif
                    @if ($p->paid_at) {{ __('· dibayar') }} {{ $p->paid_at->translatedFormat('d M Y') }} @endif
                </div>
            </div>

            @if ($p->status === 'draft')
                @can('payrolls.create')
                    <form method="POST" action="{{ route('payroll.payrolls.generate', $p) }}" data-confirm="{{ __('Generate ulang payroll? Komponen manual tetap dipertahankan.') }}">@csrf
                        <button class="btn btn-sm btn-light"><i class="bi bi-arrow-repeat me-1"></i>{{ __('Generate Ulang') }}</button></form>
                @endcan
                @can('payrolls.approve')
                    <form method="POST" action="{{ route('payroll.payrolls.approve', $p) }}" data-confirm="Setujui payroll {{ $p->label }}?">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-success"><i class="bi bi-check2-circle me-1"></i>{{ __('Setujui') }}</button></form>
                @endcan
                @can('payrolls.delete')
                    <form method="POST" action="{{ route('payroll.payrolls.destroy', $p) }}" data-confirm="{{ __('Hapus payroll draft ini?') }}">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                @endcan
            @elseif ($p->status === 'approved')
                @can('payrolls.edit')
                    <form method="POST" action="{{ route('payroll.payrolls.reopen', $p) }}" data-confirm="{{ __('Kembalikan ke Draft?') }}">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-light">{{ __('Kembalikan ke Draft') }}</button></form>
                    <form method="POST" action="{{ route('payroll.payrolls.paid', $p) }}" data-confirm="{{ __('Tandai sudah dibayar? Payroll akan dikunci dan tidak dapat diubah.') }}">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-primary"><i class="bi bi-cash-coin me-1"></i>{{ __('Tandai Dibayar') }}</button></form>
                @endcan
            @else
                <span class="small text-muted"><i class="bi bi-lock me-1"></i>{{ __('Payroll sudah dibayar dan terkunci.') }}</span>
            @endif
        </div>
    </div>

    @if ($missingWage->isNotEmpty())
        <div class="alert alert-warning small">
            <i class="bi bi-exclamation-triangle me-1"></i><strong>{{ $missingWage->count() }} {{ __('crew onboard tidak masuk payroll') }}</strong> {{ __('karena belum ada kontrak maupun wage scale:') }}
            @foreach ($missingWage as $a)<a href="{{ route('services.assignments.show', $a) }}" class="ms-1">{{ $a->crew->full_name }} ({{ $a->rank->code }}, {{ $a->vessel->name }})</a>{{ $loop->last ? '' : ',' }}@endforeach
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="row g-3 mb-4">
        @foreach ($totals as $cur => $t)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100"><div class="card-body small">
                    <div class="fw-semibold mb-2">{{ $cur }}</div>
                    <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Gross') }}</span><span>{{ money($t['gross'], $cur, false) }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Tambahan') }}</span><span>{{ money($t['additions'], $cur, false) }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Potongan') }}</span><span>-{{ money($t['deductions'], $cur, false) }}</span></div>
                    <div class="d-flex justify-content-between fw-semibold border-top mt-1 pt-1"><span>{{ __('Net') }}</span><span>{{ money($t['net'], $cur, false) }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Allotment') }}</span><span>{{ money($t['allotment'], $cur, false) }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Tunai ke crew') }}</span><span>{{ money($t['cash'], $cur, false) }}</span></div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari crew…') }}"></div>
                <div class="col-md-3">
                    <select name="vessel_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua kapal') }}</option>
                        @foreach ($vessels as $id => $n)<option value="{{ $id }}" @selected(request('vessel_id') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Kapal / Rank') }}</th><th class="text-center">{{ __('Hari') }}</th><th class="text-end">{{ __('Gross') }}</th><th class="text-end">{{ __('Tambahan') }}</th><th class="text-end">{{ __('Potongan') }}</th><th class="text-end">{{ __('Net') }}</th><th class="text-end">{{ __('Allotment') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $i)
                    @php $cur = $i->currency->code; @endphp
                    <tr>
                        <td><span class="fw-medium">{{ $i->crew->full_name }}</span><span class="d-block small text-muted">{{ $i->crew->crew_no }}</span></td>
                        <td>{{ $i->vessel->name }} <span class="d-block small text-muted">{{ $i->rank->code }}</span></td>
                        <td class="text-center">{{ $i->days_onboard }}/{{ $i->days_in_month }}</td>
                        <td class="text-end">{{ money($i->gross_pay, $cur) }}</td>
                        <td class="text-end">{{ (float) $i->total_additions ? money($i->total_additions, $cur, false) : '—' }}</td>
                        <td class="text-end">{{ (float) $i->total_deductions ? '-'.money($i->total_deductions, $cur, false) : '—' }}</td>
                        <td class="text-end fw-medium">{{ money($i->net_pay, $cur, false) }}</td>
                        <td class="text-end">{{ (float) $i->allotment_amount ? money($i->allotment_amount, $cur, false) : '—' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('payroll.payrolls.item', $i) }}" class="btn btn-sm btn-light" title="{{ $p->isEditable() ? __('Ubah komponen') : __('Detail') }}"><i class="bi {{ $p->isEditable() ? 'bi-pencil' : 'bi-eye' }}"></i></a>
                            @if ($p->status !== 'draft')
                                @can('payslips.view')<a href="{{ route('payroll.payslips.show', $i) }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('Slip gaji') }}"><i class="bi bi-file-pdf"></i></a>@endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty-state">{{ __('Tidak ada crew onboard pada periode ini.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
