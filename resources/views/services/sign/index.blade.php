@extends('layouts.app')

@php $o = \App\Support\Options::class; $canSign = auth()->user()->can('sign-on-off.create') || auth()->user()->can('sign-on-off.edit'); @endphp
@section('title', 'Sign On / Sign Off')

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Sign On / Sign Off', 'breadcrumbs' => ['Services' => null, 'Sign On / Sign Off' => null]])

    <div class="alert alert-info small"><i class="bi bi-shield-check me-1"></i>{{ __('Sebelum sign on, lengkapi kontrak dan verifikasi dokumen, sertifikat, serta medical di profil crew. Sistem memeriksa ulang kelayakan sampai akhir kontrak berdasarkan tanggal sign on aktual.') }}</div>

    <form method="GET" class="mb-3" style="max-width: 320px">
        <select name="vessel_id" aria-label="{{ __('Filter kapal') }}" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">{{ __('Semua kapal') }}</option>
            @foreach ($vessels as $id => $n)<option value="{{ $id }}" @selected(request('vessel_id') == $id)>{{ $n }}</option>@endforeach
        </select>
    </form>

    <div class="card mb-4">
        <div class="card-header">{{ __('Siap Sign On') }} <span class="text-muted fw-normal">{{ __('(penempatan Disetujui)') }}</span></div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Rencana') }}</th><th style="min-width: 420px">{{ __('Sign On') }}</th></tr></thead>
                <tbody>
                @forelse ($readyToSignOn as $a)
                    <tr>
                        <td><a href="{{ route('services.assignments.show', $a) }}" class="fw-medium text-decoration-none">{{ $a->crew->full_name }}</a><span class="d-block small text-muted">{{ $a->assignment_no }}</span></td>
                        <td>{{ $a->vessel->name }}</td>
                        <td>{{ $a->rank->code }}</td>
                        <td>{{ fdate($a->planned_sign_on) }}</td>
                        <td>
                            @if ($canSign)
                                <form method="POST" action="{{ route('services.sign.on', $a) }}" class="d-flex gap-2">
                                    @csrf
                                    <input type="date" name="sign_on_date" aria-label="{{ __('Tanggal sign on') }}" value="{{ ($a->planned_sign_on->lt(today()) ? $a->planned_sign_on : today())->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="form-control form-control-sm" style="max-width: 150px" required>
                                    <select name="sign_on_port_id" aria-label="{{ __('Pelabuhan sign on') }}" class="form-select form-select-sm" required>
                                        <option value="">{{ __('Pelabuhan…') }}</option>
                                        @foreach ($ports as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                                    </select>
                                    <button class="btn btn-sm btn-primary text-nowrap">{{ __('Sign On') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state py-3">{{ __('Tidak ada penempatan yang siap sign on.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">{{ __('Crew Onboard') }}</div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Akhir Kontrak') }}</th><th style="min-width: 520px">{{ __('Sign Off') }}</th></tr></thead>
                <tbody>
                @forelse ($onboard as $a)
                    <tr>
                        <td><a href="{{ route('services.assignments.show', $a) }}" class="fw-medium text-decoration-none">{{ $a->crew->full_name }}</a><span class="d-block small text-muted">{{ $a->assignment_no }}</span></td>
                        <td>{{ $a->vessel->name }}</td>
                        <td>{{ $a->rank->code }}</td>
                        <td>{{ fdate($a->sign_on_date) }}</td>
                        <td>{{ expiry_badge($a->end_date) }}</td>
                        <td>
                            @if ($canSign)
                                <form method="POST" action="{{ route('services.sign.off', $a) }}" class="d-flex gap-2" data-confirm="Sign off {{ $a->crew->full_name }}?">
                                    @csrf
                                    <input type="date" name="sign_off_date" aria-label="{{ __('Tanggal sign off') }}" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="form-control form-control-sm" style="max-width: 150px" required>
                                    <select name="sign_off_port_id" aria-label="{{ __('Pelabuhan sign off') }}" class="form-select form-select-sm" required>
                                        <option value="">{{ __('Pelabuhan…') }}</option>
                                        @foreach ($ports as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                                    </select>
                                    <select name="sign_off_reason" aria-label="{{ __('Alasan sign off') }}" class="form-select form-select-sm" required>
                                        @foreach ($o::get('sign_off_reason') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary text-nowrap">{{ __('Sign Off') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state py-3">{{ __('Tidak ada crew onboard.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">{{ __('Sign Off Terakhir') }}</div>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Pelabuhan') }}</th><th>{{ __('Alasan') }}</th></tr></thead>
                <tbody>
                @forelse ($recent as $a)
                    <tr>
                        <td>{{ $a->crew->full_name }}</td><td>{{ $a->vessel->name }}</td><td>{{ $a->rank->code }}</td>
                        <td>{{ fdate($a->sign_off_date) }}</td><td>{{ $a->signOffPort?->name }}</td><td>{{ $o::label('sign_off_reason', $a->sign_off_reason) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted small text-center py-3">{{ __('Belum ada.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
