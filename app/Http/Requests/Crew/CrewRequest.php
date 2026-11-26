<?php

namespace App\Http\Requests\Crew;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'crews.create' : 'crews.edit');
    }

    public function rules(): array
    {
        $crew = $this->route('crew');

        return [
            'full_name'        => ['required', 'string', 'max:150'],
            'gender'           => ['required', Rule::in(Options::keys('gender'))],
            'birth_place'      => ['nullable', 'string', 'max:100'],
            'birth_date'       => ['required', 'date', 'before:-17 years'],
            'nationality_id'   => ['nullable', 'exists:countries,id'],
            'religion'         => ['nullable', Rule::in(Options::keys('religion'))],
            'marital_status'   => ['nullable', Rule::in(Options::keys('marital_status'))],
            'id_card_number'   => ['nullable', 'string', 'max:30', Rule::unique('crews', 'id_card_number')->ignore($crew?->id)],
            'address'          => ['nullable', 'string', 'max:1000'],
            'city'             => ['nullable', 'string', 'max:100'],
            'phone'            => ['nullable', 'string', 'max:30'],
            'email'            => ['nullable', 'email', 'max:255'],
            'rank_id'          => ['required', 'exists:ranks,id'],
            // Status onboard/blacklist dikelola lewat penempatan & blacklist, bukan diubah manual
            'status'           => ['required', Rule::in(['standby', 'leave', 'inactive'])],
            'height_cm'        => ['nullable', 'integer', 'between:100,250'],
            'weight_kg'        => ['nullable', 'integer', 'between:30,250'],
            'boiler_suit_size' => ['nullable', 'string', 'max:10'],
            'shoe_size'        => ['nullable', 'string', 'max:10'],
            'photo'            => ['nullable', 'image', 'max:2048'],
            'joined_at'        => ['nullable', 'date'],
            'notes'            => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => __('nama lengkap'), 'gender' => __('jenis kelamin'), 'birth_place' => __('tempat lahir'), 'birth_date' => __('tanggal lahir'),
            'nationality_id' => __('kewarganegaraan'), 'religion' => __('agama'), 'marital_status' => __('status pernikahan'), 'id_card_number' => __('NIK'),
            'address' => __('alamat'), 'city' => __('kota'), 'rank_id' => 'rank', 'height_cm' => __('tinggi badan'), 'weight_kg' => __('berat badan'),
            'photo' => __('foto'), 'joined_at' => __('tanggal bergabung'),
        ];
    }

    public function messages(): array
    {
        return ['birth_date.before' => __('Usia crew minimal 18 tahun.')];
    }
}
