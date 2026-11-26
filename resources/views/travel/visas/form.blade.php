@extends('travel.partials.item-form')

@section('item-fields')
    @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew', 'type' => 'select', 'options' => $crews, 'value' => $item->crew_id, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'travel_request_id', 'label' => __('Travel Request (opsional)'), 'type' => 'select', 'options' => $travelRequests, 'value' => $item->travel_request_id, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'country_id', 'label' => __('Negara'), 'type' => 'select', 'options' => $countries, 'value' => $item->country_id, 'required' => true, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'visa_type', 'label' => __('Jenis Visa'), 'value' => $item->visa_type, 'col' => 'col-md-4', 'placeholder' => __('mis. C1/D Crew, Transit')])
    @include('partials.field', ['name' => 'visa_number', 'label' => __('Nomor Visa'), 'value' => $item->visa_number, 'required' => true, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'issue_date', 'label' => __('Tanggal Terbit'), 'type' => 'date', 'value' => $item->issue_date, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'expiry_date', 'label' => __('Berlaku Sampai'), 'type' => 'date', 'value' => $item->expiry_date, 'required' => true, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'currency_id', 'label' => __('Mata Uang'), 'type' => 'select', 'options' => $currencies, 'value' => $item->currency_id, 'required' => true, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'cost', 'label' => __('Biaya'), 'type' => 'number', 'step' => '0.01', 'value' => $item->cost ?? 0, 'required' => true, 'col' => 'col-md-3'])
    @include('partials.field', ['name' => 'file', 'label' => __('File Visa'), 'type' => 'file', 'fileUrl' => $item->file_url, 'col' => 'col-md-6'])
@endsection
