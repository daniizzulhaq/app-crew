<?php

namespace App\Http\Requests\Travel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HotelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'hotels.create' : 'hotels.edit');
    }

    public function rules(): array
    {
        return [
            'travel_request_id' => ['required', Rule::exists('travel_requests', 'id')->whereNot('status', 'cancelled')],
            'vendor_id'         => ['nullable', Rule::exists('vendors', 'id')->where('type', 'hotel')],
            'hotel_name'        => ['required', 'string', 'max:150'],
            'check_in'          => ['required', 'date'],
            'check_out'         => ['required', 'date', 'after:check_in'],
            'currency_id'       => ['required', 'exists:currencies,id'],
            'cost'              => ['required', 'numeric', 'min:0'],
            'notes'             => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['travel_request_id' => 'travel request', 'vendor_id' => __('vendor hotel'), 'hotel_name' => __('nama hotel'), 'check_in' => 'check in', 'check_out' => 'check out', 'currency_id' => __('mata uang'), 'cost' => __('biaya'), 'notes' => __('catatan')];
    }
}
