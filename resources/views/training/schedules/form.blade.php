@extends('layouts.app')

@php $isEdit = $schedule->exists; @endphp
@section('title', $isEdit ? __('Ubah Jadwal') : __('Jadwal Training Baru'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Jadwal Training') : __('Jadwal Training Baru'),
        'breadcrumbs' => ['Training' => null, 'Schedules' => route('training.schedules.index'), ($isEdit ? __('Ubah') : __('Baru')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('training.schedules.update', $schedule) : route('training.schedules.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 900px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'training_course_id', 'label' => 'Training', 'type' => 'select', 'options' => $courses, 'value' => $schedule->training_course_id, 'required' => true, 'col' => 'col-md-8'])
                    @include('partials.field', ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => \App\Support\Options::get('training_status'), 'value' => $schedule->status, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'start_date', 'label' => __('Tanggal Mulai'), 'type' => 'date', 'value' => $schedule->start_date, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'end_date', 'label' => __('Tanggal Selesai'), 'type' => 'date', 'value' => $schedule->end_date, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'quota', 'label' => __('Kuota Peserta'), 'type' => 'number', 'value' => $schedule->quota, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'location', 'label' => __('Lokasi'), 'value' => $schedule->location, 'required' => true, 'col' => 'col-12'])
                    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'type' => 'textarea', 'value' => $schedule->notes, 'col' => 'col-12'])
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ $isEdit ? route('training.schedules.show', $schedule) : route('training.schedules.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
