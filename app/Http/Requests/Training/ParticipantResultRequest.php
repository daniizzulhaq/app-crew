<?php

namespace App\Http\Requests\Training;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParticipantResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('training-participants.edit');
    }

    public function rules(): array
    {
        return [
            'result'             => ['required', Rule::in(Options::keys('training_result'))],
            'score'              => ['nullable', 'numeric', 'between:0,100'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'notes'              => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['result' => __('hasil'), 'score' => __('nilai'), 'certificate_number' => __('nomor sertifikat'), 'notes' => __('catatan')];
    }
}
