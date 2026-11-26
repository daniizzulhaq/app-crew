{{-- Ikon status requirement. Butuh: $status (comply|expiring|expired|missing|null) --}}
@php $s = \App\Services\ComplianceService::STATUSES[$status ?? ''] ?? null; @endphp
@if ($s)
    <i class="bi {{ $s['icon'] }} text-{{ $s['color'] }} comply-ico" title="{{ __($s['label']) }}"></i>
@else
    <span class="text-muted">–</span>
@endif
