<?php

namespace App\Http\Requests\System;

use App\Support\PermissionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('post')
            ? $this->user()->can('roles.create')
            : $this->user()->can('roles.edit');
    }

    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name'          => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description'   => ['nullable', 'string', 'max:255'],
            'permissions'   => ['array'],
            'permissions.*' => ['string', Rule::in(PermissionRegistry::allPermissions())],
        ];
    }

    public function attributes(): array
    {
        return ['name' => __('nama role'), 'description' => __('deskripsi'), 'permissions' => __('hak akses')];
    }
}
