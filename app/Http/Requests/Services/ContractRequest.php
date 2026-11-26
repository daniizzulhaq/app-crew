<?php

namespace App\Http\Requests\Services;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('contracts.create') || $this->user()->can('contracts.edit');
    }

    public function rules(): array
    {
        $assignment = $this->route('assignment');

        return [
            'contract_no'     => ['nullable', 'string', 'max:40', Rule::unique('contracts', 'contract_no')->ignore($assignment?->contract?->id)],
            'duration_months' => ['required', 'integer', 'between:1,24'],
            'start_date'      => ['required', 'date'],
            'end_date'        => ['nullable', 'date', 'after:start_date'],
            'currency_id'     => ['required', 'exists:currencies,id'],
            'basic_wage'      => ['required', 'numeric', 'min:0'],
            'fixed_overtime'  => ['nullable', 'numeric', 'min:0'],
            'leave_pay'       => ['nullable', 'numeric', 'min:0'],
            'other_allowance' => ['nullable', 'numeric', 'min:0'],
            'file'            => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'notes'           => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if ($key === null) {
            foreach (['fixed_overtime', 'leave_pay', 'other_allowance'] as $f) {
                $data[$f] = $data[$f] ?? 0;
            }
            unset($data['file']);
            if (empty($data['contract_no'])) {
                unset($data['contract_no']);
            }
        }

        return $data;
    }

    public function attributes(): array
    {
        return [
            'contract_no' => __('nomor kontrak'), 'duration_months' => __('durasi'), 'start_date' => __('tanggal mulai'), 'end_date' => __('tanggal selesai'),
            'currency_id' => __('mata uang'), 'basic_wage' => __('gaji pokok'), 'fixed_overtime' => 'fixed overtime', 'leave_pay' => 'leave pay',
            'other_allowance' => __('tunjangan lain'), 'file' => __('file kontrak'),
        ];
    }
}
