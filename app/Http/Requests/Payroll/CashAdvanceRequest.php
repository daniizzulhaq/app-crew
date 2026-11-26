<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;

class CashAdvanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'cash-advances.create' : 'cash-advances.edit');
    }

    public function rules(): array
    {
        $advance = $this->route('cash_advance');

        return [
            'crew_id'      => ['required', 'exists:crews,id'],
            'advance_date' => ['required', 'date', 'before_or_equal:today'],
            'currency_id'  => ['required', 'exists:currencies,id'],
            'amount'       => ['required', 'numeric', 'min:'.max(0.01, (float) ($advance?->paid_amount ?? 0))],
            'reason'       => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['crew_id' => 'crew', 'advance_date' => __('tanggal kasbon'), 'currency_id' => __('mata uang'), 'amount' => __('nominal'), 'reason' => __('keperluan')];
    }
}
