<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\CurrencyRequest;
use App\Models\Currency;

class CurrencyController extends MasterDataController
{
    protected string $model = Currency::class;
    protected string $request = CurrencyRequest::class;
    protected string $module = 'currencies';
    protected string $route = 'directories.currencies';
    protected string $title = 'Currencies';
    protected string $singular = 'Mata uang';
    protected array $searchable = ['code', 'name'];
    protected string $orderBy = 'code';

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode ISO'), 'required' => true, 'col' => 'col-md-3', 'help' => __('mis. USD, IDR')],
            ['name' => 'name', 'label' => __('Nama Mata Uang'), 'required' => true, 'col' => 'col-md-5'],
            ['name' => 'symbol', 'label' => __('Simbol'), 'col' => 'col-md-4'],
            ['name' => 'rate_to_idr', 'label' => __('Kurs ke IDR'), 'type' => 'number', 'step' => '0.0001', 'required' => true, 'col' => 'col-md-4', 'help' => __('Nilai 1 unit dalam Rupiah (untuk laporan)')],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-3'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama'), 'value' => 'name'],
            ['label' => __('Simbol'), 'value' => 'symbol'],
            ['label' => __('Kurs ke IDR'), 'value' => fn ($r) => number_format((float) $r->rate_to_idr, 2, ',', '.'), 'class' => 'text-end'],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_active' => true, 'rate_to_idr' => 1];
    }
}
