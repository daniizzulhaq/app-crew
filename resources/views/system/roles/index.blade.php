@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('page-actions')
    @can('roles.create')
        <a href="{{ route('system.roles.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Role') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Roles & Permissions', 'breadcrumbs' => ['System' => null, 'Roles & Permissions' => null]])

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                <tr>
                    <th>{{ __('Role') }}</th>
                    <th>{{ __('Deskripsi') }}</th>
                    <th class="text-center">{{ __('Jumlah User') }}</th>
                    <th class="text-center">{{ __('Hak Akses') }}</th>
                    <th class="text-end">{{ __('Aksi') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($roles as $role)
                    <tr>
                        <td class="fw-medium">
                            {{ __($role->name) }}
                            @if ($role->isProtected())
                                <i class="bi bi-lock text-muted small ms-1" data-bs-toggle="tooltip" title="{{ __('Role bawaan sistem') }}"></i>
                            @endif
                        </td>
                        <td class="text-muted">{{ __($role->description ?: '—') }}</td>
                        <td class="text-center">{{ $role->users_count }}</td>
                        <td class="text-center">
                            @if ($role->isSuperAdmin())
                                {{ __('Semua akses') }}
                            @else
                                {{ $role->permissions_count }} / {{ $totalPermissions }}
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @can('roles.edit')
                                @unless ($role->isSuperAdmin())
                                    <a href="{{ route('system.roles.edit', $role) }}" class="btn btn-sm btn-light"><i class="bi bi-shield-check me-1"></i>{{ __('Atur Akses') }}</a>
                                @endunless
                            @endcan
                            @can('roles.delete')
                                @unless ($role->isProtected())
                                    <form method="POST" action="{{ route('system.roles.destroy', $role) }}" class="d-inline"
                                          data-confirm="{{ __('Hapus role :value1?', ['value1' => __($role->name)]) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light text-danger" data-bs-toggle="tooltip" title="{{ __('Hapus') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endunless
                            @endcan
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
