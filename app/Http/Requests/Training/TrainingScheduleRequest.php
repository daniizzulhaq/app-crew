<?php

namespace App\Http\Requests\Training;

use App\Support\Options;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainingScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'training-schedules.create' : 'training-schedules.edit');
    }

    public function rules(): array
    {
        $schedule = $this->route('schedule');

        return [
            'training_course_id' => ['required', 'exists:training_courses,id'],
            'start_date'         => ['required', 'date'],
            'end_date'           => ['required', 'date', 'after_or_equal:start_date'],
            'location'           => ['required', 'string', 'max:150'],
            'quota'              => ['required', 'integer', 'min:'.max(1, $schedule?->participants()->count() ?? 1), 'max:200'],
            'status'             => ['required', Rule::in(Options::keys('training_status'))],
            'notes'              => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['training_course_id' => 'training', 'start_date' => __('tanggal mulai'), 'end_date' => __('tanggal selesai'), 'location' => __('lokasi'), 'quota' => __('kuota'), 'notes' => __('catatan')];
    }

    public function messages(): array
    {
        return ['quota.min' => __('Kuota tidak boleh kurang dari jumlah peserta yang sudah terdaftar (:min).')];
    }
}
