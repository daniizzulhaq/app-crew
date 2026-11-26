@extends('layouts.guest')

@section('title', __('Masuk'))

@section('content')
    <div class="eyebrow">{{ __('SELAMAT DATANG KEMBALI') }}</div>
    <h1 class="h4 fw-bold mb-1">{{ __('Masuk ke ruang kerja') }}</h1>
    <p class="text-muted mb-4">{{ __('Gunakan email dan password yang diberikan administrator.') }}</p>

    @if (session('status'))
        <div class="alert alert-success small py-2">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com"
                       class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
            </div>
            @error('email') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label for="password" class="form-label">{{ __('Password') }}</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="small fw-semibold text-decoration-none">{{ __('Lupa password?') }}</a>
                @endif
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input id="password" type="password" name="password"
                       placeholder="{{ __('Masukkan password Anda') }}" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                <button type="button" class="btn btn-light border" data-password-toggle="password"
                        data-show-label="{{ __('Tampilkan password') }}" data-hide-label="{{ __('Sembunyikan password') }}"
                        aria-label="{{ __('Tampilkan password') }}" aria-pressed="false"><i class="bi bi-eye"></i></button>
            </div>
            @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">{{ __('Ingat saya di perangkat ini') }}</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('Masuk ke Ruang Kerja') }}<i class="bi bi-arrow-right ms-2"></i></button>
    </form>
    <div class="auth-security"><i class="bi bi-shield-lock"></i>{{ __('Akses aman untuk tim operasional Anda') }}</div>
@endsection
