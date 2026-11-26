@extends('layouts.app')

@section('title', __('Ubah ').$label)

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Ubah ').$label,
        'breadcrumbs' => ['Crew' => null, 'Crew List' => route('crew.crews.index'), $crew->full_name => route('crew.crews.show', [$crew, 'tab' => $type]), 'Ubah' => null],
    ])

    <form method="POST" action="{{ route('crew.records.update', [$crew, $type, $record->id]) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        <div class="card" style="max-width: 900px">
            <div class="card-body">
                @include('crew.records.fields.'.$type)
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('crew.crews.show', [$crew, 'tab' => $type]) }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
