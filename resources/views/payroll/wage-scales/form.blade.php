@extends('layouts.app')

@php $isEdit = $item->exists; @endphp
@section('title', $isEdit ? __('Ubah Wage Scale') : __('Tambah Wage Scale'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Wage Scale') : __('Tambah Wage Scale'),
        'breadcrumbs' => ['Payroll' => null, 'Wage Scale' => route('payroll.wage-scales.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('payroll.wage-scales.update', $item) : route('payroll.wage-scales.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 900px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'rank_id', 'label' => 'Rank', 'type' => 'select', 'options' => $ranks, 'value' => $item->rank_id, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'principal_id', 'label' => 'Principal', 'type' => 'select', 'options' => $principals, 'value' => $item->principal_id, 'col' => 'col-md-4', 'empty' => __('Umum (semua principal)')])
                    @include('partials.field', ['name' => 'vessel_type_id', 'label' => __('Jenis Kapal'), 'type' => 'select', 'options' => $vesselTypes, 'value' => $item->vessel_type_id, 'col' => 'col-md-4', 'empty' => __('Semua jenis kapal')])
                    @include('partials.field', ['name' => 'currency_id', 'label' => __('Mata Uang'), 'type' => 'select', 'options' => $currencies, 'value' => $item->currency_id, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'effective_date', 'label' => __('Berlaku Mulai'), 'type' => 'date', 'value' => $item->effective_date, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'value' => $item->is_active, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'basic_wage', 'label' => __('Gaji Pokok / bulan'), 'type' => 'number', 'step' => '0.01', 'value' => $item->basic_wage, 'required' => true, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'fixed_overtime', 'label' => 'Fixed Overtime', 'type' => 'number', 'step' => '0.01', 'value' => $item->fixed_overtime, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'leave_pay', 'label' => 'Leave Pay', 'type' => 'number', 'step' => '0.01', 'value' => $item->leave_pay, 'col' => 'col-md-3'])
                    @include('partials.field', ['name' => 'other_allowance', 'label' => __('Tunjangan Lain'), 'type' => 'number', 'step' => '0.01', 'value' => $item->other_allowance, 'col' => 'col-md-3'])
                </div>
                <p class="form-text mt-3 mb-0">{{ __('Saat membuat kontrak, sistem memilih wage scale paling spesifik: principal + jenis kapal → principal → jenis kapal → umum.') }}</p>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('payroll.wage-scales.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
