@extends('layouts.app')

@php $isEdit = $item->exists; $locked = $isEdit && (float) $item->paid_amount > 0; @endphp
@section('title', $isEdit ? __('Ubah Kasbon') : __('Catat Kasbon'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Kasbon ').$item->advance_no : __('Catat Kasbon'),
        'breadcrumbs' => ['Payroll' => null, 'Cash Advance' => route('payroll.cash-advances.index'), ($isEdit ? __('Ubah') : __('Baru')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('payroll.cash-advances.update', $item) : route('payroll.cash-advances.store') }}" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        @if ($locked)
            <input type="hidden" name="crew_id" value="{{ $item->crew_id }}"><input type="hidden" name="currency_id" value="{{ $item->currency_id }}">
        @endif
        <div class="card" style="max-width: 800px">
            <div class="card-body">
                <div class="row g-3">
                    @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew', 'type' => 'select', 'options' => $crews, 'value' => $item->crew_id, 'required' => true, 'col' => 'col-12', 'disabled' => $locked])
                    @include('partials.field', ['name' => 'advance_date', 'label' => __('Tanggal'), 'type' => 'date', 'value' => $item->advance_date, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'currency_id', 'label' => __('Mata Uang'), 'type' => 'select', 'options' => $currencies, 'value' => $item->currency_id, 'required' => true, 'col' => 'col-md-4', 'disabled' => $locked, 'help' => __('Samakan dengan mata uang gaji agar terpotong otomatis')])
                    @include('partials.field', ['name' => 'amount', 'label' => __('Nominal'), 'type' => 'number', 'step' => '0.01', 'value' => $item->amount, 'required' => true, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'reason', 'label' => __('Keperluan'), 'value' => $item->reason, 'required' => true, 'col' => 'col-12'])
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                <a href="{{ route('payroll.cash-advances.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
            </div>
        </div>
    </form>
@endsection
