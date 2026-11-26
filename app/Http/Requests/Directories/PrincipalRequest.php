<?php

namespace App\Http\Requests\Directories;

class PrincipalRequest extends MasterRequest
{
    protected string $module = 'principals';
    protected string $table = 'principals';

    public function rules(): array
    {
        return [
            'code'           => ['required', 'string', 'max:20', $this->unique('code')],
            'name'           => ['required', 'string', 'max:150'],
            'country_id'     => ['nullable', 'exists:countries,id'],
            'address'        => ['nullable', 'string', 'max:1000'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'email'          => ['nullable', 'email', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:50'],
            'is_active'      => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode'), 'name' => __('nama principal'), 'country_id' => __('negara'), 'address' => __('alamat'), 'contact_person' => __('kontak'), 'phone' => __('telepon')];
    }
}
