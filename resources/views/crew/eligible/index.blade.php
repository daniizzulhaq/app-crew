@extends('layouts.app')

@section('title', 'Search Eligible Crew')

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Search Eligible Crew', 'breadcrumbs' => ['Crew' => null, 'Search Eligible Crew' => null]])

    <form method="GET" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                @include('partials.field', ['name' => 'rank_id', 'label' => 'Rank', 'type' => 'select', 'options' => $ranks, 'value' => request('rank_id'), 'required' => true, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'vessel_type_id', 'label' => __('Jenis Kapal'), 'type' => 'select', 'options' => $vesselTypes, 'value' => request('vessel_type_id'), 'required' => true, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'sign_on', 'label' => __('Rencana Sign On'), 'type' => 'date', 'value' => request('sign_on', today()->addDays(14)->toDateString()), 'required' => true, 'col' => 'col-md-2'])
                @include('partials.field', ['name' => 'duration', 'label' => __('Durasi (bulan)'), 'type' => 'number', 'value' => request('duration', 9), 'required' => true, 'col' => 'col-md-2'])
                <div class="col-md-2">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="any_rank" value="1" id="anyRank" @checked(request('any_rank'))>
                        <label class="form-check-label small" for="anyRank">{{ __('Termasuk rank lain') }}</label>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>{{ __('Cari') }}</button>
                </div>
            </div>
        </div>
    </form>

    @if ($searched)
        @if ($required->isNotEmpty())
            <div class="small text-muted mb-3">
                <strong>{{ __('Sertifikat wajib:') }}</strong> {{ $required->pluck('code')->implode(', ') }} {{ __('· berlaku sampai') }} {{ fdate(\Carbon\Carbon::parse(request('sign_on'))->addMonths((int) request('duration'))) }}
            </div>
        @else
            <div class="alert alert-warning small">{{ __('Certificate Matrix untuk rank & jenis kapal ini belum diatur — hanya dokumen, medical dan status yang diperiksa.') }}</div>
        @endif

        <div class="card mb-4">
            <div class="card-header text-success"><i class="bi bi-check-circle me-1"></i>{{ __('Lolos Cek Kelayakan (') }}{{ $eligible->count() }})</div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Usia') }}</th><th>{{ __('Masa Layar') }}</th><th>{{ __('Medical s/d') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($eligible as $row)
                        @php $c = $row['crew']; $med = $c->medicals->sortByDesc('exam_date')->first(); @endphp
                        <tr>
                            <td><a href="{{ route('crew.crews.show', $c) }}" class="fw-medium text-decoration-none">{{ $c->full_name }}</a><span class="d-block small text-muted">{{ $c->crew_no }}</span></td>
                            <td>{{ $c->rank?->code }}</td>
                            <td>{{ $c->age }}</td>
                            <td class="small">{{ \App\Models\SeaServiceRecord::formatDuration($c->seaServices->sum(fn ($s) => $s->days)) }}</td>
                            <td>{{ expiry_badge($med?->expiry_date) }}</td>
                            <td class="text-end">
                                @can('assignments.create')
                                    <a href="{{ route('services.assignments.create', ['crew_id' => $c->id, 'rank_id' => request('rank_id'), 'planned_sign_on' => request('sign_on'), 'planned_sign_off' => \Carbon\Carbon::parse(request('sign_on'))->addMonths((int) request('duration'))->toDateString()]) }}" class="btn btn-sm btn-primary text-nowrap">
                                        <i class="bi bi-briefcase me-1"></i>{{ __('Tempatkan') }}
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state py-3">{{ __('Tidak ada crew Standby yang lolos.') }}</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header text-warning-emphasis"><i class="bi bi-hourglass-split me-1"></i>{{ __('Hampir Lolos (') }}{{ $almost->count() }}) <span class="text-muted fw-normal small">{{ __('— maksimal 3 kekurangan') }}</span></div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Kekurangan') }}</th></tr></thead>
                    <tbody>
                    @forelse ($almost as $row)
                        <tr>
                            <td><a href="{{ route('crew.crews.show', $row['crew']) }}" class="fw-medium text-decoration-none">{{ $row['crew']->full_name }}</a><span class="d-block small text-muted">{{ $row['crew']->crew_no }}</span></td>
                            <td>{{ $row['crew']->rank?->code }}</td>
                            <td><ul class="small text-danger mb-0 ps-3">@foreach ($row['result']['issues'] as $i)<li>{{ $i }}</li>@endforeach</ul></td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty-state py-3">{{ __('Tidak ada.') }}</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
