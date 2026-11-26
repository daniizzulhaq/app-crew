<?php

namespace App\Http\Requests\Directories;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Base form request master data. Subclass mengisi $module, $table, rules() dan attributes().
 */
abstract class MasterRequest extends FormRequest
{
    protected string $module;
    protected string $table;

    public function authorize(): bool
    {
        return $this->user()->can($this->module.($this->isMethod('post') ? '.create' : '.edit'));
    }

    /** ID record yang sedang diubah (parameter route pertama), null saat create. */
    protected function recordId(): ?string
    {
        $params = $this->route()?->parameters() ?? [];

        return $params ? (string) reset($params) : null;
    }

    protected function unique(string $column): Unique
    {
        return Rule::unique($this->table, $column)->ignore($this->recordId());
    }

    protected function prepareForValidation(): void
    {
        foreach (['is_active', 'is_officer', 'has_expiry', 'is_mandatory'] as $flag) {
            if ($this->has($flag) || in_array($flag, array_keys($this->rules()))) {
                $this->merge([$flag => $this->boolean($flag)]);
            }
        }
        if ($this->has('code') && is_string($this->code)) {
            $this->merge(['code' => strtoupper(trim($this->code))]);
        }
    }
}
