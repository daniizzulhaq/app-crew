<?php

namespace App\Http\Requests\Vessels;

use Illuminate\Foundation\Http\FormRequest;

class ManningScaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manning-scales.edit');
    }

    public function rules(): array
    {
        return [
            'scales'   => ['array'],
            'scales.*' => ['nullable', 'integer', 'min:0', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return ['scales.*' => __('jumlah kru')];
    }
}
