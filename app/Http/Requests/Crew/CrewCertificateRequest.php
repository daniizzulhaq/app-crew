<?php

namespace App\Http\Requests\Crew;

use App\Models\CertificateType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrewCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crews.edit');
    }

    /** Jenis seumur hidup (tanpa masa berlaku): tanggal berlaku selalu dikosongkan. */
    protected function prepareForValidation(): void
    {
        if (CertificateType::find($this->certificate_type_id)?->has_expiry === false) {
            $this->merge(['expiry_date' => null]);
        }
    }

    public function rules(): array
    {
        $type = CertificateType::find($this->certificate_type_id);

        return [
            'certificate_type_id' => ['required', 'exists:certificate_types,id'],
            'number' => ['required', 'string', 'max:100'],
            'issuer' => ['nullable', 'string', 'max:150'],
            'issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'expiry_date' => [$type?->has_expiry ? 'required' : 'nullable', 'date', Rule::when($this->filled('issue_date'), ['after_or_equal:issue_date'])],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'certificate_type_id' => __('jenis sertifikat'), 'number' => __('nomor sertifikat'), 'issuer' => __('penerbit'), 'issue_date' => __('tanggal terbit'),
            'expiry_date' => __('tanggal berlaku'), 'file' => 'file', 'notes' => __('catatan'),
        ];
    }
}
