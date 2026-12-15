@extends('pdf.layout')

@php $o = \App\Support\Options::class; @endphp
@section('title', __('Curriculum Vitae'))
@section('subtitle', $crew->crew_no.' · '.$crew->full_name)

@section('content')
    <table width="100%">
        <tr>
            <td width="78%" style="vertical-align: top">
                <table class="kv" width="100%">
                    <tr><td class="k">{{ __('Nama lengkap') }}</td><td class="bold">{{ $crew->full_name }}</td></tr>
                    <tr><td class="k">{{ __('Rank') }}</td><td>{{ $crew->rank?->code }} - {{ \App\Support\Options::translateValue($crew->rank?->name) }}</td></tr>
                    <tr><td class="k">{{ __('Tempat, tgl lahir') }}</td><td>{{ $crew->birth_place }}, {{ $crew->birth_date?->translatedFormat('d M Y') }} ({{ $crew->age }} {{ __('th)') }}</td></tr>
                    <tr><td class="k">{{ __('Kewarganegaraan') }}</td><td>{{ \App\Support\Options::translateValue($crew->nationality?->nationality) }}</td></tr>
                    <tr><td class="k">{{ __('Status pernikahan') }}</td><td>{{ $o::label('marital_status', $crew->marital_status) }}</td></tr>
                    <tr><td class="k">{{ __('Alamat') }}</td><td>{{ $crew->address }} {{ $crew->city }}</td></tr>
                    <tr><td class="k">{{ __('Telepon / Email') }}</td><td>{{ $crew->phone }} {{ $crew->email ? '· '.$crew->email : '' }}</td></tr>
                    <tr><td class="k">{{ __('Ukuran') }}</td><td>{{ __('Tinggi') }} {{ $crew->height_cm ?? '-' }} {{ __('cm · Berat') }} {{ $crew->weight_kg ?? '-' }} {{ __('kg · Coverall') }} {{ $crew->boiler_suit_size ?? '-' }} {{ __('· Sepatu') }} {{ $crew->shoe_size ?? '-' }}</td></tr>
                </table>
            </td>
            <td class="right" style="vertical-align: top">
                @if ($crew->photo && is_file(storage_path('app/public/'.$crew->photo)))
                    <img src="{{ storage_path('app/public/'.$crew->photo) }}" style="width: 90px; height: 110px; object-fit: cover; border: 1px solid #cfd6df">
                @endif
            </td>
        </tr>
    </table>

    <h2>{{ __('Dokumen') }}</h2>
    <table class="grid">
        <thead><tr><th>{{ __('Jenis') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Tempat Terbit') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku s/d') }}</th></tr></thead>
        <tbody>
        @forelse ($crew->documents as $d)
            <tr><td>{{ __($d->documentType->name) }}</td><td>{{ $d->number }}</td><td>{{ $d->issue_place }}</td><td>{{ $d->issue_date?->translatedFormat('d M Y') }}</td><td>{{ $d->expiry_date?->translatedFormat('d M Y') ?? __('Seumur Hidup') }}</td></tr>
        @empty <tr><td colspan="5" class="muted">-</td></tr> @endforelse
        </tbody>
    </table>

    <h2>{{ __('Sertifikat') }}</h2>
    <table class="grid">
        <thead><tr><th>{{ __('Sertifikat') }}</th><th>{{ __('Nomor') }}</th><th>{{ __('Penerbit') }}</th><th>{{ __('Terbit') }}</th><th>{{ __('Berlaku s/d') }}</th></tr></thead>
        <tbody>
        @forelse ($crew->certificates->sortBy('certificateType.name') as $c)
            <tr><td>{{ __($c->certificateType->name) }}</td><td>{{ $c->number }}</td><td>{{ $c->issuer }}</td><td>{{ $c->issue_date?->translatedFormat('d M Y') }}</td><td>{{ $c->expiry_date?->translatedFormat('d M Y') ?? __('Seumur Hidup') }}</td></tr>
        @empty <tr><td colspan="5" class="muted">-</td></tr> @endforelse
        </tbody>
    </table>

    <h2>{{ __('Medical') }}</h2>
    @php $m = $crew->medicals->sortByDesc('exam_date')->first(); @endphp
    <p>{{ $m ? $o::label('medical_result', $m->result).' · '.($m->clinic?->name ?? '-').__(' · periksa ').$m->exam_date->translatedFormat('d M Y').__(' · berlaku s/d ').$m->expiry_date->translatedFormat('d M Y') : '-' }}</p>

    <h2>{{ __('Riwayat Berlayar') }}</h2>
    <table class="grid">
        <thead><tr><th>{{ __('Kapal') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('GT') }}</th><th>{{ __('Perusahaan') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Sign Off') }}</th><th>{{ __('Masa') }}</th></tr></thead>
        <tbody>
        @forelse ($crew->seaServices->sortByDesc('sign_on_date') as $s)
            <tr><td>{{ $s->vessel_name }}</td><td>{{ \App\Support\Options::translateValue($s->vesselType?->name) }}</td><td class="right">{{ $s->gt ? number_format($s->gt) : '' }}</td><td>{{ $s->company_name }}</td><td>{{ $s->rank?->code }}</td>
                <td>{{ $s->sign_on_date->translatedFormat('d M Y') }}</td><td>{{ $s->sign_off_date?->translatedFormat('d M Y') }}</td><td>{{ \App\Models\SeaServiceRecord::formatDuration($s->days) }}</td></tr>
        @empty <tr><td colspan="8" class="muted">-</td></tr> @endforelse
        </tbody>
    </table>
    <p class="muted">{{ __('Total masa layar:') }} {{ \App\Models\SeaServiceRecord::formatDuration($crew->seaServices->sum(fn ($s) => $s->days)) }}</p>

    @if ($crew->trainingParticipations->isNotEmpty())
        <h2>{{ __('Training') }}</h2>
        <table class="grid">
            <thead><tr><th>{{ __('Training') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Hasil') }}</th></tr></thead>
            <tbody>
            @foreach ($crew->trainingParticipations as $t)
                <tr><td>{{ $t->schedule->course->name }}</td><td>{{ $t->schedule->start_date->translatedFormat('d M Y') }} - {{ $t->schedule->end_date->translatedFormat('d M Y') }}</td><td>{{ $o::label('training_result', $t->result) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @php $nok = $crew->families->firstWhere('is_next_of_kin', true); @endphp
    <h2>{{ __('Next of Kin') }}</h2>
    @if ($nok)
        <p>{{ __('Tempat, Tgl Lahir') }}: {{ $nok->birth_place ?: '-' }}, {{ fdate($nok->birth_date) }}</p>
    @endif
    <p>{{ $nok ? $nok->name.' ('.$o::label('relationship', $nok->relationship).') · '.$nok->phone.' · '.$nok->address : '-' }}</p>
@endsection
