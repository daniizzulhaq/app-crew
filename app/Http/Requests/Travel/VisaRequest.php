<?php

namespace App\Http\Requests\Travel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VisaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'visas.create' : 'visas.edit');
    }

    public function rules(): array
    {
        return [
            'crew_id'           => ['required', 'exists:crews,id'],
            'travel_request_id' => ['nullable', Rule::exists('travel_requests', 'id')->where('crew_id', $this->crew_id)],
            'country_id'        => ['required', 'exists:countries,id'],
            'visa_type'         => ['nullable', 'string', 'max:50'],
            'visa_number'       => ['required', 'string', 'max:50'],
            'issue_date'        => ['nullable', 'date'],
            'expiry_date'       => ['required', 'date', 'after:issue_date'],
            'currency_id'       => ['required', 'exists:currencies,id'],
            'cost'              => ['required', 'numeric', 'min:0'],
            'file'              => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'crew_id' => 'crew', 'travel_request_id' => 'travel request', 'country_id' => __('negara'), 'visa_type' => __('jenis visa'), 'visa_number' => __('nomor visa'),
            'issue_date' => __('tanggal terbit'), 'expiry_date' => __('berlaku sampai'), 'currency_id' => __('mata uang'), 'cost' => __('biaya'), 'file' => __('file visa'),
        ];
    }
}
