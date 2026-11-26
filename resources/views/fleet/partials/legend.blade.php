{{-- Legenda ikon compliance --}}
<span class="small d-flex flex-wrap gap-3">
    @foreach (\App\Services\ComplianceService::STATUSES as $s)
        <span><i class="bi {{ $s['icon'] }} text-{{ $s['color'] }}"></i> {{ __($s['label']) }}</span>
    @endforeach
    @if (! empty($withOptional))<span><span class="text-muted">–</span> {{ __('Tidak wajib') }}</span>@endif
</span>
