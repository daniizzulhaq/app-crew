<?php

namespace App\Http\Requests\Services;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'assignments.create' : 'assignments.edit');
    }

    public function rules(): array
    {
        $isCreate = $this->isMethod('post');

        return [
            'crew_id'          => [$isCreate ? 'required' : 'prohibited', 'exists:crews,id'],
            'vessel_id'        => ['required', 'exists:vessels,id'],
            'rank_id'          => ['required', 'exists:ranks,id'],
            'planned_sign_on'  => ['required', 'date', $isCreate ? 'after_or_equal:today' : 'date'],
            'planned_sign_off' => ['required', 'date', 'after:planned_sign_on'],
            'relief_for_id'    => ['nullable', Rule::exists('assignments', 'id')->where('status', 'onboard')],
            'notes'            => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'crew_id' => 'crew', 'vessel_id' => __('kapal'), 'rank_id' => 'rank', 'planned_sign_on' => __('rencana sign on'),
            'planned_sign_off' => __('rencana sign off'), 'relief_for_id' => __('menggantikan'), 'notes' => __('catatan'),
        ];
    }
}
