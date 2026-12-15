<div class="row g-3" data-validity data-validity-from="exam_date" data-validity-default="24">
    @include('partials.field', ['name' => 'vendor_id', 'label' => __('Klinik'), 'type' => 'select', 'options' => $clinics, 'value' => $record->vendor_id, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'certificate_number', 'label' => __('Nomor Sertifikat Medical'), 'value' => $record->certificate_number, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'exam_date', 'label' => __('Tanggal Pemeriksaan'), 'type' => 'date', 'value' => $record->exam_date, 'required' => true, 'col' => 'col-md-4'])
    @include('crew.records.fields._validity', ['col' => 'col-md-4'])
    @include('partials.field', ['name' => 'expiry_date', 'label' => __('Berlaku Sampai'), 'type' => 'date', 'value' => $record->expiry_date, 'required' => true, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'result', 'label' => __('Hasil'), 'type' => 'select', 'options' => \App\Support\Options::get('medical_result'), 'value' => $record->result ?? 'fit', 'required' => true, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'file', 'label' => __('File Hasil'), 'type' => 'file', 'fileUrl' => $record->file_url, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'value' => $record->notes, 'col' => 'col-md-4'])
</div>
