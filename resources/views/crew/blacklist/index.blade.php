@extends('layouts.app')

@section('title', 'Blacklist')

@section('page-actions')
    @can('blacklist.create')
        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#blacklistModal"><i class="bi bi-slash-circle me-1"></i>{{ __('Tambah Blacklist') }}</button>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Blacklist', 'breadcrumbs' => ['Crew' => null, 'Blacklist' => null]])

    <ul class="nav nav-pills mb-3 small">
        @foreach (['active' => __('Aktif'), 'lifted' => __('Sudah Dicabut'), 'all' => __('Semua')] as $k => $v)
            <li class="nav-item"><a class="nav-link {{ $show === $k ? 'active' : '' }}" href="{{ route('crew.blacklist.index', ['show' => $k]) }}">{{ $v }}</a></li>
        @endforeach
    </ul>

    <div class="card">
        <form method="GET" class="filter-bar">
            <input type="hidden" name="show" value="{{ $show }}">
            <div class="row g-2"><div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari crew…') }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button></div></div>
        </form>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>{{ __('Crew') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Alasan') }}</th><th>{{ __('Oleh') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $b)
                    <tr>
                        <td><a href="{{ route('crew.crews.show', $b->crew_id) }}" class="fw-medium text-decoration-none">{{ $b->crew->full_name }}</a><span class="d-block small text-muted">{{ $b->crew->crew_no }}</span></td>
                        <td>{{ $b->crew->rank?->code }}</td>
                        <td>{{ fdate($b->blacklisted_at) }}</td>
                        <td class="small" style="max-width: 360px">{{ $b->reason }}
                            @if ($b->lifted_at)<div class="text-success mt-1">{{ __('Dicabut') }} {{ fdate($b->lifted_at) }} {{ __('oleh') }} {{ $b->liftedBy?->name }}: {{ $b->lift_reason }}</div>@endif
                        </td>
                        <td class="small">{{ $b->blacklistedBy?->name ?? '—' }}</td>
                        <td>@if ($b->isActive())<span class="badge text-bg-danger">{{ __('Aktif') }}</span>@else<span class="badge text-bg-secondary">{{ __('Dicabut') }}</span>@endif</td>
                        <td class="text-end">
                            @can('blacklist.edit')
                                @if ($b->isActive())
                                    <button class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#lift{{ $b->id }}">{{ __('Cabut') }}</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                    @can('blacklist.edit')
                        @if ($b->isActive())
                            <tr class="collapse" id="lift{{ $b->id }}">
                                <td colspan="7" class="bg-light">
                                    <form method="POST" action="{{ route('crew.blacklist.lift', $b) }}" class="d-flex gap-2">
                                        @csrf @method('PATCH')
                                        <input type="text" name="lift_reason" class="form-control form-control-sm" placeholder="{{ __('Alasan pencabutan blacklist') }}" required minlength="5">
                                        <button class="btn btn-sm btn-success text-nowrap">{{ __('Cabut Blacklist') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endcan
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-shield-check"></i>{{ __('Tidak ada data.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
    </div>

    @can('blacklist.create')
        <div class="modal fade" id="blacklistModal" tabindex="-1">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('crew.blacklist.store') }}" class="modal-content" novalidate>
                    @csrf
                    <div class="modal-header"><h5 class="modal-title fs-6">{{ __('Tambah ke Blacklist') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew', 'type' => 'select', 'options' => $crews->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name"]), 'required' => true, 'col' => 'col-12', 'help' => __('Crew yang sedang onboard tidak dapat di-blacklist.')])
                            @include('partials.field', ['name' => 'blacklisted_at', 'label' => __('Tanggal'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'reason', 'label' => __('Alasan'), 'type' => 'textarea', 'required' => true, 'col' => 'col-12'])
                        </div>
                        <div class="alert alert-warning small mt-3 mb-0">{{ __('Penempatan yang masih Diajukan/Disetujui untuk crew ini akan otomatis dibatalkan.') }}</div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Batal') }}</button><button class="btn btn-danger">{{ __('Simpan') }}</button></div>
                </form>
            </div>
        </div>
        @if ($errors->any())
            @push('scripts')<script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('blacklistModal')).show());</script>@endpush
        @endif
    @endcan
@endsection
