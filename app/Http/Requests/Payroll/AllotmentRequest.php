<?php

namespace App\Http\Requests\Payroll;

use App\Models\Allotment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AllotmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'allotments.create' : 'allotments.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'crew_id'        => ['required', 'exists:crews,id'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'relationship'   => ['nullable', 'string', 'max:50'],
            'bank_id'        => ['required', 'exists:banks,id'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_name'   => ['required', 'string', 'max:150'],
            'type'           => ['required', Rule::in(['fixed', 'percentage'])],
            'value'          => ['required', 'numeric', 'min:0.01', $this->type === 'percentage' ? 'max:100' : 'max:999999999'],
            'is_active'      => ['boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($this->type !== 'percentage' || ! $this->is_active) {
                return;
            }
            $total = Allotment::where('crew_id', $this->crew_id)->where('type', 'percentage')->where('is_active', true)
                ->when($this->route('allotment'), fn ($q, $a) => $q->where('id', '!=', is_object($a) ? $a->id : $a))
                ->sum('value');
            if ($total + (float) $this->value > 100) {
                $v->errors()->add('value', __('Total allotment persentase crew ini melebihi 100% (sudah :total%).', ['total' => (float) $total]));
            }
        });
    }

    public function attributes(): array
    {
        return [
            'crew_id' => 'crew', 'recipient_name' => __('nama penerima'), 'relationship' => __('hubungan'), 'bank_id' => 'bank',
            'account_number' => __('nomor rekening'), 'account_name' => __('nama pemilik rekening'), 'type' => __('jenis'), 'value' => __('nilai'),
        ];
    }
}
