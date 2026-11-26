<div class="card-header">{{ __('Movement — riwayat penempatan di perusahaan') }}</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Akhir Kontrak') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>
        @forelse ($items as $a)
            <tr class="{{ $a->vessel_id === $vessel->id ? 'table-active' : '' }}">
                <td class="small">{{ $a->assignment_no }}</td>
                <td class="fw-medium">{{ $a->vessel?->name }}</td>
                <td>{{ $a->rank?->code }}</td>
                <td class="small">{{ fdate($a->sign_on_date ?? $a->planned_sign_on) }} <span class="text-muted d-block">{{ $a->signOnPort?->name }}</span></td>
                <td class="small">{{ fdate($a->sign_off_date ?? null) }} <span class="text-muted d-block">{{ $a->signOffPort?->name }}</span></td>
                <td class="small">{{ fdate($a->end_date) }}</td>
                <td>{{ badge('assignment_status', $a->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="empty-state py-3">{{ __('Belum ada penempatan.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
