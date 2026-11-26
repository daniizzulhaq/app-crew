<?php

namespace App\Http\Requests\System;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('post')
            ? $this->user()->can('users.create')
            : $this->user()->can('users.edit');
    }

    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');
        $isCreate = $this->isMethod('post');

        return [
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone'     => ['nullable', 'string', 'max:30'],
            'position'  => ['nullable', 'string', 'max:100'],
            'role'      => ['required', 'string', Rule::exists('roles', 'name')],
            'is_active' => ['boolean'],
            'password'  => [$isCreate ? 'required' : 'nullable', 'confirmed', Password::defaults()],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function attributes(): array
    {
        return [
            'name'     => __('nama'),
            'phone'    => __('telepon'),
            'position' => __('jabatan'),
            'role'     => 'role',
            'password' => 'password',
        ];
    }
}
