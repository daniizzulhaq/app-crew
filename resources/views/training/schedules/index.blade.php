@extends('layouts.app')

@section('title', 'Training Schedules')

@section('page-actions')
    @can('training-schedules.create')<a href="{{ route('training.schedules.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Jadwal Baru') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Jadwal Training'), 'breadcrumbs' => ['Training' => null, 'Schedules' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4">
                    <select name="course_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua training') }}</option>
                        @foreach ($courses as $id => $n)<option value="{{ $id }}" @selected(request('course_id') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('Semua status') }}</option>
                        @foreach (\App\Support\Options::get('training_status') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Training') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Lokasi') }}</th><th class="text-center">{{ __('Peserta / Kuota') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($items as $s)
                    <tr>
                        <td><a href="{{ route('training.schedules.show', $s) }}" class="fw-medium text-decoration-none">{{ $s->course->name }}</a><span class="d-block small text-muted">{{ $s->course->provider?->name }}</span></td>
                        <td>{{ fdate($s->start_date) }} – {{ fdate($s->end_date) }}</td>
                        <td>{{ $s->location }}</td>
                        <td class="text-center">{{ $s->participants_count }} / {{ $s->quota }}</td>
                        <td>{{ badge('training_status', $s->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="bi bi-calendar3"></i>{{ __('Belum ada jadwal.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
