{{--
    Input "Masa Berlaku" (angka + satuan). Tidak disimpan ke database: dipakai JS
    (initValidity di resources/js/app.js) untuk menghitung "Berlaku Sampai" otomatis
    dari tanggal terbit/pemeriksaan. Bungkus field dalam elemen ber-atribut data-validity.
--}}
<div class="{{ $col ?? 'col-md-4' }}">
    <label for="f_validity_length" class="form-label">{{ __('Masa Berlaku') }}</label>
    <div class="input-group">
        <input id="f_validity_length" type="number" name="validity_length" min="1" max="600" step="1" class="form-control"
               value="{{ old('validity_length') }}" placeholder="{{ __('mis. 5') }}">
        <select name="validity_unit" class="form-select" style="max-width: 7.5rem" aria-label="{{ __('Satuan masa berlaku') }}">
            <option value="years" @selected(old('validity_unit', 'years') === 'years')>{{ __('Tahun') }}</option>
            <option value="months" @selected(old('validity_unit') === 'months')>{{ __('Bulan') }}</option>
        </select>
    </div>
    <div class="form-text">{{ __('Tanggal berlaku sampai dihitung otomatis') }}</div>
</div>
