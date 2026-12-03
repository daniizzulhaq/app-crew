@extends('layouts.app')

@section('title', $vessel->name)

@section('page-actions')
    @can('manning-scales.edit')
        <a href="{{ route('vessels.manning-scales.edit', $vessel) }}" class="btn btn-light btn-sm"><i class="bi bi-people me-1"></i>{{ __('Manning Scale') }}</a>
    @endcan
    @can('assignments.create')
        <a href="{{ route('services.assignments.create', ['vessel_id' => $vessel->id]) }}" class="btn btn-light btn-sm"><i class="bi bi-person-plus me-1"></i>{{ __('Penempatan Baru') }}</a>
    @endcan
    @can('vessels.edit')
        <a href="{{ route('vessels.vessels.edit', $vessel) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => $vessel->name, 'breadcrumbs' => ['Vessels' => null, 'Vessel List' => route('vessels.vessels.index'), $vessel->name => null]])

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between">{{ __('Data Kapal') }} {{ badge('vessel_status', $vessel->status) }}</div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted fw-normal">{{ __('IMO') }}</dt><dd class="col-7">{{ $vessel->imo_number }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Call Sign') }}</dt><dd class="col-7">{{ $vessel->call_sign ?: '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Jenis Kapal') }}</dt><dd class="col-7">{{ \App\Support\Options::translateValue($vessel->vesselType?->name) }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Principal') }}</dt><dd class="col-7">{{ $vessel->principal?->name }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Bendera') }}</dt><dd class="col-7">{{ $vessel->flag?->name ?? '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('GT / DWT') }}</dt><dd class="col-7">{{ $vessel->gt ? number_format($vessel->gt) : '—' }} / {{ $vessel->dwt ? number_format($vessel->dwt) : '—' }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Tahun Buat') }}</dt><dd class="col-7">{{ $vessel->year_built ?? '—' }}</dd>
                        @if ($vessel->notes)<dt class="col-5 text-muted fw-normal">{{ __('Catatan') }}</dt><dd class="col-7 mb-0">{{ $vessel->notes }}</dd>@endif
                    </dl>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">{{ __('Rencana Join (Diajukan/Disetujui)') }}</div>
                <ul class="list-group list-group-flush small">
                    @forelse ($upcoming as $a)
                        <li class="list-group-item d-flex justify-content-between">
                            <span><a href="{{ route('services.assignments.show', $a) }}" class="text-decoration-none">{{ $a->crew->full_name }}</a> <span class="text-muted">· {{ $a->rank->code }}</span></span>
                            <span>{{ fdate($a->planned_sign_on) }} {{ badge('assignment_status', $a->status) }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">{{ __('Tidak ada.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Crew Onboard vs Manning Scale') }}</div>
                @include('vessels.partials.manning-table', ['comparison' => $comparison])
            </div>

            <div class="card mt-4">
                <div class="card-header">{{ __('Riwayat Crew') }}</div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($history as $a)
                            <tr>
                                <td><a href="{{ route('crew.crews.show', $a->crew_id) }}" class="text-decoration-none">{{ $a->crew->full_name }}</a></td>
                                <td>{{ $a->rank->code }}</td>
                                <td>{{ fdate($a->sign_on_date) }} <span class="text-muted small">{{ $a->signOnPort?->name }}</span></td>
                                <td>{{ fdate($a->sign_off_date) }} <span class="text-muted small">{{ $a->signOffPort?->name }}</span></td>
                                <td>{{ badge('assignment_status', $a->status) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty-state py-3">{{ __('Belum ada riwayat.') }}</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($history->hasPages())<div class="card-footer bg-white">{{ $history->links() }}</div>@endif
            </div>
        </div>
    </div>
@endsection
