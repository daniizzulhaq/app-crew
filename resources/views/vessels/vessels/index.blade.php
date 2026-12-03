@extends('layouts.app')

@section('title', 'Vessel List')

@section('page-actions')
    @can('vessels.create')
        <a href="{{ route('vessels.vessels.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Kapal') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Vessel List', 'breadcrumbs' => ['Vessels' => null, 'Vessel List' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Nama kapal / IMO…') }}"></div>
                <div class="col-6 col-md-3">
                    <select name="vessel_type_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua jenis kapal') }}</option>
                        @foreach ($vesselTypes as $id => $name)<option value="{{ $id }}" @selected(request('vessel_type_id') == $id)>{{ \App\Support\Options::translateValue($name) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select name="principal_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua principal') }}</option>
                        @foreach ($principals as $id => $name)<option value="{{ $id }}" @selected(request('principal_id') == $id)>{{ $name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('Semua status') }}</option>
                        @foreach (\App\Support\Options::get('vessel_status') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                <tr><th>{{ __('Nama Kapal') }}</th><th>{{ __('IMO') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('Principal') }}</th><th>{{ __('Bendera') }}</th><th class="text-end">{{ __('GT') }}</th><th class="text-center">{{ __('Tahun') }}</th><th class="text-center">{{ __('Kru') }}</th><th>{{ __('Status') }}</th><th></th></tr>
                </thead>
                <tbody>
                @forelse ($vessels as $v)
                    <tr>
                        <td class="fw-medium"><a href="{{ route('vessels.vessels.show', $v) }}" class="text-decoration-none">{{ $v->name }}</a></td>
                        <td>{{ $v->imo_number }}</td>
                        <td>{{ \App\Support\Options::translateValue($v->vesselType?->name) }}</td>
                        <td>{{ $v->principal?->name }}</td>
                        <td>{{ $v->flag?->name ?? '—' }}</td>
                        <td class="text-end">{{ $v->gt ? number_format($v->gt) : '—' }}</td>
                        <td class="text-center">{{ $v->year_built ?? '—' }}</td>
                        <td class="text-center">
                            @php $req = (int) $v->manning_scales_sum_required_count; @endphp
                            <span class="{{ $req && $v->onboard_assignments_count < $req ? 'text-danger fw-medium' : '' }}">{{ $v->onboard_assignments_count }}/{{ $req }}</span>
                        </td>
                        <td>{{ badge('vessel_status', $v->status) }}</td>
                        <td class="text-end text-nowrap">
                            @can('vessels.edit')<a href="{{ route('vessels.vessels.edit', $v) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                            @can('vessels.delete')
                                <form method="POST" action="{{ route('vessels.vessels.destroy', $v) }}" class="d-inline" data-confirm="{{ __('Hapus kapal :value1?', ['value1' => $v->name]) }}">
                                    @csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10"><div class="empty-state"><i class="bi bi-water"></i>{{ __('Belum ada kapal.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($vessels->hasPages())<div class="card-footer bg-white">{{ $vessels->links() }}</div>@endif
    </div>
@endsection
