<?php

namespace App\Http\Requests\Crew;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrewFamilyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crews.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_next_of_kin' => $this->boolean('is_next_of_kin')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['required', Rule::in(Options::keys('relationship'))],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_next_of_kin' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => __('nama'), 'relationship' => __('hubungan'), 'birth_place' => __('tempat lahir'), 'birth_date' => __('tanggal lahir'), 'phone' => __('telepon'), 'address' => __('alamat')];
    }
}
