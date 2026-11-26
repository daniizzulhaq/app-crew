<?php

namespace App\Http\Requests\Directories;

class DocumentTypeRequest extends MasterRequest
{
    protected string $module = 'document-types';
    protected string $table = 'document_types';

    public function rules(): array
    {
        return [
            'code'         => ['required', 'string', 'max:30', $this->unique('code')],
            'name'         => ['required', 'string', 'max:150'],
            'has_expiry'   => ['boolean'],
            'is_mandatory' => ['boolean'],
            'is_active'    => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode'), 'name' => __('nama dokumen')];
    }
}
