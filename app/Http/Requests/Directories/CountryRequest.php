<?php

namespace App\Http\Requests\Directories;

class CountryRequest extends MasterRequest
{
    protected string $module = 'countries';
    protected string $table = 'countries';

    public function rules(): array
    {
        return [
            'code'        => ['required', 'string', 'size:2', $this->unique('code')],
            'name'        => ['required', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'phone_code'  => ['nullable', 'string', 'max:10'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode ISO'), 'name' => __('nama negara'), 'nationality' => __('kewarganegaraan'), 'phone_code' => __('kode telepon')];
    }
}
