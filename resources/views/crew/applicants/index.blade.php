@extends('layouts.app')

@section('title', 'Applicants')

@section('page-actions')
    @can('applicants.create')
        <a href="{{ route('crew.applicants.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Pelamar') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Applicants (Pelamar)'), 'breadcrumbs' => ['Crew' => null, 'Applicants' => null]])

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('crew.applicants.index', request()->except(['status', 'page'])) }}" class="btn btn-sm {{ request('status') ? 'btn-light' : 'btn-dark' }}">{{ __('Semua') }} <span class="opacity-75">{{ $statusCounts->sum() }}</span></a>
        @foreach (\App\Support\Options::get('applicant_status') as $k => $label)
            <a href="{{ route('crew.applicants.index', array_merge(request()->except('page'), ['status' => $k])) }}" class="btn btn-sm {{ request('status') === $k ? 'btn-dark' : 'btn-light' }}">
                {{ __($label) }} <span class="opacity-75">{{ $statusCounts[$k] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" class="filter-bar">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('No. identitas, nama, email, telepon…') }}"></div>
                <div class="col-md-3">
                    <select name="rank_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua rank') }}</option>
                        @foreach ($ranks as $id => $name)<option value="{{ $id }}" @selected(request('rank_id') == $id)>{{ \App\Support\Options::translateValue($name) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Nama') }}</th><th>{{ __('Rank Dilamar') }}</th><th>{{ __('Kontak') }}</th><th>{{ __('Tgl Melamar') }}</th><th>{{ __('Interview') }}</th><th>{{ __('CV') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($applicants as $a)
                    <tr>
                        <td><a href="{{ route('crew.applicants.show', $a) }}" class="fw-medium text-decoration-none">{{ $a->full_name }}</a>
                            <span class="small text-muted d-block">{{ $a->crew_no }}@if ($a->crew) · {{ __('sudah jadi kru') }}@endif</span></td>
                        <td>{{ $a->appliedRank?->name }}</td>
                        <td class="small">{{ $a->phone }}<span class="d-block text-muted">{{ $a->email }}</span></td>
                        <td>{{ fdate($a->applied_at) }}</td>
                        <td class="small">{{ $a->interview_at ? $a->interview_at->translatedFormat('d M Y H:i') : '—' }}</td>
                        <td>@if ($a->cv_url)<a href="{{ $a->cv_url }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-text"></i></a>@else — @endif</td>
                        <td>{{ badge('applicant_status', $a->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-person-plus"></i>{{ __('Belum ada pelamar.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($applicants->hasPages())<div class="card-footer bg-white">{{ $applicants->links() }}</div>@endif
    </div>
@endsection
