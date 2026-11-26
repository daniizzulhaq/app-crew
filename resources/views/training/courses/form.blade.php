@extends('layouts.app')

@php $isEdit = $course->exists; @endphp
@section('title', $isEdit ? __('Ubah Training') : __('Tambah Training'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Training') : __('Tambah Training'),
        'breadcrumbs' => ['Training' => null, 'Courses' => route('training.courses.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('training.courses.update', $course) : route('training.courses.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 900px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'code', 'label' => __('Kode'), 'value' => $course->code, 'required' => true, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'name', 'label' => __('Nama Training'), 'value' => $course->name, 'required' => true, 'col' => 'col-md-9'])
                    @include('partials.field', ['name' => 'vendor_id', 'label' => __('Penyelenggara (Training Center)'), 'type' => 'select', 'options' => $providers, 'value' => $course->vendor_id, 'col' => 'col-md-6'])
                    @include('partials.field', ['name' => 'duration_days', 'label' => __('Durasi (hari)'), 'type' => 'number', 'value' => $course->duration_days, 'required' => true, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'value' => $course->is_active, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'certificate_type_id', 'label' => __('Sertifikat yang Dihasilkan'), 'type' => 'select', 'options' => $certTypes, 'value' => $course->certificate_type_id, 'col' => 'col-md-12', 'empty' => __('— Tidak menghasilkan sertifikat —'), 'help' => __('Peserta yang lulus bisa dibuatkan sertifikat crew otomatis.')])
                    @include('partials.field', ['name' => 'description', 'label' => __('Deskripsi'), 'type' => 'textarea', 'value' => $course->description, 'col' => 'col-12'])
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('training.courses.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
