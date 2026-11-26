<?php

namespace App\Http\Requests\System;

use Illuminate\Foundation\Http\FormRequest;

class CompanySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.edit');
    }

    public function rules(): array
    {
        return [
            'company_name'           => ['required', 'string', 'max:255'],
            'short_name'             => ['nullable', 'string', 'max:50'],
            'logo'                   => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'remove_logo'            => ['boolean'],
            'address'                => ['nullable', 'string', 'max:1000'],
            'phone'                  => ['nullable', 'string', 'max:50'],
            'email'                  => ['nullable', 'email', 'max:255'],
            'website'                => ['nullable', 'url', 'max:255'],
            'npwp'                   => ['nullable', 'string', 'max:50'],
            'siuppak_number'         => ['nullable', 'string', 'max:100'],
            'notification_emails'    => ['nullable', 'string', 'max:1000', function ($attr, $value, $fail) {
                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail(__('Email ":value1" tidak valid.', ['value1' => $email]));
                    }
                }
            }],
            'reminder_days_critical' => ['required', 'integer', 'min:1', 'max:365'],
            'reminder_days_warning'  => ['required', 'integer', 'min:1', 'max:730', 'gt:reminder_days_critical'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['remove_logo' => $this->boolean('remove_logo')]);
    }

    public function attributes(): array
    {
        return [
            'company_name'           => __('nama perusahaan'),
            'short_name'             => __('nama singkat'),
            'address'                => __('alamat'),
            'phone'                  => __('telepon'),
            'siuppak_number'         => __('nomor SIUPPAK'),
            'notification_emails'    => __('email notifikasi'),
            'reminder_days_critical' => __('ambang kritis'),
            'reminder_days_warning'  => __('ambang peringatan'),
        ];
    }

    public function messages(): array
    {
        return ['reminder_days_warning.gt' => __('Ambang peringatan harus lebih besar dari ambang kritis.')];
    }
}
