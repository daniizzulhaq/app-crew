<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\RankRequest;
use App\Models\Rank;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;

class RankController extends MasterDataController
{
    protected string $model = Rank::class;
    protected string $request = RankRequest::class;
    protected string $module = 'ranks';
    protected string $route = 'directories.ranks';
    protected string $title = 'Ranks';
    protected string $singular = 'Rank';
    protected array $searchable = ['code', 'name'];

    protected function query(): Builder
    {
        return Rank::query()->ordered();
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode'), 'required' => true, 'col' => 'col-md-3', 'help' => __('mis. MST, C/O, C/E')],
            ['name' => 'name', 'label' => __('Nama Jabatan'), 'required' => true, 'col' => 'col-md-5'],
            ['name' => 'department', 'label' => __('Departemen'), 'type' => 'select', 'options' => Options::get('department'), 'required' => true, 'col' => 'col-md-4'],
            ['name' => 'sort_order', 'label' => __('Urutan'), 'type' => 'number', 'required' => true, 'col' => 'col-md-3', 'help' => __('Urutan tampil dalam departemen')],
            ['name' => 'is_officer', 'label' => __('Perwira (Officer)'), 'type' => 'checkbox', 'col' => 'col-md-3'],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-3'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama Jabatan'), 'value' => 'name'],
            ['label' => __('Departemen'), 'value' => fn ($r) => $r->department_label],
            ['label' => 'Level', 'value' => fn ($r) => $r->is_officer ? 'Officer' : 'Rating'],
            ['label' => __('Urutan'), 'value' => 'sort_order', 'class' => 'text-center'],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }

    protected function filters(): array
    {
        return ['department' => [__('Semua departemen'), Options::get('department')]];
    }

    protected function defaults(): array
    {
        return ['is_active' => true, 'sort_order' => 0, 'department' => 'deck'];
    }
}
