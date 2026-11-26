<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Komponen lain-lain (tambahan) atau potongan pada item payroll. */
class PayrollLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payrolls.edit');
    }

    public function rules(): array
    {
        return [
            'type'        => ['required', Rule::in(['addition', 'deduction'])],
            'description' => ['required', 'string', 'max:255'],
            'amount'      => ['required', 'numeric', 'min:0.01'],
        ];
    }

    public function attributes(): array
    {
        return ['type' => __('jenis'), 'description' => __('keterangan'), 'amount' => __('nominal')];
    }
}
