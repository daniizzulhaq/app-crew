<?php

namespace App\Http\Requests\Services;

use Illuminate\Foundation\Http\FormRequest;

class SignOnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sign-on-off.create') || $this->user()->can('sign-on-off.edit');
    }

    public function rules(): array
    {
        return [
            'sign_on_date'    => ['required', 'date', 'before_or_equal:today'],
            'sign_on_port_id' => ['required', 'exists:ports,id'],
        ];
    }

    public function attributes(): array
    {
        return ['sign_on_date' => __('tanggal sign on'), 'sign_on_port_id' => __('pelabuhan sign on')];
    }
}
