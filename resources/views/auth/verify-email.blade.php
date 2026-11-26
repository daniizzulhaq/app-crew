@extends('layouts.guest')

@section('title', __('Verifikasi Email'))

@section('content')
    <h2 class="h6 fw-semibold mb-1">{{ __('Verifikasi email') }}</h2>
    <p class="text-muted small mb-4">
        {{ __('Silakan verifikasi alamat email Anda melalui tautan yang kami kirimkan. Belum menerima email? Kirim ulang di bawah.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success small py-2">{{ __('Tautan verifikasi baru telah dikirim ke email Anda.') }}</div>
    @endif

    <div class="d-flex justify-content-between align-items-center">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">{{ __('Kirim Ulang Email') }}</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link text-muted small">{{ __('Keluar') }}</button>
        </form>
    </div>
@endsection
