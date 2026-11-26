@extends('layouts.app')

@section('title', $crew->full_name)

@section('page-actions')
    <a href="{{ route('reports.crew-profile', $crew) }}" class="btn btn-light btn-sm" target="_blank"><i class="bi bi-file-pdf me-1"></i>{{ __('CV PDF') }}</a>
    @can('assignments.create')
        @if ($crew->status === 'standby' && ! $crew->activeAssignment)
            <a href="{{ route('services.assignments.create', ['crew_id' => $crew->id]) }}" class="btn btn-light btn-sm"><i class="bi bi-briefcase me-1"></i>{{ __('Buat Penempatan') }}</a>
        @endif
    @endcan
    @can('crews.edit')
        <a href="{{ route('crew.crews.edit', $crew) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah Profil') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => $crew->full_name, 'breadcrumbs' => ['Crew' => null, 'Crew List' => route('crew.crews.index'), $crew->crew_no => null]])

    {{-- Ringkasan --}}
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            @if ($crew->photo_url)
                <img src="{{ $crew->photo_url }}" class="rounded-circle" width="56" height="56" style="object-fit:cover" alt="">
            @else
                <span class="avatar" style="width:56px;height:56px;font-size:1.1rem">{{ $crew->initials }}</span>
            @endif
            <div class="me-auto">
                <div class="fw-semibold">{{ $crew->full_name }} {{ badge('crew_status', $crew->status) }}</div>
                <div class="text-muted small">{{ $crew->crew_no }} · {{ $crew->rank?->name ?? __('Tanpa rank') }} · {{ $crew->rank?->department_label }}</div>
            </div>
            @if ($crew->activeAssignment)
                <div class="small text-md-end">
                    <span class="text-muted">{{ __('Penempatan aktif') }}</span><br>
                    <a href="{{ route('services.assignments.show', $crew->activeAssignment) }}" class="text-decoration-none fw-medium">{{ $crew->activeAssignment->vessel->name }}</a>
                    {{ badge('assignment_status', $crew->activeAssignment->status) }}
                </div>
            @endif
        </div>
        @if ($crew->activeBlacklist)
            <div class="alert alert-danger rounded-0 rounded-bottom mb-0 small">
                <i class="bi bi-slash-circle me-1"></i><strong>{{ __('Blacklist sejak') }} {{ fdate($crew->activeBlacklist->blacklisted_at) }}:</strong> {{ $crew->activeBlacklist->reason }}
            </div>
        @endif
    </div>

    {{-- Tab --}}
    <ul class="nav nav-tabs crew-tabs mb-3 flex-nowrap overflow-auto">
        @foreach ($tabs as $key => $label)
            <li class="nav-item">
                <a class="nav-link text-nowrap {{ $tab === $key ? 'active' : '' }}" href="{{ route('crew.crews.show', [$crew, 'tab' => $key]) }}">{{ __($label) }}</a>
            </li>
        @endforeach
    </ul>

    @include('crew.crews.tabs.'.$tab)
@endsection
