<?php

namespace App\Http\Requests\Directories;

class PortRequest extends MasterRequest
{
    protected string $module = 'ports';
    protected string $table = 'ports';

    public function rules(): array
    {
        return [
            'code'       => ['required', 'string', 'max:10', $this->unique('code')],
            'name'       => ['required', 'string', 'max:100'],
            'country_id' => ['required', 'exists:countries,id'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode UN/LOCODE'), 'name' => __('nama pelabuhan'), 'country_id' => __('negara')];
    }
}
