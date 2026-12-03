@php $authUser = auth()->user(); @endphp
<header class="app-topbar d-flex align-items-center px-3 px-lg-4">
    <button class="btn btn-light btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas"
            data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="{{ __('Buka menu') }}">
        <i class="bi bi-list fs-5"></i>
    </button>

    <div class="topbar-context d-none d-xl-flex"><i class="bi bi-grid-1x2"></i><span>{{ __('Ruang kerja') }}<strong>{{ __($__env->yieldContent('title', __('Dashboard'))) }}</strong></span></div>

    {{-- Pencarian cepat crew & kapal --}}
    <form class="quick-search" action="{{ route('crew.crews.index') }}" method="GET" role="search" autocomplete="off" data-quick-search>
        <i class="bi bi-search qs-icon" aria-hidden="true"></i>
        <input type="search" name="q" class="qs-input" placeholder="{{ __('Cari crew, kapal, atau nomor IMO...') }}"
               aria-label="{{ __('Cari crew atau kapal') }}" aria-expanded="false" aria-controls="qsPanel">
        <span class="qs-key d-none d-md-inline" aria-hidden="true">/</span>
        <div class="qs-panel" id="qsPanel" hidden></div>
    </form>

    <div class="ms-auto d-flex align-items-center gap-3">
        @can('expiry.view')
            <a href="{{ route('crew.expiry.index') }}" class="topbar-icon d-none d-sm-grid" aria-label="{{ __('Pantau dokumen dan sertifikat') }}" title="{{ __('Pantau dokumen dan sertifikat') }}"><i class="bi bi-bell"></i></a>
        @endcan

        <div class="lang-switch" role="group" aria-label="{{ __('Bahasa') }}">
            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
                <a href="{{ route('locale.switch', $code) }}" title="{{ $name }}" class="{{ app()->getLocale() === $code ? 'active' : '' }}"
                   @if (app()->getLocale() === $code) aria-current="true" @endif>{{ strtoupper($code) }}</a>
            @endforeach
        </div>

        <div class="dropdown">
            <button class="btn btn-link text-decoration-none text-body d-flex align-items-center gap-2 p-0"
                    type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Menu akun') }}">
                <span class="avatar">{{ \Illuminate\Support\Str::of($authUser->name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span>
                <span class="d-none d-sm-block text-start lh-sm">
                    <span class="d-block fw-semibold small">{{ $authUser->name }}</span>
                    <span class="d-block text-muted" style="font-size:.74rem">{{ __($authUser->role_name) }}</span>
                </span>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-2 py-1 small text-muted">{{ $authUser->email }}</li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>{{ __('Profil Saya') }}</a></li>
                @can('fleet.view')
                    <li><a class="dropdown-item" href="{{ route('fleet.index') }}"><i class="bi bi-water me-2"></i>{{ __('Kapal Saya') }}</a></li>
                @endcan
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Keluar') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
