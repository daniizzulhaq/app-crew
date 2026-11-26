{{-- Sidebar: di layar besar selalu tampil, di layar kecil menjadi offcanvas --}}
<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
    <div class="offcanvas-body">
        <div class="d-flex align-items-center">
            <a href="{{ route('dashboard') }}" class="sidebar-brand flex-grow-1" id="appSidebarLabel">
                <img src="{{ $company->logo_url ?: asset('images/hpo-logo-transparent.png') }}"
                     alt="{{ __('Logo perusahaan') }}" class="company-logo" width="64" height="46">
                <span class="brand-text">
                    {{ $company->short_name ?: \Illuminate\Support\Str::limit($company->company_name, 22) }}
                    <small>{{ __('MARITIME WORKSPACE') }}</small>
                </span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none me-3" data-bs-dismiss="offcanvas"
                    data-bs-target="#appSidebar" aria-label="{{ __('Tutup') }}"></button>
        </div>

        <div class="workspace-label"><span class="workspace-dot"></span>{{ __('Manajemen Crewing') }}<i class="bi bi-compass ms-auto" aria-hidden="true"></i></div>

        <nav aria-label="{{ __('Menu utama') }}">
            <ul class="sidebar-nav" id="sidebarAccordion">
                @php
                    $menuOrder = ['dashboard', 'fleet', 'crew', 'services', 'vessels', 'travel', 'training', 'payroll', 'directories', 'system'];
                    $orderedMenus = collect($menus)->sortBy(fn ($m) => array_search($m['key'], $menuOrder) === false ? 99 : array_search($m['key'], $menuOrder));
                @endphp
                @foreach ($orderedMenus as $menu)
                    @if ($loop->first)<li class="nav-section-label">{{ __('WORKSPACE') }}</li>@endif
                    @if ($menu['key'] === 'directories')<li class="nav-section-label mt-4">{{ __('ADMINISTRASI') }}</li>@endif
                    @if (empty($menu['items']))
                        <li class="mb-1">
                            <a href="{{ $menu['url'] }}" class="sidebar-link {{ $menu['is_active'] ? 'active' : '' }}" @if ($menu['is_active']) aria-current="page" @endif>
                                <i class="bi {{ $menu['icon'] }}"></i>
                                <span>{{ __($menu['label']) }}</span>
                            </a>
                        </li>
                    @else
                        @php $collapseId = 'menu-'.$menu['key']; @endphp
                        <li class="mb-1">
                            <button type="button"
                                    class="sidebar-link sidebar-toggle {{ $menu['is_active'] ? 'is-open' : 'collapsed' }}"
                                    data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}"
                                    aria-expanded="{{ $menu['is_active'] ? 'true' : 'false' }}"
                                    aria-controls="{{ $collapseId }}">
                                <i class="bi {{ $menu['icon'] }}"></i>
                                <span>{{ __($menu['label']) }}</span>
                                <i class="bi bi-chevron-right chevron"></i>
                            </button>
                            <div class="collapse {{ $menu['is_active'] ? 'show' : '' }}" id="{{ $collapseId }}" data-bs-parent="#sidebarAccordion">
                                <ul class="sidebar-sub">
                                    @foreach ($menu['items'] as $item)
                                        <li>
                                            <a href="{{ $item['url'] }}"
                                               class="{{ $item['is_active'] ? 'active' : '' }} {{ $item['ready'] ? '' : 'disabled' }}"
                                               @if (! empty($item['desc'])) title="{{ __($item['desc']) }}" @endif
                                               @if ($item['is_active']) aria-current="page" @endif
                                               @unless($item['ready']) aria-disabled="true" @endunless>
                                                <span>{{ __($item['label']) }}</span>
                                                @unless ($item['ready'])<span class="soon">{{ __('segera') }}</span>@endunless
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <div class="sidebar-note"><i class="bi bi-compass"></i><strong>{{ __('Siap untuk pelayaran berikutnya.') }}</strong><span>{{ __('Crew terkelola. Operasional terjaga.') }}</span></div>
        <a href="{{ route('profile.edit') }}" class="sidebar-footer text-decoration-none">
            <span class="avatar avatar-signal">{{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span>
            <span class="lh-sm">
                <strong>{{ auth()->user()->name }}</strong>
                {{ __('Login sebagai') }} {{ __(auth()->user()->role_name ?? '-') }}
            </span>
            <i class="bi bi-gear ms-auto"></i>
        </a>
    </div>
</aside>
