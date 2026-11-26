<?php

namespace App\Http\Requests\Crew;

use Illuminate\Foundation\Http\FormRequest;

class CrewBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crews.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_primary' => $this->boolean('is_primary')]);
    }

    public function rules(): array
    {
        return [
            'bank_id'        => ['required', 'exists:banks,id'],
            'currency_id'    => ['nullable', 'exists:currencies,id'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_name'   => ['required', 'string', 'max:150'],
            'branch'         => ['nullable', 'string', 'max:100'],
            'is_primary'     => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['bank_id' => 'bank', 'currency_id' => __('mata uang'), 'account_number' => __('nomor rekening'), 'account_name' => __('nama pemilik rekening'), 'branch' => __('cabang')];
    }
}
