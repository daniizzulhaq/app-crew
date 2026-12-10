<div class="row g-3">
    @include('partials.field', ['name' => 'name', 'label' => __('Nama'), 'value' => $record->name, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'relationship', 'label' => __('Hubungan'), 'type' => 'select', 'options' => \App\Support\Options::get('relationship'), 'value' => $record->relationship, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'birth_place', 'label' => __('Tempat Lahir'), 'value' => $record->birth_place, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'birth_date', 'label' => __('Tanggal Lahir'), 'type' => 'date', 'value' => $record->birth_date, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'phone', 'label' => __('Telepon'), 'value' => $record->phone, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'address', 'label' => __('Alamat'), 'type' => 'textarea', 'rows' => 2, 'value' => $record->address, 'col' => 'col-12'])
    @include('partials.field', ['name' => 'is_next_of_kin', 'label' => __('Next of kin (kontak darurat utama)'), 'type' => 'checkbox', 'value' => $record->is_next_of_kin, 'col' => 'col-12'])
</div>
