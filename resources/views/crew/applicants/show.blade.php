@extends('layouts.app')

@php $o = \App\Support\Options::class; @endphp
@section('title', $applicant->full_name)

@section('page-actions')
    @can('applicants.edit')
        <a href="{{ route('crew.applicants.edit', $applicant) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah') }}</a>
        @if ($applicant->canConvert())
            <form method="POST" action="{{ route('crew.applicants.convert', $applicant) }}" class="d-inline" data-confirm="Konversi {{ $applicant->full_name }} menjadi crew?">
                @csrf
                <button class="btn btn-success btn-sm"><i class="bi bi-person-check me-1"></i>{{ __('Jadikan Crew') }}</button>
            </form>
        @endif
    @endcan
    @can('applicants.delete')
        @unless ($applicant->crew_id)
            <form method="POST" action="{{ route('crew.applicants.destroy', $applicant) }}" class="d-inline" data-confirm="{{ __('Hapus data pelamar ini?') }}">
                @csrf @method('DELETE')
                <button class="btn btn-light btn-sm text-danger"><i class="bi bi-trash"></i></button>
            </form>
        @endunless
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => $applicant->full_name, 'breadcrumbs' => ['Crew' => null, 'Applicants' => route('crew.applicants.index'), 'Detail' => null]])

    {{-- Alur status --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-2">
                @foreach (['new', 'selection', 'interview', 'accepted'] as $i => $step)
                    @php
                        $order = array_flip(['new', 'selection', 'interview', 'accepted']);
                        $done = $applicant->status !== 'rejected' && ($order[$applicant->status] ?? -1) >= $i;
                    @endphp
                    <span class="d-inline-flex align-items-center gap-1 {{ $done ? 'fw-semibold text-primary' : 'text-muted' }}">
                        <i class="bi {{ $done ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>{{ $o::label('applicant_status', $step) }}
                    </span>
                    @if (! $loop->last)<i class="bi bi-chevron-right text-muted small"></i>@endif
                @endforeach
                @if ($applicant->status === 'rejected')<span class="ms-2">{{ badge('applicant_status', 'rejected') }}</span>@endif
            </div>

            @can('applicants.edit')
                @php $next = \App\Models\Applicant::FLOW[$applicant->status] ?? []; @endphp
                @if ($next)
                    <hr>
                    <form method="POST" action="{{ route('crew.applicants.status', $applicant) }}" class="row g-2 align-items-end">
                        @csrf @method('PATCH')
                        <div class="col-md-3">
                            <label class="form-label small">{{ __('Ubah status ke') }}</label>
                            <select name="status" class="form-select form-select-sm" required>
                                @foreach ($next as $s)<option value="{{ $s }}">{{ $o::label('applicant_status', $s) }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">{{ __('Jadwal interview (opsional)') }}</label>
                            <input type="datetime-local" name="interview_at" class="form-control form-control-sm" value="{{ $applicant->interview_at?->format('Y-m-d\TH:i') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">{{ __('Catatan') }}</label>
                            <input type="text" name="notes" class="form-control form-control-sm" value="{{ $applicant->notes }}">
                        </div>
                        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">{{ __('Simpan Status') }}</button></div>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <ul class="nav nav-tabs crew-tabs mb-3 flex-nowrap overflow-auto">
        @foreach (['profile' => __('Profil'), 'documents' => __('Dokumen'), 'certificates' => __('Sertifikat')] as $key => $label)
            <li class="nav-item">
                <a class="nav-link text-nowrap {{ $tab === $key ? 'active' : '' }}" href="{{ route('crew.applicants.show', [$applicant, 'tab' => $key]) }}">
                    {{ $label }} @if ($key !== 'profile')<span class="badge text-bg-light ms-1">{{ $applicant->{$key.'_count'} }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>

    @if ($tab !== 'profile')
        @include('crew.applicants.records.index', ['type' => $tab])
    @else
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Data Pelamar') }}</div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('No. Identitas') }}</dt><dd class="col-sm-8"><span class="fw-semibold">{{ $applicant->crew_no ?? '—' }}</span></dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Rank dilamar') }}</dt><dd class="col-sm-8">{{ $applicant->appliedRank?->name }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Tempat, Tgl Lahir') }}</dt><dd class="col-sm-8">{{ $applicant->birth_place ?: '—' }}, {{ fdate($applicant->birth_date) }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Kewarganegaraan') }}</dt><dd class="col-sm-8">{{ \App\Support\Options::translateValue($applicant->nationality?->nationality ?? '—') }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Email / Telepon') }}</dt><dd class="col-sm-8">{{ $applicant->email ?: '—' }} · {{ $applicant->phone ?: '—' }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Alamat') }}</dt><dd class="col-sm-8">{{ $applicant->address ?: '—' }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Tanggal melamar') }}</dt><dd class="col-sm-8">{{ fdate($applicant->applied_at) }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Interview') }}</dt><dd class="col-sm-8">{{ $applicant->interview_at?->translatedFormat('d M Y H:i') ?? '—' }}</dd>
                        @if ($applicant->experience_summary)
                            <dt class="col-sm-4 text-muted fw-normal">{{ __('applicant_experience.legacy') }}</dt><dd class="col-sm-8" style="white-space: pre-line">{{ $applicant->experience_summary }}</dd>
                        @endif
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Catatan') }}</dt><dd class="col-sm-8 mb-0">{{ $applicant->notes ?: '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">{{ __('CV') }}</div>
                <div class="card-body">
                    @if ($applicant->cv_url)
                        <a href="{{ $applicant->cv_url }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-download me-1"></i>{{ __('Unduh CV') }}</a>
                    @else
                        <span class="text-muted small">{{ __('CV belum diunggah.') }}</span>
                    @endif
                </div>
            </div>
            @if ($applicant->crew)
                <div class="card mt-3">
                    <div class="card-body small">
                        <i class="bi bi-check-circle text-success me-1"></i>{{ __('Sudah menjadi crew:') }}
                        <a href="{{ route('crew.crews.show', $applicant->crew) }}">{{ $applicant->crew->crew_no }} – {{ $applicant->crew->full_name }}</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
    @include('crew.applicants._experience-table')
    @endif
@endsection
