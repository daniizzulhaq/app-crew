<?php

namespace App\Http\Requests\Directories;

class BankRequest extends MasterRequest
{
    protected string $module = 'banks';
    protected string $table = 'banks';

    public function rules(): array
    {
        return [
            'code'       => ['nullable', 'string', 'max:20'],
            'name'       => ['required', 'string', 'max:150', $this->unique('name')],
            'swift_code' => ['nullable', 'string', 'max:20'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'is_active'  => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode bank'), 'name' => __('nama bank'), 'swift_code' => 'SWIFT code', 'country_id' => __('negara')];
    }
}
