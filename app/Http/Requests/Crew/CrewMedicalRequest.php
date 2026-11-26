<?php

namespace App\Http\Requests\Crew;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrewMedicalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crews.edit');
    }

    public function rules(): array
    {
        return [
            'vendor_id'          => ['nullable', Rule::exists('vendors', 'id')->where('type', 'medical_clinic')],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'exam_date'          => ['required', 'date', 'before_or_equal:today'],
            'expiry_date'        => ['required', 'date', 'after:exam_date'],
            'result'             => ['required', Rule::in(Options::keys('medical_result'))],
            'file'               => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes'              => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'vendor_id' => __('klinik'), 'certificate_number' => __('nomor sertifikat medical'), 'exam_date' => __('tanggal pemeriksaan'),
            'expiry_date' => __('tanggal berlaku'), 'result' => __('hasil'), 'notes' => __('catatan'),
        ];
    }
}
