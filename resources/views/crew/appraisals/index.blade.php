@extends('layouts.app')

@section('title', 'Appraisal')

@section('page-actions')
    @can('appraisals.create')
        <a href="{{ route('crew.appraisals.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Penilaian') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Appraisal (Penilaian)'), 'breadcrumbs' => ['Crew' => null, 'Appraisal' => null]])

    @if ($pending->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header">{{ __('Kontrak selesai yang belum dinilai') }}</div>
            <ul class="list-group list-group-flush small">
                @foreach ($pending as $a)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $a->crew->full_name }} · {{ $a->rank->code }} · {{ $a->vessel->name }} <span class="text-muted">{{ __('· sign off') }} {{ fdate($a->sign_off_date) }}</span></span>
                        @can('appraisals.create')<a href="{{ route('crew.appraisals.create', ['assignment_id' => $a->id]) }}" class="btn btn-sm btn-light">{{ __('Nilai') }}</a>@endcan
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari crew…') }}"></div>
                <div class="col-md-3">
                    <select name="rehire" class="form-select form-select-sm">
                        <option value="">{{ __('Semua rekomendasi') }}</option>
                        <option value="1" @selected(request('rehire') === '1')>{{ __('Rehire: Ya') }}</option>
                        <option value="0" @selected(request('rehire') === '0')>{{ __('Rehire: Tidak') }}</option>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Tanggal') }}</th><th>{{ __('Crew') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Penilai') }}</th><th class="text-center">{{ __('Skor') }}</th><th>{{ __('Rehire') }}</th></tr></thead>
                <tbody>
                @forelse ($items as $ap)
                    <tr>
                        <td><a href="{{ route('crew.appraisals.show', $ap) }}" class="text-decoration-none">{{ fdate($ap->appraisal_date) }}</a></td>
                        <td>{{ $ap->crew->full_name }} <span class="small text-muted d-block">{{ $ap->crew->rank?->code }}</span></td>
                        <td>{{ $ap->assignment?->vessel?->name ?? '—' }}</td>
                        <td>{{ $ap->appraiser_name }} <span class="small text-muted d-block">{{ \App\Support\Options::label('appraiser_rank', $ap->appraiser_rank) }}</span></td>
                        <td class="text-center fw-medium">{{ $ap->average_score }} <span class="d-block small text-muted fw-normal">{{ $ap->score_label }}</span></td>
                        <td>@if ($ap->rehire_recommended)<span class="badge text-bg-success">{{ __('Ya') }}</span>@else<span class="badge text-bg-danger">{{ __('Tidak') }}</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-star"></i>{{ __('Belum ada penilaian.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
