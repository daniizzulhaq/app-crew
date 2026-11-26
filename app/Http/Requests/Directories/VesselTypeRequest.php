<?php

namespace App\Http\Requests\Directories;

class VesselTypeRequest extends MasterRequest
{
    protected string $module = 'vessel-types';
    protected string $table = 'vessel_types';

    public function rules(): array
    {
        return [
            'code'        => ['required', 'string', 'max:20', $this->unique('code')],
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active'   => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode'), 'name' => __('nama'), 'description' => __('deskripsi')];
    }
}
