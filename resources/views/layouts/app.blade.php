<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title'){{ __($__env->yieldContent('title')) }} · @endif{{ $company->short_name ?: $company->company_name }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="modern-workspace">
<a href="#main" class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-primary btn-sm" style="z-index:2000">{{ __('Lewati ke konten') }}</a>

<div class="app-wrapper">
    @include('layouts.partials.sidebar')

    <div class="app-main d-flex flex-column min-vh-100">
        @include('layouts.partials.topbar')

        <main id="main" class="app-content flex-grow-1">
            @include('layouts.partials.alerts')
            @yield('content')
        </main>

        <footer class="app-footer text-muted small d-flex flex-wrap justify-content-between gap-2">
            <span>{{ __('©') }} {{ date('Y') }} {{ $company->company_name }}</span>
            <span><i class="bi bi-compass me-1"></i> {{ __('Maritime Crewing Management') }} <span class="mx-2">·</span>{{ __('Tekan') }} <kbd class="bg-light text-dark border">/</kbd> {{ __('untuk mencari crew atau kapal') }}</span>
        </footer>
    </div>
</div>

{{-- Notifikasi (sukses / gagal) --}}
<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="true">
    @foreach (['success' => 'check-circle-fill', 'error' => 'x-circle-fill', 'warning' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill'] as $type => $icon)
        @if (session($type))
            <div class="app-toast toast-{{ $type }}" role="status">
                <i class="bi bi-{{ $icon }} toast-ico"></i>
                <div>{{ session($type) }}</div>
                <button type="button" class="btn-close" data-toast-close aria-label="{{ __('Tutup') }}"></button>
            </div>
        @endif
    @endforeach
</div>

{{-- Dialog konfirmasi (dipakai oleh form ber-atribut data-confirm) --}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
        <div class="modal-content">
            <div class="modal-body p-4">
                <div class="d-flex gap-3">
                    <div class="confirm-ico"><i class="bi bi-exclamation-triangle"></i></div>
                    <div>
                        <h2 class="h6 fw-bold mb-1" id="confirmTitle">{{ __('Yakin ingin melanjutkan?') }}</h2>
                        <p class="text-muted small mb-0" id="confirmText"></p>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="button" class="btn btn-danger" id="confirmOk">{{ __('Ya, lanjutkan') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.APP = {
        searchUrl: @json(route('search')),
        i18n: {
            searching: @json(__('Mencari...')),
            noResult: @json(__('Tidak ditemukan. Coba nama lain, nomor crew, atau nomor IMO.')),
            crews: @json(__('Crew')),
            vessels: @json(__('Kapal')),
            seeAll: @json(__('Lihat semua hasil crew untuk')),
            confirmDefault: @json(__('Tindakan ini tidak bisa dibatalkan.')),
            draftRestored: @json(__('Isian form yang belum disimpan sudah dipulihkan.')),
            draftFileReselect: @json(__('File yang tadi dipilih perlu diunggah ulang.')),
        },
    };
</script>
@stack('scripts')
</body>
</html>
