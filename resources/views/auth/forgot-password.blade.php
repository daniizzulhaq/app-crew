@extends('layouts.guest')

@section('title', __('Lupa Password'))

@section('content')
    <h2 class="h6 fw-semibold mb-1">{{ __('Lupa password') }}</h2>
    <p class="text-muted small mb-4">{{ __('Masukkan email Anda, kami akan mengirimkan tautan untuk mengatur ulang password.') }}</p>

    @if (session('status'))
        <div class="alert alert-success small py-2">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3">{{ __('Kirim Tautan Reset') }}</button>
        <div class="text-center">
            <a href="{{ route('login') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> {{ __('Kembali ke halaman masuk') }}</a>
        </div>
    </form>
@endsection
