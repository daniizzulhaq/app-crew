@extends('layouts.app')

@section('title', __('Tambah Role'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Tambah Role'),
        'breadcrumbs' => ['System' => null, 'Roles & Permissions' => route('system.roles.index'), 'Tambah' => null],
    ])

    <form method="POST" action="{{ route('system.roles.store') }}" novalidate>
        @csrf
        @include('system.roles._form')
    </form>
@endsection
