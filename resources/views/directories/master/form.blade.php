@extends('layouts.app')

@php $isEdit = $item->exists; @endphp

@section('title', ($isEdit ? __('Ubah ') : __('Tambah ')).__($singular))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => ($isEdit ? __('Ubah ') : __('Tambah ')).$singular,
        'breadcrumbs' => ['Directories' => null, $title => route("$route.index"), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route("$route.update", $item->id) : route("$route.store") }}" novalidate>
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card" style="max-width: 900px">
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($fields as $f)
                        @include('partials.field', $f + ['value' => $item->{$f['name']}])
                    @endforeach
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route("$route.index") }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
