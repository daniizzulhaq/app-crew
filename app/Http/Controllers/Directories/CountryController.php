<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\CountryRequest;
use App\Models\Country;

class CountryController extends MasterDataController
{
    protected string $model = Country::class;
    protected string $request = CountryRequest::class;
    protected string $module = 'countries';
    protected string $route = 'directories.countries';
    protected string $title = 'Countries';
    protected string $singular = 'Negara';
    protected array $searchable = ['code', 'name', 'nationality'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode ISO (2 huruf)'), 'required' => true, 'col' => 'col-md-3', 'help' => __('mis. ID, SG, PA')],
            ['name' => 'name', 'label' => __('Nama Negara'), 'required' => true, 'col' => 'col-md-5'],
            ['name' => 'nationality', 'label' => __('Kewarganegaraan'), 'col' => 'col-md-4', 'help' => __('mis. Indonesian')],
            ['name' => 'phone_code', 'label' => __('Kode Telepon'), 'col' => 'col-md-3', 'help' => __('mis. +62')],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama Negara'), 'value' => 'name'],
            ['label' => __('Kewarganegaraan'), 'value' => 'nationality'],
            ['label' => __('Kode Telepon'), 'value' => 'phone_code'],
        ];
    }

    protected function defaults(): array
    {
        return [];
    }
}
