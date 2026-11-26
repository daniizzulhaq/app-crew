@php $type = 'medicals'; @endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Medical Check-up') }}</span>
        @can('crews.edit')<button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</button>@endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Tgl Periksa') }}</th><th>{{ __('Klinik') }}</th><th>{{ __('No. Sertifikat') }}</th><th>{{ __('Hasil') }}</th><th>{{ __('Berlaku Sampai') }}</th><th>{{ __('File') }}</th><th>{{ __('Verifikasi') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr class="{{ $loop->first ? '' : 'text-muted' }}">
                    <td class="fw-medium">{{ fdate($item->exam_date) }} @if ($loop->first)<span class="small text-muted">{{ __('(terakhir)') }}</span>@endif</td>
                    <td>{{ $item->clinic?->name ?? '—' }}</td>
                    <td>{{ $item->certificate_number ?: '—' }}</td>
                    <td>{{ badge('medical_result', $item->result) }}</td>
                    <td>{{ $loop->first ? expiry_badge($item->expiry_date) : fdate($item->expiry_date) }}</td>
                    <td>@if ($item->file_url)<a href="{{ $item->file_url }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> {{ __('Lihat') }}</a>@else — @endif</td>
                    <td>@include('crew.records._verification')</td>
                    <td class="text-end text-nowrap">@include('crew.crews.tabs._row-actions')</td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state">{{ __('Belum ada data medical.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('crew.crews.tabs._add-modal', ['title' => 'Medical', 'record' => new \App\Models\CrewMedical(['exam_date' => today(), 'expiry_date' => today()->addYears(2)->subDay(), 'result' => 'fit'])])

@include('crew.records._review-modals')
