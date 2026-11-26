@extends('travel.partials.item-form')

@section('item-fields')
    @include('partials.field', ['name' => 'travel_request_id', 'label' => 'Travel Request', 'type' => 'select', 'options' => $travelRequests, 'value' => $item->travel_request_id, 'required' => true, 'col' => 'col-md-8'])
    @include('partials.field', ['name' => 'vendor_id', 'label' => __('Vendor Hotel'), 'type' => 'select', 'options' => $hotels, 'value' => $item->vendor_id, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'hotel_name', 'label' => __('Nama Hotel'), 'value' => $item->hotel_name, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'check_in', 'label' => 'Check In', 'type' => 'date', 'value' => $item->check_in, 'required' => true, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'check_out', 'label' => 'Check Out', 'type' => 'date', 'value' => $item->check_out, 'required' => true, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'currency_id', 'label' => __('Mata Uang'), 'type' => 'select', 'options' => $currencies, 'value' => $item->currency_id, 'required' => true, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'cost', 'label' => __('Total Biaya'), 'type' => 'number', 'step' => '0.01', 'value' => $item->cost, 'required' => true, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'value' => $item->notes, 'col' => 'col-md-6'])
@endsection
