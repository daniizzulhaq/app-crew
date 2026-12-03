@extends('layouts.app')

@section('title', 'Sea Service Records')

@section('page-actions')
    @can('sea-services.create')
        <a href="{{ route('services.sea-services.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Eksternal') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Sea Service Records', 'breadcrumbs' => ['Services' => null, 'Sea Service Records' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Crew, kapal, perusahaan…') }}"></div>
                <div class="col-md-3">
                    <select name="source" class="form-select form-select-sm">
                        <option value="">{{ __('Internal & eksternal') }}</option>
                        @foreach (\App\Support\Options::get('sea_service_source') as $k => $v)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Kapal') }}</th><th>{{ __('Perusahaan') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Masa') }}</th><th>{{ __('Sumber') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $s)
                    <tr>
                        <td><a href="{{ route('crew.crews.show', [$s->crew_id, 'tab' => 'sea-services']) }}" class="text-decoration-none">{{ $s->crew->full_name }}</a></td>
                        <td>{{ $s->vessel_name }} <span class="small text-muted d-block">{{ \App\Support\Options::translateValue($s->vesselType?->name) }}</span></td>
                        <td>{{ $s->company_name }}</td>
                        <td>{{ $s->rank?->code }}</td>
                        <td>{{ fdate($s->sign_on_date) }}</td>
                        <td>{{ fdate($s->sign_off_date) }}</td>
                        <td class="text-nowrap small">{{ \App\Models\SeaServiceRecord::formatDuration($s->days) }}</td>
                        <td>{{ \App\Support\Options::label('sea_service_source', $s->source) }}</td>
                        <td class="text-end text-nowrap">
                            @if ($s->source === 'external')
                                @can('sea-services.edit')<a href="{{ route('services.sea-services.edit', $s) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>@endcan
                                @can('sea-services.delete')
                                    <form method="POST" action="{{ route('services.sea-services.destroy', $s) }}" class="d-inline" data-confirm="{{ __('Hapus riwayat ini?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty-state">{{ __('Belum ada riwayat berlayar.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>
@endsection
