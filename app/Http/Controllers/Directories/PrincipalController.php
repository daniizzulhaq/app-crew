<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\PrincipalRequest;
use App\Models\Country;
use App\Models\Principal;

class PrincipalController extends MasterDataController
{
    protected string $model = Principal::class;
    protected string $request = PrincipalRequest::class;
    protected string $module = 'principals';
    protected string $route = 'directories.principals';
    protected string $title = 'Principals';
    protected string $singular = 'Principal';
    protected array $searchable = ['code', 'name', 'contact_person', 'email'];
    protected array $with = ['country'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode'), 'required' => true, 'col' => 'col-md-3'],
            ['name' => 'name', 'label' => __('Nama Principal / Pemilik Kapal'), 'required' => true, 'col' => 'col-md-6'],
            ['name' => 'country_id', 'label' => __('Negara'), 'type' => 'select', 'options' => Country::orderBy('name')->pluck('name', 'id')->all(), 'col' => 'col-md-3'],
            ['name' => 'address', 'label' => __('Alamat'), 'type' => 'textarea', 'col' => 'col-12'],
            ['name' => 'contact_person', 'label' => __('Nama Kontak'), 'col' => 'col-md-4'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 'col-md-4'],
            ['name' => 'phone', 'label' => __('Telepon'), 'col' => 'col-md-4'],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-3'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama'), 'value' => 'name'],
            ['label' => __('Negara'), 'value' => fn ($r) => $r->country?->name ?? '—'],
            ['label' => __('Kontak'), 'value' => fn ($r) => trim(($r->contact_person ?? '').' '.($r->email ? "· $r->email" : '')) ?: '—'],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }
}
