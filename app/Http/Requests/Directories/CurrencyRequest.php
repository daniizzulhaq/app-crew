<?php

namespace App\Http\Requests\Directories;

class CurrencyRequest extends MasterRequest
{
    protected string $module = 'currencies';
    protected string $table = 'currencies';

    public function rules(): array
    {
        return [
            'code'        => ['required', 'string', 'size:3', $this->unique('code')],
            'name'        => ['required', 'string', 'max:100'],
            'symbol'      => ['nullable', 'string', 'max:10'],
            'rate_to_idr' => ['required', 'numeric', 'min:0.0001'],
            'is_active'   => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode'), 'name' => __('nama mata uang'), 'symbol' => __('simbol'), 'rate_to_idr' => __('kurs ke IDR')];
    }
}
