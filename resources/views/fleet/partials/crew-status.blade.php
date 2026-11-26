{{-- Badge ringkas compliance crew. Butuh: $c (hasil ComplianceService::evaluate) --}}
@if ($c['status'] === 'problem')
    <span class="badge badge-danger" title="{{ $c['issues']->implode("\n") }}"><i class="bi bi-x-circle me-1"></i>{{ __(':count masalah', ['count' => $c['problems']]) }}</span>
@elseif ($c['status'] === 'warning')
    <span class="badge badge-warning" title="{{ $c['issues']->implode("\n") }}"><i class="bi bi-exclamation-circle me-1"></i>{{ __(':count akan expired', ['count' => $c['warnings']]) }}</span>
@else
    <span class="badge badge-success"><i class="bi bi-check-circle me-1"></i>{{ __('Comply') }}</span>
@endif
