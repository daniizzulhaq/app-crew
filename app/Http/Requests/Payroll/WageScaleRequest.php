<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WageScaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'wage-scales.create' : 'wage-scales.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'rank_id'         => ['required', 'exists:ranks,id',
                Rule::unique('wage_scales')->ignore($this->route('wage_scale'))
                    ->where(fn ($q) => $q->where('principal_id', $this->principal_id)->where('vessel_type_id', $this->vessel_type_id)
                        ->where('effective_date', $this->effective_date))],
            'principal_id'    => ['nullable', 'exists:principals,id'],
            'vessel_type_id'  => ['nullable', 'exists:vessel_types,id'],
            'currency_id'     => ['required', 'exists:currencies,id'],
            'basic_wage'      => ['required', 'numeric', 'min:0'],
            'fixed_overtime'  => ['nullable', 'numeric', 'min:0'],
            'leave_pay'       => ['nullable', 'numeric', 'min:0'],
            'other_allowance' => ['nullable', 'numeric', 'min:0'],
            'effective_date'  => ['required', 'date'],
            'is_active'       => ['boolean'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if ($key === null) {
            foreach (['fixed_overtime', 'leave_pay', 'other_allowance'] as $f) {
                $data[$f] = $data[$f] ?? 0;
            }
        }

        return $data;
    }

    public function attributes(): array
    {
        return [
            'rank_id' => 'rank', 'principal_id' => 'principal', 'vessel_type_id' => __('jenis kapal'), 'currency_id' => __('mata uang'),
            'basic_wage' => __('gaji pokok'), 'fixed_overtime' => 'fixed overtime', 'leave_pay' => 'leave pay', 'other_allowance' => __('tunjangan lain'),
            'effective_date' => __('tanggal berlaku'),
        ];
    }

    public function messages(): array
    {
        return ['rank_id.unique' => __('Wage scale untuk kombinasi rank, principal, jenis kapal dan tanggal berlaku ini sudah ada.')];
    }
}
