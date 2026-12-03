<?php

namespace App\Http\Requests\Crew;

use App\Support\ApplicantExperience;
use Illuminate\Foundation\Http\FormRequest;

class ApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'applicants.create' : 'applicants.edit');
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'applied_rank_id' => ['required', 'exists:ranks,id'],
            'nationality_id' => ['nullable', 'exists:countries,id'],
            'address' => ['nullable', 'string', 'max:1000'],
            'experience_summary' => ['nullable', 'string', 'max:3000'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'applied_at' => ['required', 'date'],
            'interview_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + ApplicantExperience::rules();
    }

    public function attributes(): array
    {
        return [
            'full_name' => __('nama lengkap'), 'birth_date' => __('tanggal lahir'), 'birth_place' => __('tempat lahir'), 'applied_rank_id' => __('rank dilamar'),
            'nationality_id' => __('kewarganegaraan'), 'address' => __('alamat'), 'experience_summary' => __('ringkasan pengalaman'), 'cv' => __('file CV'),
            'applied_at' => __('tanggal melamar'), 'interview_at' => __('jadwal interview'), 'notes' => __('catatan'),
        ] + ApplicantExperience::attributes();
    }

    protected function prepareForValidation(): void
    {
        if ($this->boolean('experience_entries_present') && ! $this->has('experience_entries')) {
            $this->merge(['experience_entries' => []]);
        }
        if (is_array($this->input('experience_entries'))) {
            $this->merge(['experience_entries' => array_filter($this->input('experience_entries'), function ($row) {
                return ! is_array($row) || count(array_filter($row, fn ($value) => $value !== null && $value !== '')) > 0;
            })]);
        }
    }
}
