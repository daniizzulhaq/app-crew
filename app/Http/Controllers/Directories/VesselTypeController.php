<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\VesselTypeRequest;
use App\Models\VesselType;

class VesselTypeController extends MasterDataController
{
    protected string $model = VesselType::class;
    protected string $request = VesselTypeRequest::class;
    protected string $module = 'vessel-types';
    protected string $route = 'directories.vessel-types';
    protected string $title = 'Vessel Types';
    protected string $singular = 'Jenis kapal';
    protected array $searchable = ['code', 'name'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode'), 'required' => true, 'col' => 'col-md-3'],
            ['name' => 'name', 'label' => __('Nama Jenis Kapal'), 'required' => true, 'col' => 'col-md-9'],
            ['name' => 'description', 'label' => __('Deskripsi'), 'type' => 'textarea', 'col' => 'col-12'],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-3'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama'), 'value' => 'name'],
            ['label' => __('Deskripsi'), 'value' => 'description', 'class' => 'text-muted'],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }
}
