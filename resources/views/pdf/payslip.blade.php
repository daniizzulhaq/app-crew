@extends('pdf.layout')

@section('title', __('Slip Gaji'))
@section('subtitle', $items->first()?->period?->label)

@section('content')
    @foreach ($items as $item)
        @php $cur = $item->currency->code; $bank = $item->crew->bankAccounts->firstWhere('is_primary', true) ?? $item->crew->bankAccounts->first(); @endphp
        <table width="100%" class="kv">
            <tr>
                <td width="50%">
                    <table class="kv" width="100%">
                        <tr><td class="k">{{ __('Nama') }}</td><td class="bold">{{ $item->crew->full_name }}</td></tr>
                        <tr><td class="k">{{ __('No. Crew') }}</td><td>{{ $item->crew->crew_no }}</td></tr>
                        <tr><td class="k">{{ __('Rank') }}</td><td>{{ $item->rank->code }} - {{ \App\Support\Options::translateValue($item->rank->name) }}</td></tr>
                    </table>
                </td>
                <td width="50%">
                    <table class="kv" width="100%">
                        <tr><td class="k">{{ __('Kapal') }}</td><td>{{ $item->vessel->name }}</td></tr>
                        <tr><td class="k">{{ __('Principal') }}</td><td>{{ $item->vessel->principal?->name }}</td></tr>
                        <tr><td class="k">{{ __('Periode kerja') }}</td><td>{{ $item->period_start->translatedFormat('d M Y') }} - {{ $item->period_end->translatedFormat('d M Y') }} ({{ $item->days_onboard }}/{{ $item->days_in_month }} {{ __('hari)') }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <table width="100%" style="margin-top: 10px">
            <tr>
                <td width="50%" style="vertical-align: top; padding-right: 6px">
                    <table class="grid">
                        <thead><tr><th>{{ __('Pendapatan') }}</th><th class="right">{{ $cur }}</th></tr></thead>
                        <tbody>
                        <tr><td>{{ __('Gaji Pokok') }}</td><td class="right">{{ money($item->basic_wage, $cur, false) }}</td></tr>
                        <tr><td>{{ __('Fixed Overtime') }}</td><td class="right">{{ money($item->fixed_overtime, $cur, false) }}</td></tr>
                        <tr><td>{{ __('Leave Pay') }}</td><td class="right">{{ money($item->leave_pay, $cur, false) }}</td></tr>
                        <tr><td>{{ __('Tunjangan Lain') }}</td><td class="right">{{ money($item->other_allowance, $cur, false) }}</td></tr>
                        @foreach ($item->lines->where('type', 'addition') as $l)
                            <tr><td>{{ $l->display_description }}</td><td class="right">{{ money($l->amount, $cur, false) }}</td></tr>
                        @endforeach
                        <tr class="total"><td>{{ __('Total Pendapatan') }}</td><td class="right">{{ money((float) $item->gross_pay + (float) $item->total_additions, $cur, false) }}</td></tr>
                        </tbody>
                    </table>
                </td>
                <td width="50%" style="vertical-align: top; padding-left: 6px">
                    <table class="grid">
                        <thead><tr><th>{{ __('Potongan') }}</th><th class="right">{{ $cur }}</th></tr></thead>
                        <tbody>
                        @forelse ($item->lines->where('type', 'deduction') as $l)
                            <tr><td>{{ $l->display_description }}</td><td class="right">{{ money($l->amount, $cur, false) }}</td></tr>
                        @empty
                            <tr><td class="muted">{{ __('Tidak ada potongan') }}</td><td></td></tr>
                        @endforelse
                        <tr class="total"><td>{{ __('Total Potongan') }}</td><td class="right">{{ money($item->total_deductions, $cur, false) }}</td></tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <table class="grid" style="margin-top: 10px">
            <tr class="total"><td>{{ __('GAJI BERSIH (NET PAY)') }}</td><td class="right" style="font-size: 11px">{{ money($item->net_pay, $cur) }}</td></tr>
            <tr><td>{{ __('Allotment ke keluarga') }}</td><td class="right">{{ money($item->allotment_amount, $cur) }}</td></tr>
            <tr class="total"><td>{{ __('Diterima crew') }}</td><td class="right">{{ money($item->cash_to_crew, $cur) }}</td></tr>
        </table>

        <table width="100%" style="margin-top: 10px">
            <tr>
                <td width="50%" style="vertical-align: top">
                    <div class="bold">{{ __('Allotment') }}</div>
                    @forelse ($item->crew->allotments->where('is_active', true) as $a)
                        <div>{{ $a->recipient_name }} · {{ $a->bank->name }} {{ $a->account_number }} ({{ $a->type === 'percentage' ? (float) $a->value.'%' : money($a->value, $cur) }})</div>
                    @empty
                        <div class="muted">-</div>
                    @endforelse
                </td>
                <td width="50%" style="vertical-align: top">
                    <div class="bold">{{ __('Rekening crew') }}</div>
                    <div>{{ $bank ? $bank->bank->name.' · '.$bank->account_number.__(' a.n. ').$bank->account_name : '-' }}</div>
                </td>
            </tr>
        </table>

        <p class="muted" style="margin-top: 14px">{{ __('Slip gaji ini dibuat secara elektronik dan sah tanpa tanda tangan. Status payroll:') }} {{ \App\Support\Options::label('payroll_status', $item->period->status) }}.</p>

        @if (! $loop->last)<div class="page-break"></div>@endif
    @endforeach
@endsection
