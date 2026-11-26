@extends('layouts.app')

@php $isEdit = $assignment->exists; @endphp
@section('title', $isEdit ? __('Ubah Penempatan') : __('Penempatan Baru'))

@section('content')
    @include('layouts.partials.page-header', [
        'title' => $isEdit ? __('Ubah Penempatan ').$assignment->assignment_no : __('Penempatan Baru'),
        'breadcrumbs' => ['Services' => null, 'Assignments' => route('services.assignments.index'), ($isEdit ? __('Ubah') : __('Baru')) => null],
    ])

    <form method="POST" action="{{ $isEdit ? route('services.assignments.update', $assignment) : route('services.assignments.store') }}" id="assignmentForm" novalidate>
        @csrf @if ($isEdit) @method('PUT') @endif
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">{{ __('Data Penempatan') }}</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @if ($isEdit)
                                <div class="col-12">
                                    <label class="form-label">{{ __('Crew') }}</label>
                                    <div class="form-control bg-light">{{ $assignment->crew->crew_no }} - {{ $assignment->crew->full_name }}</div>
                                    <input type="hidden" id="f_crew_id" value="{{ $assignment->crew_id }}">
                                </div>
                            @else
                                @include('partials.field', ['name' => 'crew_id', 'label' => 'Crew (Standby)', 'type' => 'select', 'options' => $crews, 'value' => $assignment->crew_id, 'required' => true, 'col' => 'col-12'])
                            @endif
                            @include('partials.field', ['name' => 'vessel_id', 'label' => __('Kapal'), 'type' => 'select', 'options' => $vessels, 'value' => $assignment->vessel_id, 'required' => true, 'col' => 'col-md-7'])
                            @include('partials.field', ['name' => 'rank_id', 'label' => 'Rank', 'type' => 'select', 'options' => $ranks, 'value' => $assignment->rank_id, 'required' => true, 'col' => 'col-md-5'])
                            @include('partials.field', ['name' => 'planned_sign_on', 'label' => __('Rencana Sign On'), 'type' => 'date', 'value' => $assignment->planned_sign_on, 'required' => true, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'planned_sign_off', 'label' => __('Rencana Sign Off'), 'type' => 'date', 'value' => $assignment->planned_sign_off, 'required' => true, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'relief_for_id', 'label' => __('Menggantikan (Relief untuk)'), 'type' => 'select', 'options' => $reliefs, 'value' => $assignment->relief_for_id, 'col' => 'col-12', 'empty' => __('— Tidak menggantikan siapa pun —')])
                            @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'type' => 'textarea', 'value' => $assignment->notes, 'col' => 'col-12', 'rows' => 2])
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary" id="btnCheck"><i class="bi bi-shield-check me-1"></i>{{ __('Cek Kelayakan') }}</button>
                        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ $isEdit ? __('Simpan & Ajukan Ulang') : __('Ajukan Penempatan') }}</button>
                        <a href="{{ $isEdit ? route('services.assignments.show', $assignment) : route('services.assignments.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">{{ __('Hasil Cek Kelayakan') }}</div>
                    <div class="card-body" id="checkResult">
                        @if ($errors->has('eligibility'))
                            <div class="alert alert-danger small mb-0">
                                <strong><i class="bi bi-x-octagon me-1"></i>{{ __('Tidak lolos cek kelayakan:') }}</strong>
                                <ul class="mb-0 mt-1 ps-3">@foreach ($errors->get('eligibility') as $msg)<li>{{ $msg }}</li>@endforeach</ul>
                            </div>
                        @else
                            <p class="text-muted small mb-0">{{ __('Klik') }} <strong>{{ __('Cek Kelayakan') }}</strong> {{ __('untuk memeriksa status crew, sertifikat wajib (Certificate Matrix), dokumen dan medical sampai rencana sign off.') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
        @php
            $eligibilityText = [
                'checking' => __('Memeriksa…'),
                'passed' => __('Lolos cek kelayakan.'),
                'failed' => __('Tidak lolos:'),
                'required' => __('Sertifikat wajib (Certificate Matrix):'),
                'none' => __('Belum ada sertifikat wajib di Certificate Matrix untuk rank & jenis kapal ini.'),
                'incomplete' => __('Lengkapi crew, kapal, rank dan tanggal terlebih dahulu.'),
            ];
        @endphp
        <script>
            const eligibilityText = @json($eligibilityText);
            document.getElementById('btnCheck').addEventListener('click', async () => {
                const box = document.getElementById('checkResult');
                const val = (id) => document.getElementById(id)?.value || '';
                const params = new URLSearchParams({
                    crew_id: val('f_crew_id'), vessel_id: val('f_vessel_id'), rank_id: val('f_rank_id'),
                    planned_sign_on: val('f_planned_sign_on'), planned_sign_off: val('f_planned_sign_off'),
                    except_id: '{{ $assignment->id }}',
                });
                box.innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>' + eligibilityText.checking + '</div>';
                try {
                    const res = await window.axios.get('{{ route('services.assignments.check') }}?' + params.toString());
                    const d = res.data;
                    const esc = (s) => String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
                    let html = d.eligible
                        ? '<div class="alert alert-success small"><i class="bi bi-check-circle me-1"></i><strong>' + eligibilityText.passed + '</strong></div>'
                        : '<div class="alert alert-danger small"><strong><i class="bi bi-x-octagon me-1"></i>' + eligibilityText.failed + '</strong><ul class="mb-0 mt-1 ps-3">' + d.issues.map(i => '<li>' + esc(i) + '</li>').join('') + '</ul></div>';
                    if (d.required_certificates.length) {
                        html += '<div class="small fw-medium mb-1">' + eligibilityText.required + '</div><ul class="list-unstyled small mb-0">' +
                            d.required_certificates.map(c => '<li><i class="bi ' + (c.ok ? 'bi-check-circle text-success' : 'bi-x-circle text-danger') + ' me-1"></i>' + esc(c.name) + ' <span class="text-muted">' + esc(c.note) + '</span></li>').join('') + '</ul>';
                    } else {
                        html += '<div class="small text-muted">' + eligibilityText.none + '</div>';
                    }
                    box.innerHTML = html;
                } catch (e) {
                    box.innerHTML = '<div class="alert alert-warning small mb-0">' + eligibilityText.incomplete + '</div>';
                }
            });
        </script>
    @endpush
@endsection
