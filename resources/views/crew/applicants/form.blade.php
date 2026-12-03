@extends('layouts.app')

@php $isEdit = $applicant->exists; @endphp
@section('title', $isEdit ? __('Ubah Pelamar') : __('Tambah Pelamar'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Pelamar') : __('Tambah Pelamar'),
        'breadcrumbs' => ['Crew' => null, 'Applicants' => route('crew.applicants.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('crew.applicants.update', $applicant) : route('crew.applicants.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 1000px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'full_name', 'label' => __('Nama Lengkap'), 'value' => $applicant->full_name, 'required' => true, 'col' => 'col-md-6'])
                    @include('partials.field', ['name' => 'applied_rank_id', 'label' => __('Rank yang Dilamar'), 'type' => 'select', 'options' => $ranks, 'value' => $applicant->applied_rank_id, 'required' => true, 'col' => 'col-md-6'])
                    @include('partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $applicant->email, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'phone', 'label' => __('Telepon'), 'value' => $applicant->phone, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'nationality_id', 'label' => __('Kewarganegaraan'), 'type' => 'select', 'options' => $countries, 'value' => $applicant->nationality_id, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'birth_place', 'label' => __('Tempat Lahir'), 'value' => $applicant->birth_place, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'birth_date', 'label' => __('Tanggal Lahir'), 'type' => 'date', 'value' => $applicant->birth_date, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'applied_at', 'label' => __('Tanggal Melamar'), 'type' => 'date', 'value' => $applicant->applied_at, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'address', 'label' => __('Alamat'), 'type' => 'textarea', 'rows' => 2, 'value' => $applicant->address, 'col' => 'col-12'])
                    @include('crew.applicants._experience-form')
                    @if ($applicant->experience_summary || old('experience_summary'))
                        @include('partials.field', ['name' => 'experience_summary', 'label' => __('applicant_experience.legacy'), 'type' => 'textarea', 'rows' => 3, 'value' => $applicant->experience_summary, 'col' => 'col-12'])
                    @endif
                    @include('partials.field', ['name' => 'cv', 'label' => __('File CV'), 'type' => 'file', 'accept' => '.pdf,.doc,.docx', 'fileUrl' => $applicant->cv_url, 'col' => 'col-md-6', 'help' => __('PDF/DOC, maksimal 5 MB')])
                    @include('partials.field', ['name' => 'interview_at', 'label' => __('Jadwal Interview'), 'type' => 'datetime-local', 'value' => $applicant->interview_at, 'col' => 'col-md-6'])
                    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'type' => 'textarea', 'rows' => 2, 'value' => $applicant->notes, 'col' => 'col-12'])
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ $isEdit ? route('crew.applicants.show', $applicant) : route('crew.applicants.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
