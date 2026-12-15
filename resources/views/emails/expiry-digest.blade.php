<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><title>{{ __('Reminder Kedaluwarsa') }}</title></head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #1f2a37; background: #f4f6f9; margin: 0; padding: 24px;">
<div style="max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #e3e7ed; border-radius: 8px; overflow: hidden;">
    <div style="background: #0f2438; color: #fff; padding: 16px 20px;">
        <div style="font-size: 16px; font-weight: bold;">{{ $setting->company_name }}</div>
        <div style="opacity: .8;">{{ __('Ringkasan dokumen, sertifikat & medical crew —') }} {{ now()->translatedFormat('l, d F Y') }}</div>
    </div>
    <div style="padding: 20px;">
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px;">
            <tr>
                <td style="padding: 10px; background: #fdecea; color: #b42318; border-radius: 6px; text-align: center;"><b style="font-size: 20px;">{{ $summary['expired'] }}</b><br>{{ __('Expired') }}</td>
                <td style="width: 8px;"></td>
                <td style="padding: 10px; background: #fff1e6; color: #c2410c; border-radius: 6px; text-align: center;"><b style="font-size: 20px;">{{ $summary['critical'] }}</b><br>≤ {{ $setting->reminder_days_critical }} {{ __('hari') }}</td>
                <td style="width: 8px;"></td>
                <td style="padding: 10px; background: #fef9c3; color: #854d0e; border-radius: 6px; text-align: center;"><b style="font-size: 20px;">{{ $summary['warning'] }}</b><br>≤ {{ $setting->reminder_days_warning }} {{ __('hari') }}</td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse;">
            <thead>
            <tr style="background: #f9fafb; text-align: left;">
                <th style="padding: 8px; border-bottom: 1px solid #e3e7ed;">{{ __('Crew') }}</th>
                <th style="padding: 8px; border-bottom: 1px solid #e3e7ed;">{{ __('Rank') }}</th>
                <th style="padding: 8px; border-bottom: 1px solid #e3e7ed;">{{ __('Item') }}</th>
                <th style="padding: 8px; border-bottom: 1px solid #e3e7ed;">{{ __('Nomor') }}</th>
                <th style="padding: 8px; border-bottom: 1px solid #e3e7ed;">{{ __('Berlaku s/d') }}</th>
                <th style="padding: 8px; border-bottom: 1px solid #e3e7ed;">{{ __('Sisa') }}</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($summary['items'] as $r)
                @php $color = ['expired' => '#b42318', 'critical' => '#c2410c', 'warning' => '#854d0e'][$r['level']] ?? '#1f2a37'; @endphp
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #f0f2f5;">{{ $r['crew']->full_name }}<br><span style="color:#6b7785; font-size: 11px;">{{ $r['crew']->crew_no }}</span></td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #f0f2f5;">{{ $r['crew']->rank?->code }}</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #f0f2f5;">{{ $r['category_label'] }}: {{ $r['name'] }}</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #f0f2f5;">{{ $r['number'] }}</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #f0f2f5; color: {{ $color }}; font-weight: bold;">{{ $r['expiry_date']->translatedFormat('d M Y') }}</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #f0f2f5; color: {{ $color }};">{{ $r['days'] < 0 ? __('lewat ').abs($r['days']).__(' hr') : $r['days'].__(' hr') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <p style="margin-top: 16px;"><a href="{{ route('crew.expiry.index') }}" style="color: #1d6fb8;">{{ __('Buka Expiry Monitoring') }}</a></p>
    </div>
    <div style="padding: 12px 20px; background: #f9fafb; color: #6b7785; font-size: 11px;">{{ __('Email otomatis dari Crewing Database. Ambang reminder dapat diubah di System › Company Settings.') }}</div>
</div>
</body>
</html>
