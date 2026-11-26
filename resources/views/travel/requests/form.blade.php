@extends('layouts.app')

@php $isEdit = $travelRequest->exists; $t = $travelRequest; @endphp
@section('title', $isEdit ? __('Ubah Travel Request') : __('Travel Request Baru'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Travel Request ').$t->request_no : __('Travel Request Baru'),
        'breadcrumbs' => ['Travel Ticketing' => null, 'Travel Request' => route('travel.requests.index'), ($isEdit ? __('Ubah') : __('Baru')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('travel.requests.update', $t) : route('travel.requests.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 900px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew', 'type' => 'select', 'options' => $crews, 'value' => $t->crew_id, 'required' => true, 'col' => 'col-md-6'])
                    @include('partials.field', ['name' => 'assignment_id', 'label' => __('Penempatan Terkait'), 'type' => 'select', 'options' => $assignments, 'value' => $t->assignment_id, 'col' => 'col-md-6', 'empty' => __('— Tidak terkait penempatan —')])
                    @include('partials.field', ['name' => 'purpose', 'label' => __('Keperluan'), 'type' => 'select', 'options' => \App\Support\Options::get('travel_purpose'), 'value' => $t->purpose, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'origin', 'label' => __('Asal'), 'value' => $t->origin, 'required' => true, 'col' => 'col-md-4', 'placeholder' => __('mis. Jakarta (CGK)')])
                    @include('partials.field', ['name' => 'destination', 'label' => __('Tujuan'), 'value' => $t->destination, 'required' => true, 'col' => 'col-md-4', 'placeholder' => __('mis. Singapore (SIN)')])
                    @include('partials.field', ['name' => 'travel_date', 'label' => __('Tanggal Perjalanan'), 'type' => 'date', 'value' => $t->travel_date, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'type' => 'textarea', 'value' => $t->notes, 'col' => 'col-md-8', 'rows' => 2])
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ $isEdit ? route('travel.requests.show', $t) : route('travel.requests.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
