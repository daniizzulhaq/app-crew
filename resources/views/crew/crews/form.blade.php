@extends('layouts.app')

@php $isEdit = $crew->exists; $o = \App\Support\Options::class; @endphp
@section('title', $isEdit ? __('Ubah Crew') : __('Tambah Crew'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Crew: ').$crew->full_name : __('Tambah Crew'),
        'breadcrumbs' => ['Crew' => null, 'Crew List' => route('crew.crews.index'), ($isEdit ? __('Ubah') : __('Tambah')) => null],
    ])

    <div class="form-guide"><i class="bi bi-person-vcard"></i><div><strong>{{ $isEdit ? __('Perbarui data personel') : __('Mulai dengan profil crew') }}</strong><small>{{ __('Lengkapi data pribadi dan kepegawaian. Kolom bertanda * wajib diisi. Dokumen dan sertifikat dapat ditambahkan dari halaman profil.') }}</small></div></div>

    <form method="POST" action="{{ $isEdit ? route('crew.crews.update', $crew) : route('crew.crews.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><i class="bi bi-person me-2 text-muted"></i>{{ __('Data Pribadi') }}</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'full_name', 'label' => __('Nama Lengkap'), 'value' => $crew->full_name, 'required' => true, 'col' => 'col-md-8'])
                            @include('partials.field', ['name' => 'gender', 'label' => __('Jenis Kelamin'), 'type' => 'select', 'options' => $o::get('gender'), 'value' => $crew->gender, 'required' => true, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'birth_place', 'label' => __('Tempat Lahir'), 'value' => $crew->birth_place, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'birth_date', 'label' => __('Tanggal Lahir'), 'type' => 'date', 'value' => $crew->birth_date, 'required' => true, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'nationality_id', 'label' => __('Kewarganegaraan'), 'type' => 'select', 'options' => $countries, 'value' => $crew->nationality_id, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'id_card_number', 'label' => __('NIK'), 'value' => $crew->id_card_number, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'religion', 'label' => __('Agama'), 'type' => 'select', 'options' => $o::get('religion'), 'value' => $crew->religion, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'marital_status', 'label' => __('Status Pernikahan'), 'type' => 'select', 'options' => $o::get('marital_status'), 'value' => $crew->marital_status, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'address', 'label' => __('Alamat'), 'type' => 'textarea', 'value' => $crew->address, 'col' => 'col-md-8', 'rows' => 2])
                            @include('partials.field', ['name' => 'city', 'label' => __('Kota'), 'value' => $crew->city, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'phone', 'label' => __('Telepon / WhatsApp'), 'value' => $crew->phone, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $crew->email, 'col' => 'col-md-6'])
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header"><i class="bi bi-people me-2 text-muted"></i>{{ __('Data NOK (Next of Kin)') }}</div>
                    <div class="card-body">
                        <p class="small text-muted">{{ __('Keluarga yang dapat dihubungi dalam keadaan darurat. Jika diisi, nama dan hubungan wajib dilengkapi. Data ini juga tersedia di tab Keluarga.') }}</p>
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'nok[name]', 'label' => __('Nama NOK'), 'value' => $nextOfKin?->name, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'nok[relationship]', 'label' => __('Hubungan NOK'), 'type' => 'select', 'options' => $o::get('relationship'), 'value' => $nextOfKin?->relationship, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'nok[birth_place]', 'label' => __('Tempat Lahir'), 'value' => $nextOfKin?->birth_place, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'nok[birth_date]', 'label' => __('Tanggal Lahir'), 'type' => 'date', 'value' => $nextOfKin?->birth_date, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'nok[phone]', 'label' => __('Telepon / WhatsApp'), 'type' => 'tel', 'value' => $nextOfKin?->phone, 'col' => 'col-12'])
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header"><i class="bi bi-rulers me-2 text-muted"></i>{{ __('Ukuran & Fisik') }}</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'height_cm', 'label' => __('Tinggi (cm)'), 'type' => 'number', 'value' => $crew->height_cm, 'col' => 'col-6 col-md-3'])
                            @include('partials.field', ['name' => 'weight_kg', 'label' => __('Berat (kg)'), 'type' => 'number', 'value' => $crew->weight_kg, 'col' => 'col-6 col-md-3'])
                            @include('partials.field', ['name' => 'boiler_suit_size', 'label' => __('Ukuran Coverall'), 'value' => $crew->boiler_suit_size, 'col' => 'col-6 col-md-3'])
                            @include('partials.field', ['name' => 'shoe_size', 'label' => __('Ukuran Sepatu'), 'value' => $crew->shoe_size, 'col' => 'col-6 col-md-3'])
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-camera me-2 text-muted"></i>{{ __('Foto Kru') }}</div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <img id="photoPreview" src="{{ $crew->photo_url }}" class="rounded {{ $crew->photo_url ? '' : 'd-none' }}" style="width:150px;height:190px;object-fit:cover" alt="{{ __('Foto crew') }}">
                        </div>
                        <label for="crewPhoto" class="form-label">{{ $crew->photo ? __('Ganti Foto') : __('Unggah Foto') }}</label>
                        <input id="crewPhoto" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm @error('photo') is-invalid @enderror" data-preview="#photoPreview">
                        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">{{ __('JPG, PNG, atau WebP, maksimal 2 MB.') }}</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><i class="bi bi-briefcase me-2 text-muted"></i>{{ __('Kepegawaian') }}</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'rank_id', 'label' => 'Rank', 'type' => 'select', 'options' => $ranks, 'value' => $crew->rank_id, 'required' => true, 'col' => 'col-12'])
                            @if (in_array($crew->status, ['onboard', 'blacklisted']))
                                <div class="col-12">
                                    <label class="form-label">{{ __('Status') }}</label>
                                    <div>{{ badge('crew_status', $crew->status) }}</div>
                                    <div class="form-text">{{ __('Status ini dikelola otomatis lewat penempatan / blacklist.') }}</div>
                                    <input type="hidden" name="status" value="standby">
                                </div>
                            @else
                                @include('partials.field', ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $statuses, 'value' => $crew->status, 'required' => true, 'col' => 'col-12', 'help' => __('Status Onboard diatur otomatis saat sign on.')])
                            @endif
                            @include('partials.field', ['name' => 'joined_at', 'label' => __('Tanggal Bergabung'), 'type' => 'date', 'value' => $crew->joined_at, 'col' => 'col-12'])
                            @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'type' => 'textarea', 'value' => $crew->notes, 'col' => 'col-12'])
                        </div>
                    </div>
                </div>

                <div class="form-actions-panel">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan Crew') }}</button>
                    <a href="{{ $isEdit ? route('crew.crews.show', $crew) : route('crew.crews.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
                </div>
            </div>
        </div>
    </form>
@endsection
