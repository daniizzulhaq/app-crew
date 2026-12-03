@php
    $state = $item->verification_status ?? 'pending';
    $labels = ['pending' => __('Belum diperiksa'), 'verified' => __('Terverifikasi'), 'rejected' => __('Ditolak')];
    $colors = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger'];
@endphp
<span class="badge badge-{{ $colors[$state] ?? 'secondary' }}">{{ __($labels[$state] ?? __('Belum diperiksa')) }}</span>
@if ($item->reviewer)
    <small class="d-block text-muted mt-1">{{ $item->reviewer->name }}<br>{{ $item->verified_at?->translatedFormat('d M Y H:i') }}</small>
@endif
@if ($item->verification_notes)<small class="d-block mt-1" style="max-width:220px;white-space:normal">{{ $item->verification_notes }}</small>@endif
@can('crews.verify')
    <button type="button" class="btn btn-light btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#review-{{ $type }}-{{ $item->id }}"><i class="bi bi-shield-check me-1"></i>{{ __('Periksa') }}</button>
@endcan
