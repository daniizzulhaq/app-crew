<?php

namespace App\Http\Requests\Vessels;

use App\Models\Vessel;
use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VesselRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'vessels.create' : 'vessels.edit');
    }

    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:150'],
            'imo_number'      => ['required', 'digits:7', Rule::unique('vessels', 'imo_number')->ignore($this->route('vessel'))],
            'call_sign'       => ['nullable', 'string', 'max:20'],
            'vessel_type_id'  => ['required', 'exists:vessel_types,id'],
            'principal_id'    => ['required', 'exists:principals,id'],
            'flag_country_id' => ['nullable', 'exists:countries,id'],
            'gt'              => ['nullable', 'integer', 'min:1'],
            'dwt'             => ['nullable', 'integer', 'min:1'],
            'year_built'      => ['nullable', 'integer', 'min:1950', 'max:'.(date('Y') + 3)],
            'status'          => ['required', Rule::in(Options::keys('vessel_status'))],
            'notes'           => ['nullable', 'string', 'max:2000'],
            'fleet_id'        => ['nullable', 'exists:fleets,id'],
        ];
    }

    /** Kapal tidak bisa dinonaktifkan selama masih ada penempatan kru yang aktif. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $vessel = $this->route('vessel');
            if ($this->input('status') !== 'inactive' || ! $vessel instanceof Vessel || $vessel->status === 'inactive') {
                return;
            }
            $active = $vessel->assignments()->active()->count();
            if ($active > 0) {
                $validator->errors()->add('status', __('Kapal masih memiliki :value1 penempatan kru aktif (diajukan/disetujui/onboard). Selesaikan atau batalkan dulu sebelum menonaktifkan kapal.', ['value1' => $active]));
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'name' => __('nama kapal'), 'imo_number' => __('nomor IMO'), 'vessel_type_id' => __('jenis kapal'), 'principal_id' => 'principal',
            'flag_country_id' => __('bendera'), 'year_built' => __('tahun pembuatan'), 'notes' => __('catatan'),
        ];
    }
}
