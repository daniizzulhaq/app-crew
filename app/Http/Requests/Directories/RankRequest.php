<?php

namespace App\Http\Requests\Directories;

use App\Support\Options;
use Illuminate\Validation\Rule;

class RankRequest extends MasterRequest
{
    protected string $module = 'ranks';
    protected string $table = 'ranks';

    public function rules(): array
    {
        return [
            'code'       => ['required', 'string', 'max:20', $this->unique('code')],
            'name'       => ['required', 'string', 'max:100'],
            'department' => ['required', Rule::in(Options::keys('department'))],
            'is_officer' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active'  => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode'), 'name' => __('nama jabatan'), 'department' => __('departemen'), 'sort_order' => __('urutan')];
    }
}
