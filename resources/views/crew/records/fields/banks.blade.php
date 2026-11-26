<div class="row g-3">
    @include('partials.field', ['name' => 'bank_id', 'label' => 'Bank', 'type' => 'select', 'options' => $banks, 'value' => $record->bank_id, 'required' => true, 'col' => 'col-md-8'])
    @include('partials.field', ['name' => 'currency_id', 'label' => __('Mata Uang'), 'type' => 'select', 'options' => $currencies, 'value' => $record->currency_id, 'col' => 'col-md-4'])
    @include('partials.field', ['name' => 'account_number', 'label' => __('Nomor Rekening'), 'value' => $record->account_number, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'account_name', 'label' => __('Nama Pemilik Rekening'), 'value' => $record->account_name, 'required' => true, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'branch', 'label' => __('Cabang'), 'value' => $record->branch, 'col' => 'col-md-6'])
    @include('partials.field', ['name' => 'is_primary', 'label' => __('Rekening utama'), 'type' => 'checkbox', 'value' => $record->is_primary, 'col' => 'col-md-6'])
</div>
