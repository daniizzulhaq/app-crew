<?php

namespace App\Http\Requests\Crew;

use App\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrewDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crews.edit');
    }

    /** Jenis seumur hidup (tanpa masa berlaku): tanggal berlaku selalu dikosongkan. */
    protected function prepareForValidation(): void
    {
        if (DocumentType::find($this->document_type_id)?->has_expiry === false) {
            $this->merge(['expiry_date' => null]);
        }
    }

    public function rules(): array
    {
        $type = DocumentType::find($this->document_type_id);

        return [
            'document_type_id' => ['required', 'exists:document_types,id'],
            'number' => ['required', 'string', 'max:100'],
            'issue_place' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'expiry_date' => [$type?->has_expiry ? 'required' : 'nullable', 'date', Rule::when($this->filled('issue_date'), ['after_or_equal:issue_date'])],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'document_type_id' => __('jenis dokumen'), 'number' => __('nomor dokumen'), 'issue_place' => __('tempat terbit'), 'issue_date' => __('tanggal terbit'),
            'expiry_date' => __('tanggal berlaku'), 'file' => 'file', 'notes' => __('catatan'),
        ];
    }
}
