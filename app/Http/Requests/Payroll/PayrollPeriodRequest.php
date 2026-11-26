<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payrolls.create');
    }

    public function rules(): array
    {
        return [
            'year'  => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12',
                Rule::unique('payroll_periods', 'month')->where('year', $this->year)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['year' => __('tahun'), 'month' => __('bulan'), 'notes' => __('catatan')];
    }

    public function messages(): array
    {
        return ['month.unique' => __('Payroll untuk periode ini sudah ada.')];
    }
}
