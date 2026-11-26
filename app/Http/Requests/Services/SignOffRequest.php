<?php

namespace App\Http\Requests\Services;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SignOffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sign-on-off.create') || $this->user()->can('sign-on-off.edit');
    }

    public function rules(): array
    {
        return [
            'sign_off_date'    => ['required', 'date', 'before_or_equal:today'],
            'sign_off_port_id' => ['required', 'exists:ports,id'],
            'sign_off_reason'  => ['required', Rule::in(Options::keys('sign_off_reason'))],
        ];
    }

    public function attributes(): array
    {
        return ['sign_off_date' => __('tanggal sign off'), 'sign_off_port_id' => __('pelabuhan sign off'), 'sign_off_reason' => __('alasan sign off')];
    }
}
