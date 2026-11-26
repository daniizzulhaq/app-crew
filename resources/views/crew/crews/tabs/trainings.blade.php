<div class="card">
    <div class="card-header">{{ __('Riwayat Training') }}</div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Training') }}</th><th>{{ __('Penyelenggara') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Lokasi') }}</th><th>{{ __('Nilai') }}</th><th>{{ __('Hasil') }}</th><th>{{ __('Sertifikat') }}</th></tr></thead>
            <tbody>
            @forelse ($items as $p)
                <tr>
                    <td class="fw-medium">{{ $p->schedule->course->name }}</td>
                    <td>{{ $p->schedule->course->provider?->name ?? '—' }}</td>
                    <td class="small">{{ fdate($p->schedule->start_date) }} – {{ fdate($p->schedule->end_date) }}</td>
                    <td>{{ $p->schedule->location }}</td>
                    <td>{{ $p->score ?? '—' }}</td>
                    <td>{{ badge('training_result', $p->result) }}</td>
                    <td class="small">{{ $p->crewCertificate?->number ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state">{{ __('Belum pernah mengikuti training.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
