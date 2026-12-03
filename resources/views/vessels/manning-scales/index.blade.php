@extends('layouts.app')

@section('title', 'Manning Scale')

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Manning Scale', 'breadcrumbs' => ['Vessels' => null, 'Manning Scale' => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari kapal…') }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>{{ __('Kapal') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('Principal') }}</th><th class="text-center">{{ __('Jumlah Rank') }}</th><th class="text-center">{{ __('Total Kru Dibutuhkan') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($vessels as $v)
                    <tr>
                        <td class="fw-medium">{{ $v->name }}</td>
                        <td>{{ \App\Support\Options::translateValue($v->vesselType?->name) }}</td>
                        <td>{{ $v->principal?->name }}</td>
                        <td class="text-center">{{ $v->manning_scales_count }}</td>
                        <td class="text-center">{{ (int) $v->manning_scales_sum_required_count ?: '—' }}</td>
                        <td class="text-end">
                            @can('manning-scales.edit')
                                <a href="{{ route('vessels.manning-scales.edit', $v) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>{{ __('Atur') }}</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state">{{ __('Belum ada kapal.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($vessels->hasPages())<div class="card-footer bg-white">{{ $vessels->links() }}</div>@endif
    </div>
@endsection
