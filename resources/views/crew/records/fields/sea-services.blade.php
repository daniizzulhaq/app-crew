<div class="row g-3">
    @isset($crewOptions)
        @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew', 'type' => 'select', 'options' => $crewOptions, 'value' => $record->crew_id, 'required' => true, 'col' => 'col-12'])
    @endisset
    @include('partials.field', ['name' => 'vessel_name', 'label' => __('Nama Kapal'), 'value' => $record->vessel_name, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'vessel_type_id', 'label' => __('Jenis Kapal'), 'type' => 'select', 'options' => $vesselTypes, 'value' => $record->vessel_type_id, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'company_name', 'label' => __('Perusahaan'), 'value' => $record->company_name, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'rank_id', 'label' => 'Rank', 'type' => 'select', 'options' => $ranks, 'value' => $record->rank_id, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'flag', 'label' => __('Bendera'), 'value' => $record->flag, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'gt', 'label' => 'GT', 'type' => 'number', 'value' => $record->gt, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'engine_type', 'label' => __('Tipe Mesin'), 'value' => $record->engine_type, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'sign_on_date', 'label' => 'Sign On', 'type' => 'date', 'value' => $record->sign_on_date, 'required' => true, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'sign_off_date', 'label' => 'Sign Off', 'type' => 'date', 'value' => $record->sign_off_date, 'required' => true, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'sign_off_reason', 'label' => __('Alasan Sign Off'), 'value' => $record->sign_off_reason, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'remarks', 'label' => __('Keterangan'), 'value' => $record->remarks, 'col' => 'col-12'])
</div>
