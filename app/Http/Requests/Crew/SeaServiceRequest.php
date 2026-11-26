<?php

namespace App\Http\Requests\Crew;

use Illuminate\Foundation\Http\FormRequest;

/** Riwayat berlayar EKSTERNAL (input manual). Riwayat internal dibuat otomatis saat sign off. */
class SeaServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crews.edit') || $this->user()->can('sea-services.create') || $this->user()->can('sea-services.edit');
    }

    public function rules(): array
    {
        return [
            'crew_id'         => [$this->route('crew') ? 'nullable' : 'required', 'exists:crews,id'],
            'vessel_name'     => ['required', 'string', 'max:150'],
            'vessel_type_id'  => ['nullable', 'exists:vessel_types,id'],
            'company_name'    => ['required', 'string', 'max:150'],
            'flag'            => ['nullable', 'string', 'max:100'],
            'gt'              => ['nullable', 'integer', 'min:1'],
            'engine_type'     => ['nullable', 'string', 'max:100'],
            'rank_id'         => ['required', 'exists:ranks,id'],
            'sign_on_date'    => ['required', 'date', 'before_or_equal:today'],
            'sign_off_date'   => ['required', 'date', 'after_or_equal:sign_on_date', 'before_or_equal:today'],
            'sign_off_reason' => ['nullable', 'string', 'max:100'],
            'remarks'         => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'crew_id' => 'crew', 'vessel_name' => __('nama kapal'), 'vessel_type_id' => __('jenis kapal'), 'company_name' => __('perusahaan'),
            'flag' => __('bendera'), 'engine_type' => __('tipe mesin'), 'rank_id' => 'rank', 'sign_on_date' => __('tanggal sign on'),
            'sign_off_date' => __('tanggal sign off'), 'sign_off_reason' => __('alasan sign off'), 'remarks' => __('keterangan'),
        ];
    }
}
