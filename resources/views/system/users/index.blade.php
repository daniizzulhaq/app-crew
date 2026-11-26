@extends('layouts.app')

@section('title', 'Users')

@section('page-actions')
    @can('users.create')
        <a href="{{ route('system.users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah User') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Users', 'breadcrumbs' => ['System' => null, 'Users' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari nama atau email…') }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="role" class="form-select form-select-sm">
                        <option value="">{{ __('Semua role') }}</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r }}" @selected(request('role') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('Semua status') }}</option>
                        <option value="active" @selected(request('status') === 'active')>{{ __('Aktif') }}</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Nonaktif') }}</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filter') }}</button>
                    @if (request()->hasAny(['q', 'role', 'status']))
                        <a href="{{ route('system.users.index') }}" class="btn btn-sm btn-light">{{ __('Reset') }}</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                <tr>
                    <th>{{ __('Nama') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Role') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Login Terakhir') }}</th>
                    <th class="text-end">{{ __('Aksi') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $user->name }}</div>
                            <div class="text-muted small">{{ $user->position ?: '—' }}</div>
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>{{ __($user->role_name ?? '—') }}</td>
                        <td>
                            @if ($user->is_active)
                                <span class="badge text-bg-success">{{ __('Aktif') }}</span>
                            @else
                                <span class="badge text-bg-secondary">{{ __('Nonaktif') }}</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $user->last_login_at?->diffForHumans() ?? __('Belum pernah') }}</td>
                        <td class="text-end text-nowrap">
                            @can('users.edit')
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('system.users.toggle-active', $user) }}" class="d-inline"
                                          data-confirm="{{ __(':value1 user :value2?', ['value1' => $user->is_active ? __('Nonaktifkan') : __('Aktifkan'), 'value2' => $user->name]) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-light" data-bs-toggle="tooltip" title="{{ $user->is_active ? __('Nonaktifkan') : __('Aktifkan') }}">
                                            <i class="bi {{ $user->is_active ? 'bi-toggle-on text-success' : 'bi-toggle-off' }}"></i>
                                        </button>
                                    </form>
                                @endunless
                                <a href="{{ route('system.users.edit', $user) }}" class="btn btn-sm btn-light" data-bs-toggle="tooltip" title="{{ __('Ubah') }}"><i class="bi bi-pencil"></i></a>
                            @endcan
                            @can('users.delete')
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('system.users.destroy', $user) }}" class="d-inline"
                                          data-confirm="{{ __('Hapus user :value1? Tindakan ini tidak dapat dibatalkan.', ['value1' => $user->name]) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light text-danger" data-bs-toggle="tooltip" title="{{ __('Hapus') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endunless
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i>{{ __('Belum ada user yang sesuai filter.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer bg-white">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
