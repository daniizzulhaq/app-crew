@extends('layouts.app')

@php $isEdit = $record->exists; @endphp
@section('title', $isEdit ? __('Ubah Riwayat Berlayar') : __('Tambah Riwayat Berlayar'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => ($isEdit ? __('Ubah') : __('Tambah')).__(' Riwayat Berlayar Eksternal'),
        'breadcrumbs' => ['Services' => null, 'Sea Service Records' => route('services.sea-services.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('services.sea-services.update', $record) : route('services.sea-services.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 1000px">
            <div class="card-body">@include('crew.records.fields.sea-services')</div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('services.sea-services.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
