<div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span>{{ __('Rencana Join (Diajukan / Disetujui)') }}</span>
    <form method="GET" class="d-flex gap-2 align-items-center">
        <input type="hidden" name="tab" value="planned-changes">
        <label class="small text-muted">{{ __('Status:') }}</label>
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">{{ __('Semua') }}</option>
            <option value="proposed" @selected(request('status') === 'proposed')>{{ __('Diajukan') }}</option>
            <option value="approved" @selected(request('status') === 'approved')>{{ __('Disetujui') }}</option>
        </select>
    </form>
</div>
<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Rencana Sign On') }}</th><th>{{ __('Rencana Sign Off') }}</th><th>{{ __('Menggantikan') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($planned as $a)
            <tr>
                <td class="small">{{ $a->assignment_no }}</td>
                <td>
                    <a href="{{ route('fleet.crew', [$vessel, $a->crew]) }}" class="text-decoration-none fw-medium">{{ $a->crew?->full_name }}</a>
                    @if (! empty($a->eligibility_snapshot) && ! ($a->eligibility_snapshot['eligible'] ?? true))
                        <i class="bi bi-exclamation-triangle text-warning ms-1" title="{{ collect($a->eligibility_snapshot['issues'] ?? [])->map(fn ($issue) => \App\Support\SystemText::translate($issue))->implode("\n") }}"></i>
                    @endif
                </td>
                <td>{{ $a->rank?->code }}</td>
                <td>{{ fdate($a->planned_sign_on) }} <span class="text-muted small d-block">{{ $a->signOnPort?->name }}</span></td>
                <td>{{ fdate($a->planned_sign_off) }}</td>
                <td class="small">{{ $a->reliefFor?->crew?->full_name ?? '—' }}</td>
                <td>{{ badge('assignment_status', $a->status) }}</td>
                <td class="text-end">
                    @can('assignments.view')
                        <a href="{{ route('services.assignments.show', $a) }}" class="btn btn-light btn-sm" title="{{ __('Buka penempatan') }}"><i class="bi bi-box-arrow-up-right"></i></a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="empty-state py-3">{{ __('Belum ada rencana join.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card-header border-top">{{ __('Perlu Diganti (kontrak berakhir ≤ 60 hari, belum ada pengganti)') }}</div>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Rank') }}</th><th>{{ __('Crew') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Akhir Kontrak') }}</th><th>{{ __('Sisa') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($dueRelief as $r)
            <tr>
                <td><strong>{{ $r['rank']?->code }}</strong></td>
                <td><a href="{{ route('fleet.crew', [$vessel, $r['crew']]) }}" class="text-decoration-none">{{ $r['crew']->full_name }}</a></td>
                <td>{{ fdate($r['assignment']->sign_on_date) }}</td>
                <td>{{ expiry_badge($r['contract']['end_date'], false) }}</td>
                <td class="{{ $r['contract']['days_left'] < 0 ? 'text-danger fw-semibold' : '' }}">
                    {{ $r['contract']['days_left'] < 0 ? __('lewat :days hr', ['days' => abs($r['contract']['days_left'])]) : __(':days hr lagi', ['days' => $r['contract']['days_left']]) }}
                </td>
                <td class="text-end text-nowrap">
                    @can('eligible-search.view')
                        <a href="{{ route('crew.eligible.index', ['rank_id' => $r['assignment']->rank_id, 'vessel_type_id' => $vessel->vessel_type_id, 'sign_on' => ($r['contract']['end_date']?->gt(today()) ? $r['contract']['end_date'] : today())->toDateString()]) }}" class="btn btn-light btn-sm"><i class="bi bi-search me-1"></i>{{ __('Cari Pengganti') }}</a>
                    @endcan
                    @can('assignments.create')
                        <a href="{{ route('services.assignments.create', ['vessel_id' => $vessel->id, 'rank_id' => $r['assignment']->rank_id, 'relief_for_id' => $r['assignment']->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i></a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state py-3">{{ __('Tidak ada crew yang perlu diganti dalam 60 hari.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
