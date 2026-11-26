@extends('layouts.app')

@section('title', 'Courses')

@section('page-actions')
    @can('courses.create')<a href="{{ route('training.courses.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Training') }}</a>@endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Courses (Daftar Training)'), 'breadcrumbs' => ['Training' => null, 'Courses' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2"><div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari training…') }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button></div></div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Kode') }}</th><th>{{ __('Nama Training') }}</th><th>{{ __('Penyelenggara') }}</th><th>{{ __('Durasi') }}</th><th>{{ __('Sertifikat Dihasilkan') }}</th><th class="text-center">{{ __('Jadwal') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $c)
                    <tr>
                        <td class="fw-medium">{{ $c->code }}</td>
                        <td>{{ $c->name }}</td>
                        <td>{{ $c->provider?->name ?? '—' }}</td>
                        <td>{{ $c->duration_days }} {{ __('hari') }}</td>
                        <td>{{ __($c->certificateType?->name ?? '—') }}</td>
                        <td class="text-center">{{ $c->schedules_count }}</td>
                        <td>@if ($c->is_active)<span class="badge text-bg-success">{{ __('Aktif') }}</span>@else<span class="badge text-bg-secondary">{{ __('Nonaktif') }}</span>@endif</td>
                        <td class="text-end text-nowrap">
                            @can('training-schedules.create')<a href="{{ route('training.schedules.create', ['course_id' => $c->id]) }}" class="btn btn-sm btn-light" title="{{ __('Buat jadwal') }}"><i class="bi bi-calendar-plus"></i></a>@endcan
                            @can('courses.edit')<a href="{{ route('training.courses.edit', $c) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                            @can('courses.delete')
                                <form method="POST" action="{{ route('training.courses.destroy', $c) }}" class="d-inline" data-confirm="{{ __('Hapus training ini?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-mortarboard"></i>{{ __('Belum ada training.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
