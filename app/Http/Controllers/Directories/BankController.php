<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\BankRequest;
use App\Models\Bank;
use App\Models\Country;

class BankController extends MasterDataController
{
    protected string $model = Bank::class;
    protected string $request = BankRequest::class;
    protected string $module = 'banks';
    protected string $route = 'directories.banks';
    protected string $title = 'Banks';
    protected string $singular = 'Bank';
    protected array $searchable = ['code', 'name', 'swift_code'];
    protected array $with = ['country'];

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => __('Nama Bank'), 'required' => true, 'col' => 'col-md-6'],
            ['name' => 'code', 'label' => __('Kode Bank'), 'col' => 'col-md-3', 'help' => __('mis. 014 (BCA)')],
            ['name' => 'swift_code', 'label' => 'SWIFT Code', 'col' => 'col-md-3'],
            ['name' => 'country_id', 'label' => __('Negara'), 'type' => 'select', 'options' => Country::orderBy('name')->pluck('name', 'id')->all(), 'col' => 'col-md-4'],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-3'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Nama Bank'), 'value' => 'name', 'class' => 'fw-medium'],
            ['label' => __('Kode'), 'value' => 'code'],
            ['label' => 'SWIFT', 'value' => 'swift_code'],
            ['label' => __('Negara'), 'value' => fn ($r) => $r->country?->name ?? '—'],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }
}
