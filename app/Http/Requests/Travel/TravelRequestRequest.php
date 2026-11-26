<?php

namespace App\Http\Requests\Travel;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TravelRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'travel-requests.create' : 'travel-requests.edit');
    }

    public function rules(): array
    {
        return [
            'crew_id'       => ['required', 'exists:crews,id'],
            'assignment_id' => ['nullable', Rule::exists('assignments', 'id')->where('crew_id', $this->crew_id)],
            'purpose'       => ['required', Rule::in(Options::keys('travel_purpose'))],
            'origin'        => ['required', 'string', 'max:150'],
            'destination'   => ['required', 'string', 'max:150', 'different:origin'],
            'travel_date'   => ['required', 'date'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['crew_id' => 'crew', 'assignment_id' => __('penempatan'), 'purpose' => __('tujuan perjalanan'), 'origin' => __('asal'), 'destination' => __('tujuan'), 'travel_date' => __('tanggal perjalanan'), 'notes' => __('catatan')];
    }
}
