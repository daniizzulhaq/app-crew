@extends('layouts.app')

@php $isEdit = $fleet->exists; @endphp
@section('title', $isEdit ? __('Ubah Fleet') : __('Tambah Fleet'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Fleet').': '.$fleet->name : __('Tambah Fleet'),
        'breadcrumbs' => [__('Fleet Management') => null, 'Fleet / Vessel Group' => route('fleet.groups.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('fleet.groups.update', $fleet) : route('fleet.groups.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 1000px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'code', 'label' => __('Kode'), 'value' => $fleet->code, 'required' => true, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'name', 'label' => __('Nama Fleet'), 'value' => $fleet->name, 'required' => true, 'col' => 'col-md-5', 'placeholder' => __('mis. Fleet Tanker / SIN West')])
                    @include('partials.field', ['name' => 'manager_id', 'label' => 'Fleet Manager', 'type' => 'select', 'options' => $managers, 'value' => $fleet->manager_id, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'description', 'label' => __('Keterangan'), 'type' => 'textarea', 'value' => $fleet->description, 'col' => 'col-md-9', 'rows' => 2])
                    @include('partials.field', ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'value' => $fleet->is_active, 'col' => 'col-md-3'])

                    <div class="col-12">
                        <label class="form-label">{{ __('Kapal di fleet ini') }}</label>
                        @error('vessel_ids') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <div class="row g-1">
                            @foreach ($vessels as $v)
                                <div class="col-md-6 col-lg-4">
                                    <div class="form-check border rounded px-4 py-2 h-100">
                                        <input class="form-check-input" type="checkbox" name="vessel_ids[]" value="{{ $v->id }}" id="v{{ $v->id }}"
                                               @checked(in_array($v->id, array_map('intval', $selected)))>
                                        <label class="form-check-label small" for="v{{ $v->id }}">
                                            <strong>{{ $v->name }}</strong>
                                            @if ($v->fleet && $v->fleet_id !== $fleet->id)
                                                <span class="d-block text-warning">{{ __('Sekarang di :fleet (akan dipindah)', ['fleet' => $v->fleet->name]) }}</span>
                                            @elseif (! $v->fleet)
                                                <span class="d-block text-muted">{{ __('Tanpa Fleet') }}</span>
                                            @endif
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('fleet.groups.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
