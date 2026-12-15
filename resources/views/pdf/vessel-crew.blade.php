@extends('pdf.layout')

@section('title', 'Crew List')
@section('subtitle', $vessel->name.' · IMO '.$vessel->imo_number.' · '.($vessel->flag?->name ?? '').__(' · per ').now()->translatedFormat('d M Y'))

@section('content')
    @php
        $docNo = function ($crew, string $code) {
            return $crew->documents->filter(fn ($d) => $d->documentType->code === $code)->sortByDesc('expiry_date')->first();
        };
    @endphp
    <table class="grid">
        <thead>
        <tr><th>#</th><th>{{ __('Nama') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Kewarganegaraan') }}</th><th>{{ __('Tgl Lahir') }}</th><th>{{ __('Paspor') }}</th><th>{{ __('Exp') }}</th><th>{{ __('Buku Pelaut') }}</th><th>{{ __('Exp') }}</th><th>{{ __('Sign On') }}</th><th>{{ __('Pelabuhan') }}</th><th>{{ __('Akhir Kontrak') }}</th></tr>
        </thead>
        <tbody>
        @forelse ($assignments->values() as $i => $a)
            @php $pp = $docNo($a->crew, 'PASPOR'); $sb = $docNo($a->crew, 'BKPELAUT'); @endphp
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $a->crew->full_name }}</td>
                <td>{{ $a->rank->code }}</td>
                <td>{{ \App\Support\Options::translateValue($a->crew->nationality?->nationality) }}</td>
                <td>{{ $a->crew->birth_date?->translatedFormat('d M Y') }}</td>
                <td>{{ $pp?->number }}</td><td>{{ $pp?->expiry_date?->translatedFormat('d M Y') }}</td>
                <td>{{ $sb?->number }}</td><td>{{ $sb?->expiry_date?->translatedFormat('d M Y') }}</td>
                <td>{{ $a->sign_on_date?->translatedFormat('d M Y') }}</td>
                <td>{{ $a->signOnPort?->name }}</td>
                <td>{{ $a->end_date?->translatedFormat('d M Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="12" class="center muted">{{ __('Tidak ada crew onboard.') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    @php $vac = $comparison->where('vacant', '>', 0); @endphp
    <p style="margin-top: 10px"><strong>{{ __('Total onboard:') }}</strong> {{ $assignments->count() }} / {{ $comparison->sum('required') }} {{ __('(manning scale)') }}
        @if ($vac->isNotEmpty()) · <span class="danger"><strong>{{ __('Posisi kosong:') }}</strong> {{ $vac->map(fn ($r) => $r['rank']->code.' ×'.$r['vacant'])->implode(', ') }}</span>@endif
    </p>
@endsection
