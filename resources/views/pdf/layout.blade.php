<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __($__env->yieldContent('title')) }}</title>
    <style>
        @page { margin: 28px 30px; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9.5px; color: #1f2a37; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        h2 { font-size: 11px; margin: 14px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #cfd6df; text-transform: uppercase; letter-spacing: .3px; }
        .muted { color: #6b7785; }
        .header { border-bottom: 2px solid #0f2438; padding-bottom: 8px; margin-bottom: 12px; }
        .header table td { vertical-align: middle; }
        .header img { max-height: 42px; max-width: 120px; }
        .company { font-size: 12px; font-weight: bold; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th { background: #e7eef6; text-align: left; font-weight: bold; padding: 4px 5px; border: 1px solid #cfd6df; }
        table.grid td { padding: 3px 5px; border: 1px solid #e3e7ed; vertical-align: top; }
        table.grid tr:nth-child(even) td { background: #fafbfc; }
        table.kv td { padding: 2px 4px; vertical-align: top; }
        table.kv td.k { color: #6b7785; width: 32%; }
        .right { text-align: right; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .total td { font-weight: bold; background: #f1f4f8 !important; }
        .footer { position: fixed; bottom: -14px; left: 0; right: 0; font-size: 8px; color: #8592a0; }
        .danger { color: #b42318; } .orange { color: #c2410c; } .warning { color: #854d0e; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
@php $co = \App\Models\CompanySetting::current(); @endphp
<div class="footer">{{ $co->company_name }} {{ __('· Dicetak') }} {{ now()->translatedFormat('d M Y H:i') }} {{ __('oleh') }} {{ auth()->user()?->name ?? __('Sistem') }}</div>

@unless (isset($noHeader))
    <div class="header">
        <table width="100%"><tr>
            <td width="60%">
                @if ($co->logo && is_file(storage_path('app/public/'.$co->logo)))
                    <img src="{{ storage_path('app/public/'.$co->logo) }}" alt="">
                @endif
                <div class="company">{{ $co->company_name }}</div>
                <div class="muted">{{ str_replace("\n", ', ', (string) $co->address) }}{{ $co->phone ? ' · '.$co->phone : '' }}</div>
            </td>
            <td class="right">
                <h1>{{ __($__env->yieldContent('title')) }}</h1>
                <div class="muted">@yield('subtitle')</div>
            </td>
        </tr></table>
    </div>
@endunless

@yield('content')
</body>
</html>
