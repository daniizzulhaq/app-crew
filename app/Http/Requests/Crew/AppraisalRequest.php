<?php

namespace App\Http\Requests\Crew;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppraisalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'appraisals.create' : 'appraisals.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['rehire_recommended' => $this->boolean('rehire_recommended')]);
    }

    public function rules(): array
    {
        $rules = [
            'crew_id'            => ['required', 'exists:crews,id'],
            'assignment_id'      => ['nullable', Rule::exists('assignments', 'id')->where('crew_id', $this->crew_id)],
            'appraiser_name'     => ['required', 'string', 'max:150'],
            'appraiser_rank'     => ['required', Rule::in(Options::keys('appraiser_rank'))],
            'appraisal_date'     => ['required', 'date', 'before_or_equal:today'],
            'scores'             => ['required', 'array'],
            'rehire_recommended' => ['boolean'],
            'strengths'          => ['nullable', 'string', 'max:2000'],
            'improvements'       => ['nullable', 'string', 'max:2000'],
            'remarks'            => ['nullable', 'string', 'max:2000'],
        ];
        foreach (Options::keys('appraisal_aspects') as $aspect) {
            $rules["scores.$aspect"] = ['required', 'integer', 'between:1,5'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attrs = [
            'crew_id' => 'crew', 'assignment_id' => __('penempatan'), 'appraiser_name' => __('nama penilai'), 'appraiser_rank' => __('jabatan penilai'),
            'appraisal_date' => __('tanggal penilaian'), 'strengths' => __('kelebihan'), 'improvements' => __('perlu perbaikan'), 'remarks' => __('catatan'),
        ];
        foreach (Options::get('appraisal_aspects') as $k => $label) {
            $attrs["scores.$k"] = __('nilai ').strtolower($label);
        }

        return $attrs;
    }
}
