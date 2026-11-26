<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa aplikasi (Indonesia / English) dipilih user lewat tombol ID | EN di topbar,
 * disimpan di session + cookie. Teks sumber ditulis dalam Bahasa Indonesia,
 * terjemahan English ada di lang/en.json.
 */
class SetLocale
{
    public const LOCALES = ['id' => 'Indonesia', 'en' => 'English'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', $request->cookie('locale', config('crewing.default_locale', 'id')));
        if (! array_key_exists($locale, self::LOCALES)) {
            $locale = 'id';
        }

        app()->setLocale($locale);
        // Teks yang tidak ada di file terjemahan tetap tampil dalam bahasa sumber (Indonesia)
        app('translator')->setFallback($locale === 'en' ? 'en' : 'id');
        Carbon::setLocale($locale);

        return $next($request);
    }
}
