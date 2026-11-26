@extends('layouts.app')

@php $isEdit = $appraisal->exists; $o = \App\Support\Options::class; @endphp
@section('title', $isEdit ? __('Ubah Penilaian') : __('Tambah Penilaian'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Penilaian') : __('Tambah Penilaian'),
        'breadcrumbs' => ['Crew' => null, 'Appraisal' => route('crew.appraisals.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('crew.appraisals.update', $appraisal) : route('crew.appraisals.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">{{ __('Informasi') }}</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew', 'type' => 'select', 'options' => $crews, 'value' => $appraisal->crew_id, 'required' => true, 'col' => 'col-12'])
                            @if ($assignments->isNotEmpty())
                                @include('partials.field', ['name' => 'assignment_id', 'label' => __('Penempatan / Kontrak'), 'type' => 'select', 'options' => $assignments, 'value' => $appraisal->assignment_id, 'col' => 'col-12'])
                            @else
                                <div class="col-12 small text-muted">{{ __('Pilih crew lalu simpan, atau buka dari halaman penempatan untuk menghubungkan ke kontrak tertentu.') }}</div>
                            @endif
                            @include('partials.field', ['name' => 'appraiser_name', 'label' => __('Nama Penilai'), 'value' => $appraisal->appraiser_name, 'required' => true, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'appraiser_rank', 'label' => __('Jabatan Penilai'), 'type' => 'select', 'options' => $o::get('appraiser_rank'), 'value' => $appraisal->appraiser_rank, 'required' => true, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'appraisal_date', 'label' => __('Tanggal Penilaian'), 'type' => 'date', 'value' => $appraisal->appraisal_date, 'required' => true, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'rehire_recommended', 'label' => __('Direkomendasikan untuk dipekerjakan kembali'), 'type' => 'checkbox', 'value' => $appraisal->rehire_recommended, 'col' => 'col-md-6'])
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">{{ __('Nilai per Aspek') }} <span class="text-muted fw-normal small">{{ __('(1 = Kurang · 5 = Sangat Baik)') }}</span></div>
                    <div class="card-body">
                        @foreach ($o::get('appraisal_aspects') as $key => $label)
                            @php $val = (int) old("scores.$key", $appraisal->scores[$key] ?? 4); @endphp
                            <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                                <span class="small">{{ __($label) }}</span>
                                <div class="btn-group btn-group-sm" role="group">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <input type="radio" class="btn-check" name="scores[{{ $key }}]" id="s_{{ $key }}_{{ $i }}" value="{{ $i }}" @checked($val === $i)>
                                        <label class="btn btn-outline-primary" for="s_{{ $key }}_{{ $i }}">{{ $i }}</label>
                                    @endfor
                                </div>
                            </div>
                            @error("scores.$key")<div class="text-danger small">{{ $message }}</div>@enderror
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'strengths', 'label' => __('Kelebihan'), 'type' => 'textarea', 'value' => $appraisal->strengths, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'improvements', 'label' => __('Perlu Perbaikan'), 'type' => 'textarea', 'value' => $appraisal->improvements, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'remarks', 'label' => __('Catatan Master/Chief'), 'type' => 'textarea', 'value' => $appraisal->remarks, 'col' => 'col-md-4'])
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan Penilaian') }}</button>
                        <a href="{{ route('crew.appraisals.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
