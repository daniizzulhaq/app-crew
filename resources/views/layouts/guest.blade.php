<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Masuk')) · {{ $company->short_name ?: $company->company_name }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-wrapper">
    <aside class="auth-aside">
        {{-- Garis kontur ala peta laut --}}
        <svg class="chart-lines" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <g fill="none" stroke="#3274af" stroke-width="1">
                @foreach (range(0, 9) as $i)
                    <path d="M-20 {{ 120 + $i * 70 }} C 120 {{ 60 + $i * 70 }}, 260 {{ 190 + $i * 70 }}, 400 {{ 120 + $i * 70 }} S 620 {{ 80 + $i * 70 }}, 640 {{ 140 + $i * 70 }}"/>
                @endforeach
            </g>
            <circle cx="520" cy="745" r="5" fill="#ffbd16"/>
            <circle cx="520" cy="745" r="14" fill="none" stroke="#ffbd16" stroke-opacity=".5"/>
        </svg>

        <div class="d-flex align-items-center gap-2 text-white fw-bold">
            <span class="auth-logo-badge"><img src="{{ $company->logo_url ?: asset('images/hpo-logo-transparent.png') }}" alt="{{ __('Logo perusahaan') }}" width="80" height="56"></span>
            {{ $company->company_name }}
        </div>

        <div>
            <div class="banner-kicker mb-3">{{ __('PEOPLE. VESSELS. POSSIBILITIES.') }}</div>
            <h2>{{ __('Crew yang tepat. Pelayaran yang lebih baik.') }}</h2>
            <p>{{ __('Dari lamaran sampai sign off: dokumen, sertifikat, penempatan, payroll, dan perjalanan crew.') }}</p>
            <div class="auth-vessel">@include('layouts.partials.vessel-art')</div>
            <ul class="auth-points">
                <li><i class="bi bi-check2-circle"></i><span>{{ __('Pengingat otomatis dokumen dan sertifikat yang akan kedaluwarsa.') }}</span></li>
                <li><i class="bi bi-check2-circle"></i><span>{{ __('Cek kelayakan crew sebelum ditempatkan ke kapal.') }}</span></li>
                <li><i class="bi bi-check2-circle"></i><span>{{ __('Setiap orang melihat kapal yang menjadi tanggung jawabnya.') }}</span></li>
            </ul>
        </div>

        <div class="small" style="color:#7f95ad">{{ __('©') }} {{ date('Y') }} {{ $company->company_name }}</div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ $company->logo_url ?: asset('images/hpo-logo-transparent.png') }}"
                     alt="{{ __('Logo perusahaan') }}" class="company-logo" width="84" height="60">
                <span>
                    <span class="name d-block">{{ $company->company_name }}</span>
                    <small>{{ __('Manajemen Crew & Armada') }}</small>
                </span>
            </div>

            @yield('content')

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <span class="small text-muted">{{ __('Bahasa') }}</span>
                <div class="lang-switch">
                    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
                        <a href="{{ route('locale.switch', $code) }}" title="{{ $name }}" class="{{ app()->getLocale() === $code ? 'active' : '' }}">{{ strtoupper($code) }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
