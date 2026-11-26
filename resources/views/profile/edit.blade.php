@extends('layouts.app')

@section('title', __('Profil Saya'))

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Profil Saya'), 'breadcrumbs' => ['Profil Saya' => null]])

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">{{ __('Informasi Profil') }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="name" class="form-label">{{ __('Nama') }} <span class="req">*</span></label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                                   class="form-control @error('name') is-invalid @enderror" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">{{ __('Email') }} <span class="req">*</span></label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                                   class="form-control @error('email') is-invalid @enderror" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">{{ __('Telepon') }}</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="row small text-muted mb-3">
                            <div class="col-6">{{ __('Role:') }} <strong class="text-body">{{ __($user->role_name) }}</strong></div>
                            <div class="col-6">{{ __('Jabatan:') }} <strong class="text-body">{{ $user->position ?: '-' }}</strong></div>
                        </div>

                        <button type="submit" class="btn btn-primary">{{ __('Simpan Profil') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">{{ __('Ubah Password') }}</div>
                <div class="card-body">
                    @if (session('status') === 'password-updated')
                        <div class="alert alert-success small py-2">{{ __('Password berhasil diubah.') }}</div>
                    @endif

                    <form method="POST" action="{{ route('password.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label">{{ __('Password Saat Ini') }}</label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                                   class="form-control @error('current_password', 'updatePassword') is-invalid @enderror">
                            @error('current_password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">{{ __('Password Baru') }}</label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   class="form-control @error('password', 'updatePassword') is-invalid @enderror">
                            @error('password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">{{ __('Konfirmasi Password Baru') }}</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                                   class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary">{{ __('Ubah Password') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
