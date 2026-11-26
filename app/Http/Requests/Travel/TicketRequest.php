<?php

namespace App\Http\Requests\Travel;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'tickets.create' : 'tickets.edit');
    }

    public function rules(): array
    {
        return [
            'travel_request_id' => ['required', Rule::exists('travel_requests', 'id')->whereNot('status', 'cancelled')],
            'vendor_id'         => ['nullable', Rule::exists('vendors', 'id')->where('type', 'travel_agent')],
            'transport_type'    => ['required', Rule::in(Options::keys('transport_type'))],
            'carrier'           => ['required', 'string', 'max:100'],
            'flight_number'     => ['nullable', 'string', 'max:30'],
            'booking_code'      => ['nullable', 'string', 'max:30'],
            'departure_place'   => ['required', 'string', 'max:150'],
            'arrival_place'     => ['required', 'string', 'max:150'],
            'departure_at'      => ['required', 'date'],
            'arrival_at'        => ['nullable', 'date', 'after:departure_at'],
            'currency_id'       => ['required', 'exists:currencies,id'],
            'price'             => ['required', 'numeric', 'min:0'],
            'file'              => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'travel_request_id' => 'travel request', 'vendor_id' => 'travel agent', 'transport_type' => __('jenis transportasi'), 'carrier' => 'maskapai/operator',
            'flight_number' => __('nomor penerbangan'), 'booking_code' => __('kode booking'), 'departure_place' => __('berangkat dari'), 'arrival_place' => __('tiba di'),
            'departure_at' => __('jadwal berangkat'), 'arrival_at' => __('jadwal tiba'), 'currency_id' => __('mata uang'), 'price' => __('harga'), 'file' => 'e-ticket',
        ];
    }
}
