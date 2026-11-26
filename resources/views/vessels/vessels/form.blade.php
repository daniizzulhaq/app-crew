@extends('layouts.app')

@php $isEdit = $vessel->exists; @endphp
@section('title', $isEdit ? __('Ubah Kapal') : __('Tambah Kapal'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Kapal: ').$vessel->name : __('Tambah Kapal'),
        'breadcrumbs' => ['Vessels' => null, 'Vessel List' => route('vessels.vessels.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('vessels.vessels.update', $vessel) : route('vessels.vessels.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 1000px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'name', 'label' => __('Nama Kapal'), 'value' => $vessel->name, 'required' => true, 'col' => 'col-md-6'])
                    @include('partials.field', ['name' => 'imo_number', 'label' => __('Nomor IMO'), 'value' => $vessel->imo_number, 'required' => true, 'col' => 'col-md-3', 'help' => __('7 digit angka')])
                    @include('partials.field', ['name' => 'call_sign', 'label' => 'Call Sign', 'value' => $vessel->call_sign, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'vessel_type_id', 'label' => __('Jenis Kapal'), 'type' => 'select', 'options' => $vesselTypes, 'value' => $vessel->vessel_type_id, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'principal_id', 'label' => 'Principal', 'type' => 'select', 'options' => $principals, 'value' => $vessel->principal_id, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'flag_country_id', 'label' => __('Bendera'), 'type' => 'select', 'options' => $countries, 'value' => $vessel->flag_country_id, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'gt', 'label' => 'GT', 'type' => 'number', 'value' => $vessel->gt, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'dwt', 'label' => 'DWT', 'type' => 'number', 'value' => $vessel->dwt, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'year_built', 'label' => __('Tahun Pembuatan'), 'type' => 'number', 'value' => $vessel->year_built, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => \App\Support\Options::get('vessel_status'), 'value' => $vessel->status, 'required' => true, 'col' => 'col-md-3'])
                    @can('vessel-pics.edit')
                        @include('partials.field', ['name' => 'fleet_id', 'label' => 'Fleet / Vessel Group', 'type' => 'select', 'options' => $fleets, 'value' => $vessel->fleet_id, 'col' => 'col-md-6', 'help' => __('Kapal otomatis dikelola Fleet Manager dari fleet ini. PIC lain (Crew Operator, Superintendent) diatur di menu PIC Kapal.')])
                    @endcan
                    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'type' => 'textarea', 'value' => $vessel->notes, 'col' => 'col-12'])
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ $isEdit ? route('vessels.vessels.show', $vessel) : route('vessels.vessels.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
