<?php

namespace App\Http\Requests\Training;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainingCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'courses.create' : 'courses.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active'), 'code' => strtoupper((string) $this->code)]);
    }

    public function rules(): array
    {
        return [
            'code'                => ['required', 'string', 'max:30', Rule::unique('training_courses', 'code')->ignore($this->route('course'))],
            'name'                => ['required', 'string', 'max:150'],
            'vendor_id'           => ['nullable', Rule::exists('vendors', 'id')->where('type', 'training_center')],
            'duration_days'       => ['required', 'integer', 'between:1,180'],
            'certificate_type_id' => ['nullable', 'exists:certificate_types,id'],
            'description'         => ['nullable', 'string', 'max:2000'],
            'is_active'           => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => __('kode'), 'name' => __('nama training'), 'vendor_id' => __('penyelenggara'), 'duration_days' => __('durasi'), 'certificate_type_id' => __('sertifikat yang dihasilkan'), 'description' => __('deskripsi')];
    }
}
