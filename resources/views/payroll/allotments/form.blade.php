@extends('layouts.app')

@php $isEdit = $item->exists; @endphp
@section('title', $isEdit ? __('Ubah Allotment') : __('Tambah Allotment'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Allotment') : __('Tambah Allotment'),
        'breadcrumbs' => ['Payroll' => null, 'Allotment' => route('payroll.allotments.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('payroll.allotments.update', $item) : route('payroll.allotments.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="card" style="max-width: 900px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew', 'type' => 'select', 'options' => $crews, 'value' => $item->crew_id, 'required' => true, 'col' => 'col-12'])
                    @include('partials.field', ['name' => 'recipient_name', 'label' => __('Nama Penerima'), 'value' => $item->recipient_name, 'required' => true, 'col' => 'col-md-6'])
                    @include('partials.field', ['name' => 'relationship', 'label' => __('Hubungan'), 'value' => $item->relationship, 'col' => 'col-md-6', 'placeholder' => __('mis. Istri')])
                    @include('partials.field', ['name' => 'bank_id', 'label' => 'Bank', 'type' => 'select', 'options' => $banks, 'value' => $item->bank_id, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'account_number', 'label' => __('Nomor Rekening'), 'value' => $item->account_number, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'account_name', 'label' => __('Atas Nama'), 'value' => $item->account_name, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'type', 'label' => __('Jenis'), 'type' => 'select', 'options' => \App\Support\Options::get('allotment_type'), 'value' => $item->type, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'value', 'label' => __('Nilai (nominal atau %)'), 'type' => 'number', 'step' => '0.01', 'value' => $item->value, 'required' => true, 'col' => 'col-md-4', 'help' => __('Nominal dalam mata uang gaji crew')])
                    @include('partials.field', ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'value' => $item->is_active, 'col' => 'col-md-4'])
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('payroll.allotments.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
