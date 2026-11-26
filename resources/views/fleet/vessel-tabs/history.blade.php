<div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span>{{ __('Riwayat Crew (Selesai)') }}</span>
    <form method="GET" class="d-flex gap-2">
        <input type="hidden" name="tab" value="history">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari nama crew...') }}">
    </form>
</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Durasi') }}</th><th>{{ __('Alasan') }}</th></tr></thead>
        <tbody>
        @forelse ($history as $a)
            <tr>
                <td><a href="{{ route('fleet.crew', [$vessel, $a->crew_id]) }}" class="text-decoration-none">{{ $a->crew?->full_name }}</a></td>
                <td>{{ $a->rank?->code }}</td>
                <td>{{ fdate($a->sign_on_date) }} <span class="text-muted small d-block">{{ $a->signOnPort?->name }}</span></td>
                <td>{{ fdate($a->sign_off_date) }} <span class="text-muted small d-block">{{ $a->signOffPort?->name }}</span></td>
                <td class="small">{{ $a->sign_on_date && $a->sign_off_date ? \App\Models\SeaServiceRecord::formatDuration($a->sign_on_date->diffInDays($a->sign_off_date)) : '—' }}</td>
                <td class="small">{{ \App\Support\Options::label('sign_off_reason', $a->sign_off_reason) }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state py-3">{{ __('Belum ada riwayat.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($history->hasPages())<div class="card-footer bg-white">{{ $history->links() }}</div>@endif
