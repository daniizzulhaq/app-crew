@extends('layouts.app')

@section('title', __('Crew per Kapal'))

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Crew per Kapal'), 'breadcrumbs' => ['Vessels' => null, 'Crew per Kapal' => null]])

    <form method="GET" class="mb-3 d-flex gap-2" style="max-width: 420px">
        <select name="principal_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">{{ __('Semua principal') }}</option>
            @foreach ($principals as $id => $name)<option value="{{ $id }}" @selected(request('principal_id') == $id)>{{ $name }}</option>@endforeach
        </select>
    </form>

    <div class="row g-3">
        @forelse ($vessels as $v)
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('vessels.crew.show', $v) }}" class="card h-100 text-decoration-none text-body vessel-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-semibold">{{ $v->name }}</div>
                                <div class="text-muted small">{{ \App\Support\Options::translateValue($v->vesselType?->name) }} · {{ $v->principal?->name }}</div>
                            </div>
                            @if ($v->vacant_total)
                                <span class="badge text-bg-danger">{{ $v->vacant_total }} {{ __('kosong') }}</span>
                            @elseif ($v->required_total)
                                <span class="badge text-bg-success">{{ __('Lengkap') }}</span>
                            @endif
                        </div>
                        @php $pct = $v->required_total ? min(100, round($v->onboard_total / $v->required_total * 100)) : 0; @endphp
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>{{ __('Onboard') }} {{ $v->onboard_total }} / {{ $v->required_total }}</span><span>{{ $pct }}%</span>
                        </div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar {{ $v->vacant_total ? 'bg-danger' : 'bg-success' }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="empty-state">{{ __('Belum ada kapal aktif.') }}</div></div></div>
        @endforelse
    </div>
@endsection
