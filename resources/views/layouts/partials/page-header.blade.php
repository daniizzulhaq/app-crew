{{--
    Pemakaian:
    @include('layouts.partials.page-header', [
        'title' => 'Users',
        'breadcrumbs' => ['System' => null, 'Users' => route('system.users.index')],
        'desc' => 'Penjelasan singkat halaman (opsional; default diambil dari "desc" menu di config/crewing.php)',
    ])
    Tombol aksi di kanan diisi lewat @section('page-actions').
--}}
@php
    $desc = $desc ?? \App\Support\Menu::currentDescription();
@endphp
<div class="page-header">
    <div class="min-w-0">
        @if (! empty($breadcrumbs))
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none"><i class="bi bi-house-door"></i><span class="visually-hidden">{{ __('Dashboard') }}</span></a></li>
                    @foreach ($breadcrumbs as $label => $url)
                        @if ($loop->last || ! $url)
                            <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}" @if ($loop->last) aria-current="page" @endif>{{ __($label) }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $url }}" class="text-decoration-none">{{ __($label) }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1>{{ __($title) }}</h1>
        @if ($desc)<p class="page-desc">{{ __($desc) }}</p>@endif
    </div>
    <div class="page-actions">
        @yield('page-actions')
    </div>
</div>
