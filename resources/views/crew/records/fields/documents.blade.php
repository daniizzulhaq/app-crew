<div class="row g-3" data-validity data-validity-type="document_type_id" data-validity-lifetime='@json($documentLifetime ?? [])' data-validity-lifetime-label="{{ __('Seumur Hidup') }}">
    @include('partials.field', ['name' => 'document_type_id', 'label' => __('Jenis Dokumen'), 'type' => 'select', 'options' => $documentTypes, 'value' => $record->document_type_id, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'number', 'label' => __('Nomor Dokumen'), 'value' => $record->number, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'issue_date', 'label' => __('Tanggal Terbit'), 'type' => 'date', 'value' => $record->issue_date, 'col' => 'col-md-4'])
    @include('crew.records.fields._validity', ['col' => 'col-md-4'])
    @include('partials.field', ['name' => 'expiry_date', 'label' => __('Berlaku Sampai'), 'type' => 'date', 'value' => $record->expiry_date, 'col' => 'col-md-4', 'help' => __('Kosongkan jika tidak ada masa berlaku')])
    @include('partials.field', ['name' => 'issue_place', 'label' => __('Tempat Terbit'), 'value' => $record->issue_place, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'file', 'label' => __('File Scan'), 'type' => 'file', 'fileUrl' => $record->file_url, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'value' => $record->notes, 'col' => 'col-12'])
</div>
