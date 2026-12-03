@extends('layouts.app')

@section('title', $crew->full_name.' · '.$vessel->name)

@include('fleet.partials.styles')

@section('page-actions')
    <select class="form-select form-select-sm" style="width:auto" onchange="if (this.value) location.href = this.value" aria-label="{{ __('Pindah crew') }}">
        @foreach ($crewmates as $m)
            <option value="{{ route('fleet.crew', [$vessel, $m->crew_id, 'tab' => $tab]) }}" @selected($m->crew_id === $crew->id)>{{ $m->rank->code }} · {{ $m->crew->full_name }}</option>
        @endforeach
        @unless ($crewmates->contains('crew_id', $crew->id))
            <option selected>{{ $crew->full_name }}</option>
        @endunless
    </select>
    <a href="{{ route('reports.crew-profile', $crew) }}" class="btn btn-light btn-sm" target="_blank"><i class="bi bi-file-pdf me-1"></i>{{ __('CV PDF') }}</a>
    @can('crews.view')
        <a href="{{ route('crew.crews.show', $crew) }}" class="btn btn-light btn-sm"><i class="bi bi-person-lines-fill me-1"></i>{{ __('Profil Lengkap') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', [
        'title' => strtoupper($crew->full_name),
        'breadcrumbs' => ['Fleet' => route('fleet.index'), $vessel->name => route('fleet.vessel', $vessel), $crew->full_name => null],
    ])

    @if ($crew->activeBlacklist)
        <div class="alert alert-danger small"><i class="bi bi-slash-circle me-1"></i><strong>{{ __('Blacklist sejak') }} {{ fdate($crew->activeBlacklist->blacklisted_at) }}:</strong> {{ $crew->activeBlacklist->reason }}</div>
    @endif

    {{-- Header info crew --}}
    <div class="card mb-3">
        <div class="row g-0">
            <div class="col-lg-10">
                @php
                    $emp = $stats['employment'];
                    $empText = $emp ? trim(($emp->y ? __(':n Tahun', ['n' => $emp->y]).' ' : '').($emp->m ? __(':n Bulan', ['n' => $emp->m]) : '')) ?: __(':n Hari', ['n' => $emp->d]) : '—';
                    $next = $crew->activeAssignment;
                @endphp
                <div class="table-responsive">
                    <table class="table table-bordered crew-info mb-0">
                        <tr>
                            <td class="k">{{ __('Nama Lengkap') }}</td><td class="v">{{ $crew->full_name }}</td>
                            <td class="k">{{ __('Crew ID') }}</td><td class="v">{{ $crew->crew_no }}</td>
                            <td class="k">{{ __('Rank') }}</td><td class="v fw-semibold">{{ \App\Support\Options::translateValue($assignment->rank?->name) }} ({{ $assignment->rank?->code }})</td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('Status') }}</td><td class="v">{{ badge('crew_status', $crew->status) }}</td>
                            <td class="k">{{ __('Tgl Lahir') }}</td><td class="v">{{ fdate($crew->birth_date) }} @if ($crew->age)<span class="text-muted">({{ __(':n th', ['n' => $crew->age]) }})</span>@endif</td>
                            <td class="k">{{ __('Tempat Lahir') }}</td><td class="v">{{ $crew->birth_place ?: '—' }}</td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('Kebangsaan') }}</td><td class="v">{{ \App\Support\Options::translateValue($crew->nationality?->nationality ?: $crew->nationality?->name ?? '—') }}</td>
                            <td class="k">{{ __('Kapal') }}</td><td class="v fw-semibold">{{ $vessel->name }}</td>
                            <td class="k">{{ __('Status Penempatan') }}</td><td class="v">{{ badge('assignment_status', $assignment->status) }}</td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('Sign On') }}</td><td class="v">{{ fdate($assignment->sign_on_date ?? $assignment->planned_sign_on) }} <span class="text-muted small">{{ $assignment->signOnPort?->name }}</span></td>
                            <td class="k">{{ __('Akhir Kontrak') }}</td><td class="v">{{ expiry_badge($contract['end_date']) }}</td>
                            <td class="k">{{ __('Lama Onboard') }}</td><td class="v">{{ $assignment->status === 'onboard' ? __(':n bulan', ['n' => $contract['months_onboard']]) : '—' }}</td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('Masa Kerja') }}</td><td class="v">{{ $empText }}</td>
                            <td class="k">{{ __('Jenis Kapal') }}</td><td class="v">{{ \App\Support\Options::translateValue($vessel->vesselType?->name) }}</td>
                            <td class="k">{{ __('Crew Operator') }}</td><td class="v">{{ $vessel->pics->where('role', 'crew_operator')->sortByDesc('is_primary')->first()?->user?->name ?? '—' }}
                                <span class="d-block text-muted small">{{ __('Fleet:') }} {{ $vessel->fleet?->name ?? '—' }} {{ __('· FM') }} {{ $vessel->fleet?->manager?->name ?? '—' }}</span></td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('Passport') }}</td><td class="v">{{ $passport?->number ?? '—' }}</td>
                            <td class="k">{{ __('Terbit') }}</td><td class="v">{{ fdate($passport?->issue_date) }}</td>
                            <td class="k">{{ __('Berlaku s/d') }}</td><td class="v">{{ $passport ? expiry_badge($passport->expiry_date) : '—' }}</td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('Seaman Book') }}</td><td class="v">{{ $seamanBook?->number ?? '—' }}</td>
                            <td class="k">{{ __('Terbit') }}</td><td class="v">{{ fdate($seamanBook?->issue_date) }}</td>
                            <td class="k">{{ __('Berlaku s/d') }}</td><td class="v">{{ $seamanBook ? expiry_badge($seamanBook->expiry_date) : '—' }}</td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('Telepon') }}</td><td class="v">{{ $crew->phone ?: '—' }}</td>
                            <td class="k">{{ __('Email') }}</td><td class="v">{{ $crew->email ?: '—' }}</td>
                            <td class="k">{{ __('Medical') }}</td><td class="v">
                                @if ($crew->latestMedical) {{ badge('medical_result', $crew->latestMedical->result) }} {{ expiry_badge($crew->latestMedical->expiry_date) }} @else — @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="col-lg-2 p-3 d-flex flex-column align-items-center justify-content-center border-start">
                @if ($crew->photo_url)
                    <img src="{{ $crew->photo_url }}" class="crew-photo" alt="{{ $crew->full_name }}">
                @else
                    <div class="crew-photo-ph">{{ $crew->initials }}</div>
                @endif
                <div class="mt-2">@include('fleet.partials.crew-status', ['c' => $compliance])</div>
            </div>
        </div>
    </div>

    {{-- Statistik singkat --}}
    <div class="row g-3 mb-3">
        @foreach ([
            [__('Masa Layar'), \App\Models\SeaServiceRecord::formatDuration($stats['sea_days']), 'bi-compass'],
            [__('Kontrak Selesai'), $stats['contracts'], 'bi-file-earmark-check'],
            [__('Training Lulus'), $stats['trainings'].' / '.$trainings->count(), 'bi-mortarboard'],
            [__('Rata-rata Penilaian'), $stats['avg_score'] ?: '—', 'bi-star'],
        ] as [$l, $v, $i])
            <div class="col-6 col-md-3"><div class="fleet-kpi"><div class="kpi-label"><i class="bi {{ $i }} me-1"></i>{{ $l }}</div><div class="kpi-value" style="font-size:1.15rem">{{ $v }}</div></div></div>
        @endforeach
    </div>

    <ul class="nav fleet-tabs">
        @foreach ($tabs as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('fleet.crew', [$vessel, $crew, 'tab' => $key]) }}">
                    {{ __($label) }}
                    @if ($key === 'requirements' && $compliance['problems'])<span class="badge bg-danger ms-1">{{ $compliance['problems'] }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
    <div class="card rounded-top-0">
        @include('fleet.crew-tabs.'.$tab)
    </div>
@endsection
