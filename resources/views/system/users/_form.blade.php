@php $isEdit = $user->exists; @endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">{{ __('Data User') }}</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">{{ __('Nama Lengkap') }} <span class="req">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">{{ __('Email') }} <span class="req">*</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">{{ __('Telepon') }}</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror">
                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="position" class="form-label">{{ __('Jabatan') }}</label>
                        <input id="position" name="position" type="text" value="{{ old('position', $user->position) }}"
                               class="form-control @error('position') is-invalid @enderror" placeholder="{{ __('mis. Crewing Officer') }}">
                        @error('position') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">{{ __('Password') }}</div>
            <div class="card-body">
                @if ($isEdit)
                    <p class="text-muted small">{{ __('Kosongkan jika tidak ingin mengubah password.') }}</p>
                @endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="password" class="form-label">{{ __('Password') }} @unless($isEdit)<span class="req">*</span>@endunless</label>
                        <input id="password" name="password" type="password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror" @unless($isEdit) required @endunless>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">{{ __('Minimal 8 karakter.') }}</div>
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">{{ __('Konfirmasi Password') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">{{ __('Akses') }}</div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="role" class="form-label">{{ __('Role') }} <span class="req">*</span></label>
                    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                        <option value="">{{ __('— Pilih role —') }}</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r }}" @selected(old('role', $user->role_name) === $r)>{{ __($r) }}</option>
                        @endforeach
                    </select>
                    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                           @checked(old('is_active', $user->is_active))
                           @disabled($isEdit && $user->is(auth()->user()))>
                    <label class="form-check-label" for="is_active">{{ __('User aktif') }}</label>
                </div>
                <div class="form-text">{{ __('User nonaktif tidak dapat login.') }}</div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
            <a href="{{ route('system.users.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
        </div>
    </div>
</div>
