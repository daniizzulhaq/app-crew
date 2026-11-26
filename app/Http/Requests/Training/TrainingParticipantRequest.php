<?php

namespace App\Http\Requests\Training;

use App\Models\TrainingSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Mendaftarkan crew ke jadwal training. */
class TrainingParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('training-participants.create');
    }

    public function rules(): array
    {
        return [
            'training_schedule_id' => ['required', 'exists:training_schedules,id'],
            'crew_ids'             => ['required', 'array', 'min:1'],
            'crew_ids.*'           => ['integer', 'exists:crews,id',
                Rule::unique('training_participants', 'crew_id')->where('training_schedule_id', $this->training_schedule_id)],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $schedule = TrainingSchedule::withCount('participants')->find($this->training_schedule_id);
            if (! $schedule) {
                return;
            }
            if (in_array($schedule->status, ['completed', 'cancelled'])) {
                $v->errors()->add('training_schedule_id', __('Jadwal training sudah selesai/batal.'));
            }
            if ($schedule->participants_count + count((array) $this->crew_ids) > $schedule->quota) {
                $v->errors()->add('crew_ids', __('Kuota tidak mencukupi. Sisa kuota: :value1.', ['value1' => $schedule->remaining_quota]));
            }
        });
    }

    public function attributes(): array
    {
        return ['training_schedule_id' => __('jadwal training'), 'crew_ids' => 'crew', 'crew_ids.*' => 'crew'];
    }

    public function messages(): array
    {
        return ['crew_ids.*.unique' => __('Salah satu crew sudah terdaftar di jadwal ini.')];
    }
}
