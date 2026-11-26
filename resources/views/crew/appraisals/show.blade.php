@extends('layouts.app')

@php $ap = $appraisal; $o = \App\Support\Options::class; @endphp
@section('title', __('Penilaian ').$ap->crew->full_name)

@section('page-actions')
    @can('appraisals.edit')<a href="{{ route('crew.appraisals.edit', $ap) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah') }}</a>@endcan
    @can('appraisals.delete')
        <form method="POST" action="{{ route('crew.appraisals.destroy', $ap) }}" class="d-inline" data-confirm="{{ __('Hapus penilaian ini?') }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger"><i class="bi bi-trash"></i></button></form>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Penilaian: ').$ap->crew->full_name, 'breadcrumbs' => ['Crew' => null, 'Appraisal' => route('crew.appraisals.index'), 'Detail' => null]])

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-body text-center">
                    <div class="display-6 fw-semibold">{{ $ap->average_score }}</div>
                    <div class="text-muted">{{ $ap->score_label }}</div>
                    <div class="mt-2">
                        @if ($ap->rehire_recommended)<span class="badge text-bg-success">{{ __('Direkomendasikan Rehire') }}</span>@else<span class="badge text-bg-danger">{{ __('Tidak Direkomendasikan') }}</span>@endif
                    </div>
                </div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Crew') }}</span><a href="{{ route('crew.crews.show', $ap->crew) }}">{{ $ap->crew->full_name }}</a></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Kapal') }}</span><span>{{ $ap->assignment?->vessel?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Rank') }}</span><span>{{ $ap->assignment?->rank?->code ?? $ap->crew->rank?->code }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Penilai') }}</span><span>{{ $ap->appraiser_name }} ({{ $o::label('appraiser_rank', $ap->appraiser_rank) }})</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">{{ __('Tanggal') }}</span><span>{{ fdate($ap->appraisal_date) }}</span></li>
                </ul>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">{{ __('Nilai per Aspek') }}</div>
                <div class="card-body">
                    @foreach ($o::get('appraisal_aspects') as $key => $label)
                        @php $v = (int) ($ap->scores[$key] ?? 0); @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1"><span>{{ __($label) }}</span><strong>{{ $v }}/5</strong></div>
                            <div class="progress" style="height: 6px"><div class="progress-bar {{ $v >= 4 ? 'bg-success' : ($v >= 3 ? 'bg-primary' : 'bg-danger') }}" style="width: {{ $v * 20 }}%"></div></div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card mt-4">
                <div class="card-body small">
                    <div class="mb-2"><span class="text-muted d-block">{{ __('Kelebihan') }}</span>{{ $ap->strengths ?: '—' }}</div>
                    <div class="mb-2"><span class="text-muted d-block">{{ __('Perlu Perbaikan') }}</span>{{ $ap->improvements ?: '—' }}</div>
                    <div><span class="text-muted d-block">{{ __('Catatan') }}</span>{{ $ap->remarks ?: '—' }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
