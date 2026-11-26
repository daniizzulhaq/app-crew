<?php

namespace App\Http\Requests\Directories;

use App\Support\Options;
use Illuminate\Validation\Rule;

class CertificateTypeRequest extends MasterRequest
{
    protected string $module = 'certificate-types';
    protected string $table = 'certificate_types';

    public function rules(): array
    {
        return [
            'code'            => ['required', 'string', 'max:30', $this->unique('code')],
            'name'            => ['required', 'string', 'max:150'],
            'category'        => ['required', Rule::in(Options::keys('certificate_category'))],
            'has_expiry'      => ['boolean'],
            'validity_months' => ['nullable', 'integer', 'min:1', 'max:240', 'required_if:has_expiry,true'],
            'is_active'       => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode'), 'name' => __('nama sertifikat'), 'category' => __('kategori'), 'validity_months' => __('masa berlaku'), 'has_expiry' => __('punya masa berlaku')];
    }

    public function messages(): array
    {
        return ['validity_months.required_if' => __('Masa berlaku wajib diisi jika sertifikat memiliki masa berlaku.')];
    }
}
