<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\CertificateTypeRequest;
use App\Models\CertificateType;
use App\Support\Options;

class CertificateTypeController extends MasterDataController
{
    protected string $model = CertificateType::class;
    protected string $request = CertificateTypeRequest::class;
    protected string $module = 'certificate-types';
    protected string $route = 'directories.certificate-types';
    protected string $title = 'Certificate Types';
    protected string $singular = 'Jenis sertifikat';
    protected array $searchable = ['code', 'name'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode'), 'required' => true, 'col' => 'col-md-3', 'help' => __('mis. BST, AFF, GMDSS')],
            ['name' => 'name', 'label' => __('Nama Sertifikat'), 'required' => true, 'col' => 'col-md-9'],
            ['name' => 'category', 'label' => __('Kategori'), 'type' => 'select', 'options' => Options::get('certificate_category'), 'required' => true, 'col' => 'col-md-4'],
            ['name' => 'validity_months', 'label' => __('Masa Berlaku (bulan)'), 'type' => 'number', 'col' => 'col-md-4', 'help' => __('Dipakai untuk menghitung tanggal expiry otomatis dari training')],
            ['name' => 'has_expiry', 'label' => __('Punya masa berlaku'), 'type' => 'checkbox', 'col' => 'col-md-4'],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-4'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama Sertifikat'), 'value' => 'name'],
            ['label' => __('Kategori'), 'value' => fn ($r) => $r->category_label],
            ['label' => __('Masa Berlaku'), 'value' => fn ($r) => $r->has_expiry ? ($r->validity_months ? $r->validity_months.__(' bulan') : __('Ya')) : __('Tidak')],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }

    protected function filters(): array
    {
        return ['category' => [__('Semua kategori'), Options::get('certificate_category')]];
    }

    protected function defaults(): array
    {
        return ['is_active' => true, 'has_expiry' => true, 'validity_months' => 60, 'category' => 'cop'];
    }
}
