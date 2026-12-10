@php $o = \App\Support\Options::class; @endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">{{ __('Data Pribadi') }}</div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Nomor Crew') }}</dt><dd class="col-sm-8">{{ $crew->crew_no }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Jenis Kelamin') }}</dt><dd class="col-sm-8">{{ $o::label('gender', $crew->gender) }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Tempat, Tgl Lahir') }}</dt><dd class="col-sm-8">{{ $crew->birth_place ?: '—' }}, {{ fdate($crew->birth_date) }} ({{ $crew->age ?? '-' }} {{ __('th)') }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Kewarganegaraan') }}</dt><dd class="col-sm-8">{{ \App\Support\Options::translateValue($crew->nationality?->nationality ?? $crew->nationality?->name ?? '—') }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('NIK') }}</dt><dd class="col-sm-8">{{ $crew->id_card_number ?: '—' }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Agama') }}</dt><dd class="col-sm-8">{{ $crew->religion ?: '—' }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Status Pernikahan') }}</dt><dd class="col-sm-8">{{ $o::label('marital_status', $crew->marital_status) }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Alamat') }}</dt><dd class="col-sm-8">{{ $crew->address ?: '—' }}{{ $crew->city ? ', '.$crew->city : '' }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Telepon') }}</dt><dd class="col-sm-8">{{ $crew->phone ?: '—' }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Email') }}</dt><dd class="col-sm-8">{{ $crew->email ?: '—' }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Ukuran') }}</dt>
                    <dd class="col-sm-8">
                        {{ __('Tinggi') }} {{ $crew->height_cm ?? '-' }} {{ __('cm · Berat') }} {{ $crew->weight_kg ?? '-' }} {{ __('kg · Coverall') }} {{ $crew->boiler_suit_size ?? '-' }} {{ __('· Sepatu') }} {{ $crew->shoe_size ?? '-' }}
                    </dd>
                    <dt class="col-sm-4 text-muted fw-normal">{{ __('Bergabung') }}</dt><dd class="col-sm-8">{{ fdate($crew->joined_at) }}</dd>
                    @if ($crew->notes)<dt class="col-sm-4 text-muted fw-normal">{{ __('Catatan') }}</dt><dd class="col-sm-8 mb-0">{{ $crew->notes }}</dd>@endif
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">{{ __('Foto Kru') }}</div>
            <div class="card-body text-center">
                @if ($crew->photo_url)
                    <img src="{{ $crew->photo_url }}" class="rounded img-fluid" style="max-height:240px" alt="{{ __('Foto crew') }}">
                @else
                    <span class="text-muted small">{{ __('Belum ada foto kru.') }}</span>
                @endif
            </div>
        </div>
        <div class="row g-3">
            <div class="col-6"><div class="card stat-card"><div class="card-body"><div class="stat-value fs-5">{{ \App\Models\SeaServiceRecord::formatDuration($stats['sea_days']) }}</div><div class="stat-label">{{ __('Total masa layar') }}</div></div></div></div>
            <div class="col-6"><div class="card stat-card"><div class="card-body"><div class="stat-value fs-5">{{ $stats['contracts'] }}</div><div class="stat-label">{{ __('Kontrak selesai') }}</div></div></div></div>
            <div class="col-6"><div class="card stat-card"><div class="card-body"><div class="stat-value fs-5">{{ $stats['avg_score'] ?: '—' }}</div><div class="stat-label">{{ __('Rata-rata penilaian') }}</div></div></div></div>
            <div class="col-6"><div class="card stat-card"><div class="card-body"><div class="stat-value fs-5 {{ $stats['expiring'] ? 'text-danger' : '' }}">{{ $stats['expiring'] }}</div><div class="stat-label">{{ __('Dok. expired/akan expired') }}</div></div></div></div>
        </div>

        <div class="card mt-3">
            <div class="card-header">{{ __('Data NOK (Next of Kin)') }}</div>
            <div class="card-body small">
                @if ($nextOfKin)
                    <div class="fw-medium">{{ $nextOfKin->name }}</div>
                    <div class="text-muted">{{ __('Tempat, Tgl Lahir') }}: {{ $nextOfKin->birth_place ?: '-' }}, {{ fdate($nextOfKin->birth_date) }}</div>
                    <div class="text-muted">{{ $o::label('relationship', $nextOfKin->relationship) }} · {{ $nextOfKin->phone ?: '-' }}</div>
                    <div>{{ $nextOfKin->address }}</div>
                @else
                    <span class="text-muted">{{ __('Belum diisi.') }} <a href="{{ route('crew.crews.show', [$crew, 'tab' => 'families']) }}">{{ __('Tambah di tab Keluarga') }}</a>.</span>
                @endif
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">{{ __('Medical Terakhir') }}</div>
            <div class="card-body small">
                @if ($crew->latestMedical)
                    {{ badge('medical_result', $crew->latestMedical->result) }}
                    <div class="mt-1">{{ __('Periksa') }} {{ fdate($crew->latestMedical->exam_date) }} {{ __('· berlaku') }} {{ expiry_badge($crew->latestMedical->expiry_date) }}</div>
                @else
                    <span class="text-muted">{{ __('Belum ada data medical.') }}</span>
                @endif
            </div>
        </div>

        @can('crews.delete')
            <form method="POST" action="{{ route('crew.crews.destroy', $crew) }}" class="mt-3" data-confirm="{{ __('Arsipkan (hapus) crew :value1?', ['value1' => $crew->full_name]) }}">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-archive me-1"></i>{{ __('Arsipkan Crew') }}</button>
            </form>
        @endcan
    </div>
</div>
