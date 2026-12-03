@extends('layouts.app')

@php $cur = $item->currency->code; $editable = $item->period->isEditable(); @endphp
@section('title', __('Payroll').' '.$item->crew->full_name)

@section('page-actions')
    @if (! $editable)
        @can('payslips.view')<a href="{{ route('payroll.payslips.show', $item) }}" target="_blank" class="btn btn-light btn-sm"><i class="bi bi-file-pdf me-1"></i>{{ __('Slip Gaji') }}</a>@endcan
    @endif
@endsection

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $item->crew->full_name.' — '.$item->period->label,
        'breadcrumbs' => ['Payroll' => null, 'Monthly Payroll' => route('payroll.payrolls.index'), $item->period->label => route('payroll.payrolls.show', $item->period), $item->crew->crew_no => null],
    ])

    @unless ($editable)
        <div class="alert alert-secondary small"><i class="bi bi-lock me-1"></i>{{ __('Payroll berstatus') }} {{ \App\Support\Options::label('payroll_status', $item->period->status) }} {{ __('— komponen tidak dapat diubah.') }}</div>
    @endunless

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">{{ __('Rincian Gaji') }}</div>
                <div class="card-body small">
                    <div class="text-muted mb-2">{{ $item->vessel->name }} · {{ $item->rank->code }} · {{ fdate($item->period_start) }} – {{ fdate($item->period_end) }} ({{ $item->days_onboard }}/{{ $item->days_in_month }} {{ __('hari)') }}</div>
                    <table class="table table-sm mb-0">
                        <tbody>
                        <tr><td>{{ __('Gaji Pokok') }}</td><td class="text-end">{{ money($item->basic_wage, $cur) }}</td></tr>
                        <tr><td>{{ __('Fixed Overtime') }}</td><td class="text-end">{{ money($item->fixed_overtime, $cur) }}</td></tr>
                        <tr><td>{{ __('Leave Pay') }}</td><td class="text-end">{{ money($item->leave_pay, $cur) }}</td></tr>
                        <tr><td>{{ __('Tunjangan Lain') }}</td><td class="text-end">{{ money($item->other_allowance, $cur) }}</td></tr>
                        <tr class="fw-semibold"><td>{{ __('Gross') }}</td><td class="text-end">{{ money($item->gross_pay, $cur) }}</td></tr>
                        @foreach ($item->lines as $line)
                            <tr>
                                <td>
                                    {{ $line->type === 'addition' ? '+' : '−' }} {{ $line->display_description }}
                                    @if ($line->cash_advance_id)<span class="badge text-bg-light border">{{ __('otomatis') }}</span>@endif
                                </td>
                                <td class="text-end {{ $line->type === 'deduction' ? 'text-danger' : 'text-success' }}">
                                    {{ $line->type === 'deduction' ? '-' : '' }}{{ money($line->amount, $cur) }}
                                    @if ($editable)
                                        @can('payrolls.edit')
                                            <form method="POST" action="{{ route('payroll.payrolls.lines.destroy', [$item, $line->id]) }}" class="d-inline" data-confirm="{{ __('Hapus komponen ini?') }}">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-link text-danger p-0 ms-2"><i class="bi bi-x-lg"></i></button></form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="fw-semibold border-top"><td>{{ __('Net Pay') }}</td><td class="text-end">{{ money($item->net_pay, $cur) }}</td></tr>
                        <tr><td>{{ __('Allotment ke keluarga') }}</td><td class="text-end">-{{ money($item->allotment_amount, $cur) }}</td></tr>
                        <tr class="fw-semibold"><td>{{ __('Diterima crew') }}</td><td class="text-end">{{ money($item->cash_to_crew, $cur) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            @if ($editable)
                @can('payrolls.edit')
                    <form method="POST" action="{{ route('payroll.payrolls.lines.store', $item) }}" class="card mb-4" novalidate>
                        @csrf
                        <div class="card-header">{{ __('Tambah Komponen') }}</div>
                        <div class="card-body">
                            <div class="row g-2">
                                @include('partials.field', ['name' => 'type', 'label' => __('Jenis'), 'type' => 'select', 'options' => ['addition' => __('Tambahan (lain-lain)'), 'deduction' => __('Potongan')], 'value' => 'addition', 'required' => true, 'col' => 'col-12'])
                                @include('partials.field', ['name' => 'description', 'label' => __('Keterangan'), 'required' => true, 'col' => 'col-12', 'placeholder' => __('mis. Bonus kargo, Slop chest, Iuran')])
                                @include('partials.field', ['name' => 'amount', 'label' => __('Nominal (').$cur.')', 'type' => 'number', 'step' => '0.01', 'required' => true, 'col' => 'col-12'])
                            </div>
                            <button class="btn btn-primary btn-sm mt-3 w-100"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</button>
                        </div>
                    </form>
                @endcan
            @endif

            <div class="card mb-4">
                <div class="card-header">{{ __('Allotment Aktif') }}</div>
                <ul class="list-group list-group-flush small">
                    @forelse ($item->crew->allotments->where('is_active', true) as $al)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $al->recipient_name }} <span class="text-muted d-block">{{ $al->bank->name }} {{ $al->account_number }}</span></span>
                            <span>{{ $al->type === 'percentage' ? (float) $al->value.'%' : money($al->value, $cur) }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">{{ __('Tidak ada allotment.') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="card">
                <div class="card-header">{{ __('Rekening Crew') }}</div>
                <ul class="list-group list-group-flush small">
                    @forelse ($item->crew->bankAccounts as $b)
                        <li class="list-group-item">{{ $b->bank->name }} · {{ $b->account_number }} {{ __('a.n.') }} {{ $b->account_name }} @if ($b->is_primary)<span class="badge text-bg-primary">{{ __('Utama') }}</span>@endif</li>
                    @empty
                        <li class="list-group-item text-muted">{{ __('Belum ada rekening.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
