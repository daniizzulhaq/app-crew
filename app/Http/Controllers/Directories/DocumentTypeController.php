<?php

namespace App\Http\Controllers\Directories;

use App\Http\Requests\Directories\DocumentTypeRequest;
use App\Models\DocumentType;

class DocumentTypeController extends MasterDataController
{
    protected string $model = DocumentType::class;
    protected string $request = DocumentTypeRequest::class;
    protected string $module = 'document-types';
    protected string $route = 'directories.document-types';
    protected string $title = 'Document Types';
    protected string $singular = 'Jenis dokumen';
    protected array $searchable = ['code', 'name'];

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => __('Kode'), 'required' => true, 'col' => 'col-md-3', 'help' => __('mis. PASPOR, BKPELAUT')],
            ['name' => 'name', 'label' => __('Nama Dokumen'), 'required' => true, 'col' => 'col-md-9'],
            ['name' => 'has_expiry', 'label' => __('Punya masa berlaku'), 'type' => 'checkbox', 'col' => 'col-md-4'],
            ['name' => 'is_mandatory', 'label' => __('Wajib untuk penempatan'), 'type' => 'checkbox', 'col' => 'col-md-4'],
            ['name' => 'is_active', 'label' => __('Aktif'), 'type' => 'checkbox', 'col' => 'col-md-4'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => __('Kode'), 'value' => 'code', 'class' => 'fw-medium'],
            ['label' => __('Nama Dokumen'), 'value' => 'name'],
            ['label' => __('Masa Berlaku'), 'value' => fn ($r) => $r->has_expiry ? __('Ya') : __('Tidak')],
            ['label' => __('Wajib'), 'value' => fn ($r) => $r->is_mandatory ? __('Ya') : __('Tidak')],
            ['label' => 'Status', 'value' => fn ($r) => $r->is_active ? '<span class="badge text-bg-success">'.__('Aktif').'</span>' : '<span class="badge text-bg-secondary">'.__('Nonaktif').'</span>', 'html' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_active' => true, 'has_expiry' => true];
    }
}
