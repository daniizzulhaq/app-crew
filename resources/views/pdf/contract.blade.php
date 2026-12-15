@extends('pdf.layout')

@php $c = $contract; $a = $c->assignment; $cur = $c->currency->code; $co = \App\Models\CompanySetting::current(); @endphp
@section('title', __('Perjanjian Kerja Laut'))
@section('subtitle', 'No. '.$c->contract_no)

@section('content')
    <p>{{ __('Perjanjian Kerja Laut (PKL) ini dibuat antara') }} <strong>{{ $co->company_name }}</strong> {{ __('selaku agen awak kapal untuk dan atas nama') }}
        <strong>{{ $a->vessel->principal?->name }}</strong> {{ __('(selanjutnya "Perusahaan") dengan pelaut berikut (selanjutnya "Awak Kapal"):') }}</p>

    <h2>{{ __('Data Awak Kapal') }}</h2>
    <table class="kv" width="100%">
        <tr><td class="k">{{ __('Nama lengkap') }}</td><td class="bold">{{ $c->crew->full_name }}</td></tr>
        <tr><td class="k">{{ __('No. crew') }}</td><td>{{ $c->crew->crew_no }}</td></tr>
        <tr><td class="k">{{ __('Tempat, tanggal lahir') }}</td><td>{{ $c->crew->birth_place }}, {{ $c->crew->birth_date?->translatedFormat('d M Y') }}</td></tr>
        <tr><td class="k">{{ __('Kewarganegaraan') }}</td><td>{{ \App\Support\Options::translateValue($c->crew->nationality?->nationality) }}</td></tr>
        <tr><td class="k">{{ __('Alamat') }}</td><td>{{ $c->crew->address }}</td></tr>
    </table>

    <h2>{{ __('Penempatan') }}</h2>
    <table class="kv" width="100%">
        <tr><td class="k">{{ __('Nama kapal') }}</td><td>{{ $a->vessel->name }} {{ __('(IMO') }} {{ $a->vessel->imo_number }})</td></tr>
        <tr><td class="k">{{ __('Bendera') }}</td><td>{{ $a->vessel->flag?->name }}</td></tr>
        <tr><td class="k">{{ __('Jabatan') }}</td><td>{{ $a->rank->code }} - {{ \App\Support\Options::translateValue($a->rank->name) }}</td></tr>
        <tr><td class="k">{{ __('Masa kontrak') }}</td><td>{{ $c->duration_months }} {{ __('bulan,') }} {{ $c->start_date->translatedFormat('d M Y') }} {{ __('s/d') }} {{ $c->end_date->translatedFormat('d M Y') }}</td></tr>
    </table>

    <h2>{{ __('Upah per Bulan (') }}{{ $cur }})</h2>
    <table class="grid" style="width: 60%">
        <tr><td>{{ __('Gaji pokok') }}</td><td class="right">{{ money($c->basic_wage, $cur, false) }}</td></tr>
        <tr><td>{{ __('Fixed overtime') }}</td><td class="right">{{ money($c->fixed_overtime, $cur, false) }}</td></tr>
        <tr><td>{{ __('Leave pay') }}</td><td class="right">{{ money($c->leave_pay, $cur, false) }}</td></tr>
        <tr><td>{{ __('Tunjangan lain') }}</td><td class="right">{{ money($c->other_allowance, $cur, false) }}</td></tr>
        <tr class="total"><td>{{ __('Total') }}</td><td class="right">{{ money($c->total_wage, $cur) }}</td></tr>
    </table>

    <h2>{{ __('Ketentuan') }}</h2>
    <ol style="padding-left: 14px">
        <li>{{ __('Upah dihitung secara prorata berdasarkan jumlah hari onboard pada setiap bulan.') }}</li>
        <li>{{ __('Awak kapal wajib mematuhi peraturan perusahaan, ketentuan MLC 2006, dan perintah nakhoda.') }}</li>
        <li>{{ __('Kontrak dapat diperpanjang atau diakhiri lebih awal sesuai kesepakatan para pihak dan ketentuan yang berlaku.') }}</li>
        @if ($c->notes)<li>{{ $c->notes }}</li>@endif
    </ol>

    <table width="100%" style="margin-top: 40px">
        <tr>
            <td width="50%" class="center">{{ __('Awak Kapal') }}<br><br><br><br><br>( {{ $c->crew->full_name }} )</td>
            <td width="50%" class="center">{{ __('Untuk dan atas nama Perusahaan') }}<br><br><br><br><br>( ______________________ )</td>
        </tr>
    </table>
@endsection
