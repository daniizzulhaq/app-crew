@extends('layouts.app')

@section('title', __('Crew').' '.$vessel->name)

@section('page-actions')
    <a href="{{ route('reports.vessel-crew', $vessel) }}" class="btn btn-light btn-sm" target="_blank"><i class="bi bi-file-pdf me-1"></i>{{ __('Crew List PDF') }}</a>
@endsection

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Crew List').': '.$vessel->name,
        'breadcrumbs' => ['Vessels' => null, 'Crew per Kapal' => route('vessels.crew.index'), $vessel->name => null],
    ])

    <div class="card mb-4">
        <div class="card-body small d-flex flex-wrap gap-4">
            <span><span class="text-muted">{{ __('IMO') }}</span> {{ $vessel->imo_number }}</span>
            <span><span class="text-muted">{{ __('Jenis') }}</span> {{ \App\Support\Options::translateValue($vessel->vesselType?->name) }}</span>
            <span><span class="text-muted">{{ __('Principal') }}</span> {{ $vessel->principal?->name }}</span>
            <span><span class="text-muted">{{ __('Bendera') }}</span> {{ $vessel->flag?->name ?? '—' }}</span>
            <span><span class="text-muted">{{ __('Posisi kosong') }}</span> <strong class="{{ $comparison->sum('vacant') ? 'text-danger' : '' }}">{{ $comparison->sum('vacant') }}</strong></span>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">{{ __('Crew Onboard vs Manning Scale') }}</div>
        @include('vessels.partials.manning-table', ['comparison' => $comparison])
    </div>

    <div class="card">
        <div class="card-header">{{ __('Riwayat Crew (Selesai)') }}</div>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Alasan') }}</th></tr></thead>
                <tbody>
                @forelse ($history as $a)
                    <tr>
                        <td><a href="{{ route('crew.crews.show', $a->crew_id) }}" class="text-decoration-none">{{ $a->crew->full_name }}</a></td>
                        <td>{{ $a->rank->code }}</td>
                        <td>{{ fdate($a->sign_on_date) }} <span class="text-muted small">{{ $a->signOnPort?->name }}</span></td>
                        <td>{{ fdate($a->sign_off_date) }} <span class="text-muted small">{{ $a->signOffPort?->name }}</span></td>
                        <td class="small">{{ \App\Support\Options::label('sign_off_reason', $a->sign_off_reason) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state py-3">{{ __('Belum ada riwayat.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($history->hasPages())<div class="card-footer bg-white">{{ $history->links() }}</div>@endif
    </div>
@endsection
