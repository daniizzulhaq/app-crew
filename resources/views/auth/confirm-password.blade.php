@extends('layouts.guest')

@section('title', __('Konfirmasi Password'))

@section('content')
    <h2 class="h6 fw-semibold mb-1">{{ __('Konfirmasi password') }}</h2>
    <p class="text-muted small mb-4">{{ __('Area ini aman. Masukkan password Anda untuk melanjutkan.') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <button type="submit" class="btn btn-primary w-100">{{ __('Konfirmasi') }}</button>
    </form>
@endsection
