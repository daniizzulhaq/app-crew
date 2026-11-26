@extends('layouts.app')

@php $s = $schedule; $o = \App\Support\Options::class; @endphp
@section('title', $s->course->name)

@section('page-actions')
    @can('training-schedules.edit')<a href="{{ route('training.schedules.edit', $s) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah') }}</a>@endcan
    @can('training-schedules.delete')
        <form method="POST" action="{{ route('training.schedules.destroy', $s) }}" class="d-inline" data-confirm="{{ __('Hapus jadwal ini beserta pesertanya?') }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger"><i class="bi bi-trash"></i></button></form>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => $s->course->name, 'breadcrumbs' => ['Training' => null, 'Schedules' => route('training.schedules.index'), 'Detail' => null]])

    <div class="card mb-4">
        <div class="card-body small d-flex flex-wrap gap-4">
            <span><span class="text-muted">{{ __('Tanggal') }}</span> {{ fdate($s->start_date) }} – {{ fdate($s->end_date) }}</span>
            <span><span class="text-muted">{{ __('Lokasi') }}</span> {{ $s->location }}</span>
            <span><span class="text-muted">{{ __('Penyelenggara') }}</span> {{ $s->course->provider?->name ?? '—' }}</span>
            <span><span class="text-muted">{{ __('Peserta') }}</span> {{ $s->participants_count }} / {{ $s->quota }}</span>
            <span><span class="text-muted">{{ __('Sertifikat') }}</span> {{ __($s->course->certificateType?->name ?? __('Tidak ada')) }}</span>
            <span>{{ badge('training_status', $s->status) }}</span>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Peserta') }}</div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>{{ __('Crew') }}</th><th style="min-width: 380px">{{ __('Hasil') }}</th><th>{{ __('Sertifikat') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($s->participants as $p)
                            <tr>
                                <td><a href="{{ route('crew.crews.show', [$p->crew, 'tab' => 'trainings']) }}" class="fw-medium text-decoration-none">{{ $p->crew->full_name }}</a>
                                    <span class="d-block small text-muted">{{ $p->crew->crew_no }} · {{ $p->crew->rank?->code }}</span></td>
                                <td>
                                    @can('training-participants.edit')
                                        <form method="POST" action="{{ route('training.participants.update', $p) }}" class="d-flex gap-1">
                                            @csrf @method('PUT')
                                            <select name="result" class="form-select form-select-sm" style="max-width: 140px">
                                                @foreach ($o::get('training_result') as $k => $v)<option value="{{ $k }}" @selected($p->result === $k)>{{ $v }}</option>@endforeach
                                            </select>
                                            <input type="number" step="0.01" name="score" value="{{ $p->score }}" class="form-control form-control-sm" style="max-width: 80px" placeholder="{{ __('Nilai') }}">
                                            <input type="text" name="certificate_number" value="{{ $p->certificate_number }}" class="form-control form-control-sm" placeholder="{{ __('No. sertifikat') }}" @disabled($p->crew_certificate_id)>
                                            <button class="btn btn-sm btn-light" title="{{ __('Simpan') }}"><i class="bi bi-check-lg"></i></button>
                                        </form>
                                    @else
                                        {{ badge('training_result', $p->result) }} {{ $p->score }}
                                    @endcan
                                </td>
                                <td class="small">
                                    @if ($p->crewCertificate)
                                        <span class="text-success"><i class="bi bi-patch-check me-1"></i>{{ $p->crewCertificate->number }}</span>
                                    @elseif ($p->canGenerateCertificate())
                                        @can('training-participants.edit')
                                            <form method="POST" action="{{ route('training.participants.certificate', $p) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-success text-nowrap"><i class="bi bi-patch-plus me-1"></i>{{ __('Buat Sertifikat') }}</button>
                                            </form>
                                        @endcan
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @can('training-participants.delete')
                                        @unless ($p->crew_certificate_id)
                                            <form method="POST" action="{{ route('training.participants.destroy', $p) }}" data-confirm="{{ __('Hapus peserta?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-x-lg"></i></button></form>
                                        @endunless
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty-state">{{ __('Belum ada peserta.') }}</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            @can('training-participants.create')
                @if (! in_array($s->status, ['completed', 'cancelled']))
                    <form method="POST" action="{{ route('training.participants.store') }}" class="card">
                        @csrf
                        <input type="hidden" name="training_schedule_id" value="{{ $s->id }}">
                        <div class="card-header">{{ __('Daftarkan Peserta') }} <span class="text-muted fw-normal small">{{ __('(sisa kuota') }} {{ $s->remaining_quota }})</span></div>
                        <div class="card-body">
                            <select name="crew_ids[]" multiple size="10" class="form-select form-select-sm @error('crew_ids') is-invalid @enderror @error('crew_ids.*') is-invalid @enderror">
                                @foreach ($available as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                            </select>
                            @error('crew_ids')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @error('crew_ids.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">{{ __('Tahan Ctrl/Cmd untuk memilih beberapa crew.') }}</div>
                            <button class="btn btn-primary btn-sm w-100 mt-2" @disabled($s->remaining_quota < 1)><i class="bi bi-person-plus me-1"></i>{{ __('Daftarkan') }}</button>
                        </div>
                    </form>
                @endif
            @endcan
        </div>
    </div>
@endsection
