@extends('layouts.app')

@section('title', 'Company Settings')

@section('page-actions')
    <a href="{{ route('system.operations') }}" class="btn btn-light"><i class="bi bi-activity me-1"></i>{{ __('Kesehatan Sistem') }}</a>
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Company Settings', 'breadcrumbs' => ['System' => null, 'Company Settings' => null]])

    @php $canEdit = auth()->user()->can('settings.edit'); @endphp

    <form method="POST" action="{{ route('system.settings.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit)>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">{{ __('Profil Perusahaan') }}</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label for="company_name" class="form-label">{{ __('Nama Perusahaan') }} <span class="req">*</span></label>
                                    <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $setting->company_name) }}"
                                           class="form-control @error('company_name') is-invalid @enderror" required>
                                    @error('company_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="short_name" class="form-label">{{ __('Nama Singkat') }}</label>
                                    <input id="short_name" name="short_name" type="text" value="{{ old('short_name', $setting->short_name) }}"
                                           class="form-control @error('short_name') is-invalid @enderror" placeholder="{{ __('mis. HPO') }}">
                                    @error('short_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">{{ __('Alamat') }}</label>
                                    <textarea id="address" name="address" rows="3"
                                              class="form-control @error('address') is-invalid @enderror">{{ old('address', $setting->address) }}</textarea>
                                    @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="phone" class="form-label">{{ __('Telepon') }}</label>
                                    <input id="phone" name="phone" type="text" value="{{ old('phone', $setting->phone) }}"
                                           class="form-control @error('phone') is-invalid @enderror">
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="email" class="form-label">{{ __('Email Perusahaan') }}</label>
                                    <input id="email" name="email" type="email" value="{{ old('email', $setting->email) }}"
                                           class="form-control @error('email') is-invalid @enderror">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="website" class="form-label">{{ __('Website') }}</label>
                                    <input id="website" name="website" type="url" value="{{ old('website', $setting->website) }}"
                                           class="form-control @error('website') is-invalid @enderror" placeholder="{{ __('https://') }}">
                                    @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="npwp" class="form-label">{{ __('NPWP') }}</label>
                                    <input id="npwp" name="npwp" type="text" value="{{ old(__('npwp'), $setting->npwp) }}"
                                           class="form-control @error(__('npwp')) is-invalid @enderror">
                                    @error(__('npwp')) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="siuppak_number" class="form-label">{{ __('Nomor SIUPPAK') }}</label>
                                    <input id="siuppak_number" name="siuppak_number" type="text" value="{{ old('siuppak_number', $setting->siuppak_number) }}"
                                           class="form-control @error('siuppak_number') is-invalid @enderror">
                                    @error('siuppak_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">{{ __('Surat Izin Usaha Perekrutan dan Penempatan Awak Kapal.') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-4">
                        <div class="card-header">{{ __('Notifikasi & Reminder Kedaluwarsa') }}</div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="notification_emails" class="form-label">{{ __('Email Penerima Notifikasi') }}</label>
                                <input id="notification_emails" name="notification_emails" type="text"
                                       value="{{ old('notification_emails', $setting->notification_emails) }}"
                                       class="form-control @error('notification_emails') is-invalid @enderror"
                                       placeholder="crewing@perusahaan.com, manager@perusahaan.com">
                                @error('notification_emails') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">{{ __('Pisahkan dengan koma. Ringkasan dokumen/sertifikat kedaluwarsa dikirim setiap hari ke alamat ini.') }}</div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="reminder_days_critical" class="form-label">{{ __('Ambang Kritis (hari)') }} <span class="req">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><span class="badge" style="background:#fd7e14">{{ __(' ') }}</span></span>
                                        <input id="reminder_days_critical" name="reminder_days_critical" type="number" min="1"
                                               value="{{ old('reminder_days_critical', $setting->reminder_days_critical ?? 30) }}"
                                               class="form-control @error('reminder_days_critical') is-invalid @enderror" required>
                                        <span class="input-group-text">{{ __('hari') }}</span>
                                        @error('reminder_days_critical') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-text">{{ __('Ditandai oranye. Default 30 hari.') }}</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="reminder_days_warning" class="form-label">{{ __('Ambang Peringatan (hari)') }} <span class="req">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><span class="badge text-bg-warning">{{ __(' ') }}</span></span>
                                        <input id="reminder_days_warning" name="reminder_days_warning" type="number" min="1"
                                               value="{{ old('reminder_days_warning', $setting->reminder_days_warning ?? 90) }}"
                                               class="form-control @error('reminder_days_warning') is-invalid @enderror" required>
                                        <span class="input-group-text">{{ __('hari') }}</span>
                                        @error('reminder_days_warning') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-text">{{ __('Ditandai kuning. Default 90 hari.') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">{{ __('Logo') }}</div>
                        <div class="card-body text-center">
                            <div class="border rounded p-3 mb-3 bg-light d-flex align-items-center justify-content-center" style="min-height:130px">
                                <img id="logoPreview" src="{{ $setting->logo_url }}" alt="{{ __('Logo') }}"
                                     class="img-fluid {{ $setting->logo_url ? '' : 'd-none' }}" style="max-height:110px">
                                @unless ($setting->logo_url)
                                    <span class="text-muted small" id="logoEmpty">{{ __('Belum ada logo') }}</span>
                                @endunless
                            </div>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                   class="form-control form-control-sm @error('logo') is-invalid @enderror" data-preview="#logoPreview">
                            @error('logo') <div class="invalid-feedback text-start">{{ $message }}</div> @enderror
                            <div class="form-text text-start">{{ __('PNG/JPG/SVG/WEBP, maksimal 2 MB.') }}</div>
                            @if ($setting->logo)
                                <div class="form-check text-start mt-2">
                                    <input type="hidden" name="remove_logo" value="0">
                                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                                    <label class="form-check-label small" for="remove_logo">{{ __('Hapus logo') }}</label>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($canEdit)
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan Pengaturan') }}</button>
                        </div>
                    @endif
                    <p class="text-muted small mt-3 mb-0">
                        {{ __('Terakhir diperbarui:') }} {{ $setting->updated_at?->translatedFormat('d M Y H:i') ?? '—' }}
                    </p>
                </div>
            </div>
        </fieldset>
    </form>
@endsection
