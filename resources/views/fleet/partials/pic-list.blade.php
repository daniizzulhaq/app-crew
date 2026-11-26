{{-- Daftar PIC kapal. Butuh: $pics (Collection VesselPic dgn user) --}}
@forelse ($pics as $pic)
    <div class="d-flex align-items-center gap-2 py-1 border-bottom">
        <span class="badge badge-{{ $pic->role === 'crew_operator' ? 'primary' : ($pic->role === 'crewing_manager' ? 'info' : 'secondary') }}" style="min-width:150px">{{ $pic->role_label }}</span>
        <span class="me-auto small">
            <strong>{{ $pic->user?->name }}</strong>
            @if ($pic->is_primary)<i class="bi bi-star-fill text-warning ms-1" title="{{ __('PIC utama') }}"></i>@endif
            @if ($pic->notes)<span class="text-muted d-block">{{ $pic->notes }}</span>@endif
        </span>
        @can('vessel-pics.edit')
            @unless ($pic->is_primary)
                <form method="POST" action="{{ route('fleet.pics.primary', $pic) }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-light btn-sm py-0" title="{{ __('Jadikan PIC utama') }}"><i class="bi bi-star"></i></button>
                </form>
            @endunless
            <form method="POST" action="{{ route('fleet.pics.destroy', $pic) }}" data-confirm="{{ __('Hapus PIC ini?') }}" data-confirm-button="{{ __('Hapus') }}">
                @csrf @method('DELETE')
                <button class="btn btn-light btn-sm py-0 text-danger" title="{{ __('Hapus') }}"><i class="bi bi-x-lg"></i></button>
            </form>
        @endcan
    </div>
@empty
    <div class="small text-muted">{{ __('Belum ada PIC.') }}</div>
@endforelse
