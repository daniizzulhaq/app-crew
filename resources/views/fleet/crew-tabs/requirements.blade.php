<div class="card-header d-flex flex-wrap justify-content-between gap-2">
    <span>{{ __('Training Requirements — :rank di :type', ['rank' => $assignment->rank?->code, 'type' => $vessel->vesselType?->name]) }}</span>
    @include('fleet.partials.legend')
</div>
<div class="table-responsive">
    <table class="table table-sm req-table mb-0">
        <thead>
        <tr><th style="width:36%">{{ __('Requirement') }}</th><th>{{ __('Kategori') }}</th><th class="text-center">{{ __('Comply') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku s/d') }}</th><th>{{ __('Catatan') }}</th></tr>
        </thead>
        <tbody>
        <tr class="req-group"><td colspan="7">{{ __('Mandatory Requirements') }}</td></tr>
        @php $group = null; @endphp
        @forelse ($compliance['mandatory'] as $r)
            @if ($group !== $r['group'])
                @php $group = $r['group']; @endphp
                <tr><td colspan="7" class="small text-muted fw-semibold ps-3">{{ __($group) }}</td></tr>
            @endif
            <tr class="{{ in_array($r['status'], ['missing', 'expired']) ? 'table-danger-subtle' : '' }}">
                <td class="ps-4">{{ strtoupper($r['name']) }}</td>
                <td class="small">{{ __($r['category'] ?? '') }}</td>
                <td class="text-center">@include('fleet.partials.comply-icon', ['status' => $r['status']])</td>
                <td class="small">{{ $r['number'] ?? '—' }}</td>
                <td class="small">{{ fdate($r['issue']) }}</td>
                <td class="small">{{ $r['record'] ? expiry_badge($r['expiry']) : '—' }}</td>
                <td class="small">{{ $r['remarks'] ?? ($r['status'] === 'missing' ? __('Belum dimiliki') : '') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted small ps-4">{{ __('Tidak ada requirement wajib.') }}</td></tr>
        @endforelse

        <tr class="req-group"><td colspan="7">{{ __('Non-Mandatory Requirements (sertifikat lain yang dimiliki)') }}</td></tr>
        @forelse ($compliance['optional'] as $r)
            <tr>
                <td class="ps-4">{{ strtoupper($r['name']) }}</td>
                <td class="small">{{ __($r['category'] ?? '') }}</td>
                <td class="text-center">@include('fleet.partials.comply-icon', ['status' => $r['status']])</td>
                <td class="small">{{ $r['number'] ?? '—' }}</td>
                <td class="small">{{ fdate($r['issue']) }}</td>
                <td class="small">{{ expiry_badge($r['expiry']) }}</td>
                <td class="small"></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted small ps-4">{{ __('Tidak ada.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
