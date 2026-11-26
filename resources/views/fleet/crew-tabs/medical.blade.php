<div class="card-header">{{ __('Riwayat Medical Check-Up') }}</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Tgl Periksa') }}</th><th>{{ __('Klinik') }}</th><th>{{ __('No. Sertifikat') }}</th><th>{{ __('Hasil') }}</th><th>{{ __('Berlaku s/d') }}</th><th>{{ __('Catatan') }}</th></tr></thead>
        <tbody>
        @forelse ($items as $m)
            <tr>
                <td>{{ fdate($m->exam_date) }}</td>
                <td class="small">{{ $m->clinic?->name ?? '—' }}</td>
                <td class="small">{{ $m->certificate_number ?: '—' }}</td>
                <td>{{ badge('medical_result', $m->result) }}</td>
                <td>{{ expiry_badge($m->expiry_date) }}</td>
                <td class="small">{{ $m->notes }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state py-3">{{ __('Belum ada data medical.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
