@extends('layouts.app')

@section('title', 'Training Participants')

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Peserta Training'), 'breadcrumbs' => ['Training' => null, 'Participants' => null]])

    @can('training-participants.create')
        @if ($schedules->isNotEmpty())
            <div class="card mb-4">
                <div class="card-body d-flex flex-wrap gap-2 align-items-center small">
                    <span class="text-muted">{{ __('Daftarkan peserta lewat jadwal:') }}</span>
                    @foreach ($schedules as $id => $label)
                        <a href="{{ route('training.schedules.show', $id) }}" class="btn btn-sm btn-light">{{ __($label) }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    @endcan

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari crew…') }}"></div>
                <div class="col-md-3">
                    <select name="result" class="form-select form-select-sm">
                        <option value="">{{ __('Semua hasil') }}</option>
                        @foreach (\App\Support\Options::get('training_result') as $k => $v)<option value="{{ $k }}" @selected(request('result') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Training') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Nilai') }}</th><th>{{ __('Hasil') }}</th><th>{{ __('Sertifikat') }}</th></tr></thead>
                <tbody>
                @forelse ($items as $p)
                    <tr>
                        <td><a href="{{ route('crew.crews.show', [$p->crew_id, 'tab' => 'trainings']) }}" class="text-decoration-none">{{ $p->crew->full_name }}</a><span class="d-block small text-muted">{{ $p->crew->rank?->code }}</span></td>
                        <td><a href="{{ route('training.schedules.show', $p->training_schedule_id) }}" class="text-decoration-none">{{ $p->schedule->course->name }}</a></td>
                        <td class="small">{{ fdate($p->schedule->start_date) }} – {{ fdate($p->schedule->end_date) }}</td>
                        <td>{{ $p->score ?? '—' }}</td>
                        <td>{{ badge('training_result', $p->result) }}</td>
                        <td class="small">{{ $p->crewCertificate?->number ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state">{{ __('Belum ada peserta.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
