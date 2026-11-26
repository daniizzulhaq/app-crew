@extends('layouts.app')

@section('title', __('Tambah User'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Tambah User'),
        'breadcrumbs' => ['System' => null, 'Users' => route('system.users.index'), 'Tambah' => null],
    ])

    <form method="POST" action="{{ route('system.users.store') }}" novalidate>
        @csrf
        @include('system.users._form')
    </form>
@endsection
