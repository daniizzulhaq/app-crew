<?php

namespace App\Http\Requests\Directories;

use Illuminate\Foundation\Http\FormRequest;

class CertificateMatrixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('certificate-matrix.edit');
    }

    public function rules(): array
    {
        return [
            'matrix'     => ['array'],
            'matrix.*'   => ['array'],
            'matrix.*.*' => ['integer', 'exists:certificate_types,id'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $rankIds = array_keys($this->input('matrix', []));
            if ($rankIds && \App\Models\Rank::whereIn('id', $rankIds)->count() !== count($rankIds)) {
                $v->errors()->add('matrix', __('Terdapat rank yang tidak valid.'));
            }
        });
    }
}
