<?php

namespace App\Http\Requests\Crew;

use Illuminate\Foundation\Http\FormRequest;

class BlacklistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('blacklist.create');
    }

    public function rules(): array
    {
        return [
            'crew_id'        => ['required', 'exists:crews,id'],
            'reason'         => ['required', 'string', 'min:10', 'max:2000'],
            'blacklisted_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return ['crew_id' => 'crew', 'reason' => __('alasan'), 'blacklisted_at' => __('tanggal blacklist')];
    }
}
