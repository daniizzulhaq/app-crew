{{-- Layout form tiket/hotel/visa. Butuh: $item, $label, $route; slot field via @section('item-fields') --}}
@extends('layouts.app')

@php $isEdit = $item->exists; $fromRequest = request('travel_request_id') || old('back') === 'request'; @endphp
@section('title', ($isEdit ? __('Ubah ') : __('Tambah ')).$label)

@section('content')
    @include('layouts.partials.page-header', [
        'title' => ($isEdit ? __('Ubah ') : __('Tambah ')).$label,
        'breadcrumbs' => ['Travel Ticketing' => null, $label => route("$route.index"), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route("$route.update", $item->id) : route("$route.store") }}" enctype="multipart/form-data" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <input type="hidden" name="back" value="{{ $fromRequest || $isEdit ? 'request' : '' }}">
        <div class="card" style="max-width: 1000px">
            <div class="card-body"><div class="row g-3">@yield('item-fields')</div></div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ $item->travel_request_id ? route('travel.requests.show', $item->travel_request_id) : route("$route.index") }}" class="btn btn-light">{{ __('Batal') }}</a>
                @if ($isEdit)
                    @can(explode('.', $route)[1].'.delete')
                        <button type="submit" form="deleteForm" class="btn btn-outline-danger ms-auto"><i class="bi bi-trash me-1"></i>{{ __('Hapus') }}</button>
                    @endcan
                @endif
            </div>
        </div>
    </form>
    @if ($isEdit)
        <form method="POST" action="{{ route("$route.destroy", $item->id) }}" id="deleteForm" data-confirm="{{ __('Hapus :value1 ini?', ['value1' => strtolower($label)]) }}">@csrf @method('DELETE')</form>
    @endif
@endsection
