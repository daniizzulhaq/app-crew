<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\PortRequest;
use App\Models\Country;
use App\Models\Port;

class PortController extends MasterDataController
{
    protected string $model = Port::class;
    protected string $request = PortRequest::class;
    protected string $module = 'ports';
    protected string $route = 'directories.ports';
    protected string $title = 'Ports';
    protected string $singular = 'Pelabuhan';
    protected array $searchable = ['code', 'name'];
    protected array $with = ['country'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode UN/LOCODE'), 'required' => true, 'col' => 'col-md-3', 'help' => __('mis. IDTPP')],
            ['name' => 'name', 'label' => __('Nama Pelabuhan'), 'required' => true, 'col' => 'col-md-5'],
            ['name' => 'country_id', 'label' => __('Negara'), 'type' => 'select', 'options' => Country::orderBy('name')->pluck('name', 'id')->all(), 'required' => true, 'col' => 'col-md-4'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama Pelabuhan'), 'value' => 'name'],
            ['label' => __('Negara'), 'value' => fn ($r) => $r->country?->name],
        ];
    }

    protected function filters(): array
    {
        return ['country_id' => [__('Semua negara'), Country::whereHas('ports')->orderBy('name')->pluck('name', 'id')->all()]];
    }

    protected function defaults(): array
    {
        return [];
    }
}
