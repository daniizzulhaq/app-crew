<?php

use App\Support\Options;
use Carbon\CarbonInterface;

if (! function_exists('fdate')) {
    /** Format tanggal Indonesia singkat: 08 Nov 2026 */
    function fdate($date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '—';
        }
        $date = $date instanceof CarbonInterface ? $date : \Illuminate\Support\Carbon::parse($date);

        return $date->translatedFormat($format);
    }
}

if (! function_exists('money')) {
    /** Format uang: USD 1,250.00 / IDR 1.250.000 */
    function money($amount, ?string $currency = null, bool $withCode = true): string
    {
        $amount = (float) $amount;
        $formatted = $currency === 'IDR'
            ? number_format($amount, 0, ',', '.')
            : number_format($amount, 2, '.', ',');

        return $withCode && $currency ? "$currency $formatted" : $formatted;
    }
}

if (! function_exists('badge')) {
    /** Badge status: badge('crew_status', 'onboard') */
    function badge(string $key, ?string $value): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString(Options::badge($key, $value));
    }
}

if (! function_exists('expiry_badge')) {
    /** Badge warna kedaluwarsa berdasarkan tanggal. */
    function expiry_badge($date, bool $showDays = true): \Illuminate\Support\HtmlString
    {
        if (! $date) {
            return new \Illuminate\Support\HtmlString('<span class="text-muted small">'.e(__('Tanpa masa berlaku')).'</span>');
        }
        $level = \App\Models\CrewDocument::expiryLevelFor($date);
        $days = (int) today()->diffInDays($date, false);
        $text = fdate($date);
        if ($showDays && $level !== 'valid') {
            $text .= ' · '.($days < 0 ? __('lewat :days hr', ['days' => abs($days)]) : __(':days hr lagi', ['days' => $days]));
        }

        return new \Illuminate\Support\HtmlString(
            $level === 'valid'
                ? '<span>'.e($text).'</span>'
                : '<span class="badge badge-'.Options::color('expiry_level', $level).'">'.e($text).'</span>'
        );
    }
}
