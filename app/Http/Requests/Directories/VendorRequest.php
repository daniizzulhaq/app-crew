<?php

namespace App\Http\Requests\Directories;

use App\Support\Options;
use Illuminate\Validation\Rule;

class VendorRequest extends MasterRequest
{
    protected string $module = 'vendors';
    protected string $table = 'vendors';

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:150'],
            'type'           => ['required', Rule::in(Options::keys('vendor_type'))],
            'country_id'     => ['nullable', 'exists:countries,id'],
            'city'           => ['nullable', 'string', 'max:100'],
            'address'        => ['nullable', 'string', 'max:1000'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone'          => ['nullable', 'string', 'max:50'],
            'email'          => ['nullable', 'email', 'max:255'],
            'is_active'      => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => __('nama vendor'), 'type' => __('jenis vendor'), 'country_id' => __('negara'), 'city' => __('kota'), 'address' => __('alamat'), 'contact_person' => __('kontak'), 'phone' => __('telepon')];
    }
}
