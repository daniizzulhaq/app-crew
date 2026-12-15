<div class="row g-3" data-validity data-validity-type="certificate_type_id" data-validity-map='@json($certificateValidity ?? [])' data-validity-lifetime='@json($certificateLifetime ?? [])' data-validity-lifetime-label="{{ __('Seumur Hidup') }}">
    @include('partials.field', ['name' => 'certificate_type_id', 'label' => __('Jenis Sertifikat'), 'type' => 'select', 'options' => $certificateTypes, 'value' => $record->certificate_type_id, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'number', 'label' => __('Nomor Sertifikat'), 'value' => $record->number, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'issue_date', 'label' => __('Tanggal Terbit'), 'type' => 'date', 'value' => $record->issue_date, 'col' => 'col-md-4'])
    @include('crew.records.fields._validity', ['col' => 'col-md-4'])
    @include('partials.field', ['name' => 'expiry_date', 'label' => __('Berlaku Sampai'), 'type' => 'date', 'value' => $record->expiry_date, 'col' => 'col-md-4', 'help' => __('Kosongkan jika tidak ada masa berlaku')])
    @include('partials.field', ['name' => 'issuer', 'label' => __('Penerbit'), 'value' => $record->issuer, 'col' => 'col-md-6', 'placeholder' => __('mis. Ditjen Hubla')])
    @include('partials.field', ['name' => 'file', 'label' => __('File Scan'), 'type' => 'file', 'fileUrl' => $record->file_url, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'value' => $record->notes, 'col' => 'col-12'])
</div>
