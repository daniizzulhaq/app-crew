@extends('layouts.app')

@section('title', 'Fleet / Vessel Group')

@include('fleet.partials.styles')

@section('page-actions')
    @can('fleets.create')
        <a href="{{ route('fleet.groups.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah Fleet') }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', [
        'title' => 'Fleet / Vessel Group',
        'breadcrumbs' => [__('Fleet Management') => null, 'Fleet / Vessel Group' => null],
    ])

    <div class="alert alert-light border small py-2">
        <i class="bi bi-info-circle me-1"></i>{{ __('Kapal dikelompokkan ke dalam fleet. Fleet Manager otomatis bisa melihat semua kapal di fleet-nya. Penanggung jawab per kapal (Crew Operator, Superintendent) diatur di menu PIC Kapal.') }}
    </div>

    @if ($unassigned->isNotEmpty())
        <div class="alert alert-warning small py-2">
            <i class="bi bi-exclamation-triangle me-1"></i>{{ __(':count kapal aktif belum masuk fleet:', ['count' => $unassigned->count()]) }}
            <strong>{{ $unassigned->pluck('name')->implode(', ') }}</strong>
        </div>
    @endif

    <div class="row g-3">
        @forelse ($fleets as $f)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 mgr-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-semibold">{{ $f->name }} @unless ($f->is_active)<span class="badge badge-secondary">{{ __('Nonaktif') }}</span>@endunless</div>
                                <div class="small text-muted">{{ $f->code }}</div>
                            </div>
                            <span class="badge badge-primary">{{ trans_choice(':count kapal', $f->vessels->count(), ['count' => $f->vessels->count()]) }}</span>
                        </div>
                        <div class="small mb-2">
                            <i class="bi bi-person-badge text-muted me-1"></i>{{ __('Fleet Manager:') }}
                            <strong>{{ $f->manager?->name ?? '—' }}</strong>
                        </div>
                        @if ($f->description)<div class="small text-muted mb-2">{{ $f->description }}</div>@endif
                        @forelse ($f->vessels as $v)
                            <a href="{{ route('fleet.vessel', $v) }}" class="vessel-chip"><i class="bi bi-water"></i>{{ $v->name }} <span class="text-muted">({{ $v->onboard_assignments_count }})</span></a>
                        @empty
                            <div class="small text-muted">{{ __('Belum ada kapal.') }}</div>
                        @endforelse
                    </div>
                    @canany(['fleets.edit', 'fleets.delete'])
                        <div class="card-footer bg-white d-flex gap-2 justify-content-end">
                            @can('fleets.edit')
                                <a href="{{ route('fleet.groups.edit', $f) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah') }}</a>
                            @endcan
                            @can('fleets.delete')
                                <form method="POST" action="{{ route('fleet.groups.destroy', $f) }}" data-confirm="{{ __('Hapus fleet ini? Kapal di dalamnya tidak ikut terhapus.') }}" data-confirm-button="{{ __('Hapus fleet') }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-light btn-sm text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endcan
                        </div>
                    @endcanany
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="empty-state"><i class="bi bi-collection"></i>{{ __('Belum ada fleet.') }}</div></div></div>
        @endforelse
    </div>
@endsection
