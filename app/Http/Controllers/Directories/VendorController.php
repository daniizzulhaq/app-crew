<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\VendorRequest;
use App\Models\Country;
use App\Models\Vendor;
use App\Support\Options;

class VendorController extends MasterDataController
{
    protected string $model = Vendor::class;
    protected string $request = VendorRequest::class;
    protected string $module = 'vendors';
    protected string $route = 'directories.vendors';
    protected string $title = 'Vendors';
    protected string $singular = 'Vendor';
    protected array $searchable = ['name', 'city', 'contact_person', 'email'];
    protected array $with = ['country'];

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => __('Nama Vendor'), 'required' => true, 'col' => 'col-md-6'],
            ['name' => 'type', 'label' => __('Jenis Vendor'), 'type' => 'select', 'options' => Options::get('vendor_type'), 'required' => true, 'col' => 'col-md-3'],
            ['name' => 'country_id', 'label' => __('Negara'), 'type' => 'select', 'options' => Country::orderBy('name')->pluck('name', 'id')->all(), 'col' => 'col-md-3'],
            ['name' => 'city', 'label' => __('Kota'), 'col' => 'col-md-4'],
            ['name' => 'address', 'label' => __('Alamat'), 'col' => 'col-md-8'],
            ['name' => 'contact_person', 'label' => __('Nama Kontak'), 'col' => 'col-md-4'],
            ['name' => 'phone', 'label' => __('Telepon'), 'col' => 'col-md-4'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 'col-md-4'],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-3'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Nama Vendor'), 'value' => 'name', 'class' => 'fw-medium'],
            ['label' => __('Jenis'), 'value' => fn ($r) => $r->type_label],
            ['label' => __('Kota'), 'value' => fn ($r) => collect([$r->city, $r->country?->name])->filter()->implode(', ') ?: '—'],
            ['label' => __('Kontak'), 'value' => fn ($r) => collect([$r->contact_person, $r->phone])->filter()->implode(' · ') ?: '—'],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }

    protected function filters(): array
    {
        return ['type' => [__('Semua jenis'), Options::get('vendor_type')]];
    }
}
