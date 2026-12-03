@extends('layouts.app')

@section('title', __('Atur Hak Akses'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Hak Akses: ').__($role->name),
        'breadcrumbs' => ['System' => null, 'Roles & Permissions' => route('system.roles.index'), $role->name => null],
    ])

    <form method="POST" action="{{ route('system.roles.update', $role) }}" novalidate>
        @csrf
        @method('PUT')
        @include('system.roles._form')
    </form>
@endsection
