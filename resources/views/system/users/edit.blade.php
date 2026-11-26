@extends('layouts.app')

@section('title', __('Ubah User'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Ubah User: ').$user->name,
        'breadcrumbs' => ['System' => null, 'Users' => route('system.users.index'), 'Ubah' => null],
    ])

    <form method="POST" action="{{ route('system.users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('system.users._form')
    </form>
@endsection
