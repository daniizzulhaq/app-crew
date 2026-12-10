@extends('layouts.app')

@section('title', __('Ubah '). __($label))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Ubah ').__($label),
        'breadcrumbs' => ['Applicants' => route('crew.applicants.index'), $applicant->full_name => route('crew.applicants.show', [$applicant, 'tab' => $type]), 'Ubah' => null],
    ])

    <form method="POST" action="{{ route('crew.applicant-records.update', [$applicant, $type, $record->id]) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        <div class="card" style="max-width:900px">
            <div class="card-body">
                @include('crew.records.fields.'.$type)
                <div class="form-text mt-3">{{ __('PDF/JPG/PNG, maksimal 5 MB.') }}</div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('crew.applicants.show', [$applicant, 'tab' => $type]) }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
