<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Penempatan & Kontrak') }}</span>
        @can('assignments.create')
            @if ($crew->status === 'standby' && ! $crew->activeAssignment)
                <a href="{{ route('services.assignments.create', ['crew_id' => $crew->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Buat Penempatan') }}</a>
            @endif
        @endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Rencana') }}</th><th>{{ __('Aktual') }}</th><th>{{ __('Kontrak') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>
            @forelse ($items as $a)
                <tr>
                    <td><a href="{{ route('services.assignments.show', $a) }}" class="text-decoration-none fw-medium">{{ $a->assignment_no }}</a></td>
                    <td>{{ $a->vessel->name }}</td>
                    <td>{{ $a->rank->code }}</td>
                    <td class="small">{{ fdate($a->planned_sign_on) }} – {{ fdate($a->planned_sign_off) }}</td>
                    <td class="small">
                        @if ($a->sign_on_date)
                            {{ fdate($a->sign_on_date) }} <span class="text-muted">{{ $a->signOnPort?->name }}</span> –
                            {{ $a->sign_off_date ? fdate($a->sign_off_date) : 'sekarang' }} <span class="text-muted">{{ $a->signOffPort?->name }}</span>
                        @else — @endif
                    </td>
                    <td class="small">
                        @if ($a->contract)
                            {{ $a->contract->contract_no }}<br>
                            <span class="text-muted">{{ $a->contract->duration_months }} {{ __('bln ·') }} {{ money($a->contract->total_wage, $a->contract->currency->code) }}{{ __('/bln') }}</span>
                        @else <span class="text-muted">{{ __('Belum ada') }}</span> @endif
                    </td>
                    <td>{{ badge('assignment_status', $a->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state">{{ __('Belum ada penempatan.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
