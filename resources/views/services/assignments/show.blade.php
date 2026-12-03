@extends('layouts.app')

@php $a = $assignment; $o = \App\Support\Options::class; @endphp
@section('title', $a->assignment_no)

@section('page-actions')
    @if ($a->isEditable())
        @can('assignments.edit')
            <a href="{{ route('services.assignments.edit', $a) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah') }}</a>
        @endcan
    @endif
    @can('travel-requests.create')
        @if (in_array($a->status, ['approved', 'onboard']))
            <a href="{{ route('travel.requests.create', ['assignment_id' => $a->id, 'purpose' => $a->status === 'approved' ? 'join' : 'sign_off']) }}" class="btn btn-light btn-sm">
                <i class="bi bi-airplane me-1"></i>{{ __('Buat Travel Request') }}
            </a>
        @endif
    @endcan
    @can('appraisals.create')
        @if ($a->status === 'completed' && ! $a->appraisal)
            <a href="{{ route('crew.appraisals.create', ['assignment_id' => $a->id]) }}" class="btn btn-light btn-sm"><i class="bi bi-star me-1"></i>{{ __('Penilaian') }}</a>
        @endif
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => __('Penempatan ').$a->assignment_no, 'breadcrumbs' => ['Services' => null, 'Assignments' => route('services.assignments.index'), $a->assignment_no => null]])

    {{-- Alur status --}}
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-2">
            @php $flow = ['proposed', 'approved', 'onboard', 'completed']; $idx = array_search($a->status, $flow); @endphp
            @foreach ($flow as $i => $step)
                @php $done = $a->status !== 'cancelled' && $idx !== false && $idx >= $i; @endphp
                <span class="d-inline-flex align-items-center gap-1 {{ $done ? 'fw-semibold text-primary' : 'text-muted' }}">
                    <i class="bi {{ $done ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>{{ $o::label('assignment_status', $step) }}
                </span>
                @if (! $loop->last)<i class="bi bi-chevron-right text-muted small"></i>@endif
            @endforeach
            @if ($a->status === 'cancelled')<span class="ms-2">{{ badge('assignment_status', 'cancelled') }} <span class="small text-muted">{{ $a->cancel_reason }}</span></span>@endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between">{{ __('Detail') }} {{ badge('assignment_status', $a->status) }}</div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Crew') }}</dt>
                        <dd class="col-sm-8"><a href="{{ route('crew.crews.show', $a->crew) }}" class="text-decoration-none fw-medium">{{ $a->crew->full_name }}</a> <span class="text-muted">{{ $a->crew->crew_no }} · {{ badge('crew_status', $a->crew->status) }}</span></dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Kapal') }}</dt>
                        <dd class="col-sm-8"><a href="{{ route('vessels.vessels.show', $a->vessel) }}" class="text-decoration-none">{{ $a->vessel->name }}</a> <span class="text-muted">({{ \App\Support\Options::translateValue($a->vessel->vesselType->name) }} · {{ $a->vessel->principal->name }})</span></dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Rank') }}</dt><dd class="col-sm-8">{{ $a->rank->code }} – {{ \App\Support\Options::translateValue($a->rank->name) }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Rencana') }}</dt><dd class="col-sm-8">{{ fdate($a->planned_sign_on) }} {{ __('s/d') }} {{ fdate($a->planned_sign_off) }}</dd>
                        @if ($a->reliefFor)
                            <dt class="col-sm-4 text-muted fw-normal">{{ __('Menggantikan') }}</dt><dd class="col-sm-8">{{ $a->reliefFor->crew->full_name }} ({{ $a->reliefFor->assignment_no }})</dd>
                        @endif
                        @if ($a->reliefs->isNotEmpty())
                            <dt class="col-sm-4 text-muted fw-normal">{{ __('Digantikan oleh') }}</dt>
                            <dd class="col-sm-8">@foreach ($a->reliefs as $r)<a href="{{ route('services.assignments.show', $r) }}">{{ $r->crew->full_name }}</a> {{ badge('assignment_status', $r->status) }} @endforeach</dd>
                        @endif
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Sign On') }}</dt><dd class="col-sm-8">{{ fdate($a->sign_on_date) }} {{ $a->signOnPort ? '· '.$a->signOnPort->name : '' }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Sign Off') }}</dt><dd class="col-sm-8">{{ fdate($a->sign_off_date) }} {{ $a->signOffPort ? '· '.$a->signOffPort->name : '' }} {{ $a->sign_off_reason ? '· '.$o::label('sign_off_reason', $a->sign_off_reason) : '' }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Diajukan oleh') }}</dt><dd class="col-sm-8">{{ $a->creator?->name ?? '—' }} · {{ $a->created_at->translatedFormat('d M Y H:i') }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">{{ __('Disetujui oleh') }}</dt><dd class="col-sm-8">{{ $a->approver?->name ?? '—' }} {{ $a->approved_at ? '· '.$a->approved_at->translatedFormat('d M Y H:i') : '' }}</dd>
                        @if ($a->notes)<dt class="col-sm-4 text-muted fw-normal">{{ __('Catatan') }}</dt><dd class="col-sm-8 mb-0">{{ $a->notes }}</dd>@endif
                    </dl>
                </div>
            </div>

            {{-- Kontrak --}}
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ __('Kontrak') }}</span>
                    @if ($a->contract)
                        <div class="d-flex gap-2">
                            @if ($a->contract->file_url)<a href="{{ $a->contract->file_url }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-paperclip"></i> {{ __('File') }}</a>@endif
                            <a href="{{ route('services.contracts.pdf', $a->contract) }}" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-file-pdf"></i> {{ __('Cetak') }}</a>
                        </div>
                    @endif
                </div>
                @php
                    $c = $a->contract;
                    $canContract = auth()->user()->can('contracts.create') || auth()->user()->can('contracts.edit');
                    $w = $defaultWage;
                @endphp
                @if ($c && ! $canContract)
                    <div class="card-body small">
                        {{ $c->contract_no }} · {{ $c->duration_months }} {{ __('bulan ·') }} {{ fdate($c->start_date) }} – {{ fdate($c->end_date) }}<br>
                        {{ __('Total') }} {{ money($c->total_wage, $c->currency->code) }}{{ __('/bulan') }}
                    </div>
                @elseif ($canContract && $a->status !== 'cancelled')
                    <form method="POST" action="{{ route('services.contracts.save', $a) }}" enctype="multipart/form-data" class="card-body" novalidate>
                        @csrf
                        @if (! $c && $w)
                            <div class="alert alert-info small py-2">{{ __('Gaji default dari Wage Scale (') }}{{ $w->principal?->name ?? 'umum' }}{{ \App\Support\Options::translateValue($w->vesselType ? ' · '.$w->vesselType->name : '') }}).</div>
                        @elseif (! $c)
                            <div class="alert alert-warning small py-2">{{ __('Wage scale untuk rank & kapal ini belum ada. Isi gaji secara manual.') }}</div>
                        @endif
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'contract_no', 'label' => __('No. Kontrak'), 'value' => $c?->contract_no, 'col' => 'col-md-4', 'placeholder' => __('otomatis')])
                            @include('partials.field', ['name' => 'duration_months', 'label' => __('Durasi (bulan)'), 'type' => 'number', 'value' => $c?->duration_months ?? max(1, (int) round($a->planned_sign_on->diffInMonths($a->planned_sign_off))), 'required' => true, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'currency_id', 'label' => __('Mata Uang'), 'type' => 'select', 'options' => $currencies, 'value' => $c?->currency_id ?? $w?->currency_id, 'required' => true, 'col' => 'col-md-4'])
                            @include('partials.field', ['name' => 'start_date', 'label' => __('Mulai'), 'type' => 'date', 'value' => $c?->start_date ?? ($a->sign_on_date ?? $a->planned_sign_on), 'required' => true, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'end_date', 'label' => __('Selesai'), 'type' => 'date', 'value' => $c?->end_date, 'col' => 'col-md-6', 'help' => __('Kosongkan untuk dihitung otomatis dari durasi')])
                            @include('partials.field', ['name' => 'basic_wage', 'label' => __('Gaji Pokok'), 'type' => 'number', 'step' => '0.01', 'value' => $c?->basic_wage ?? $w?->basic_wage, 'required' => true, 'col' => 'col-md-3'])
                            @include('partials.field', ['name' => 'fixed_overtime', 'label' => 'Fixed Overtime', 'type' => 'number', 'step' => '0.01', 'value' => $c?->fixed_overtime ?? $w?->fixed_overtime, 'col' => 'col-md-3'])
                            @include('partials.field', ['name' => 'leave_pay', 'label' => 'Leave Pay', 'type' => 'number', 'step' => '0.01', 'value' => $c?->leave_pay ?? $w?->leave_pay, 'col' => 'col-md-3'])
                            @include('partials.field', ['name' => 'other_allowance', 'label' => __('Tunjangan Lain'), 'type' => 'number', 'step' => '0.01', 'value' => $c?->other_allowance ?? $w?->other_allowance, 'col' => 'col-md-3'])
                            @include('partials.field', ['name' => 'file', 'label' => __('File Kontrak (PDF)'), 'type' => 'file', 'accept' => '.pdf', 'fileUrl' => $c?->file_url, 'col' => 'col-md-6'])
                            @include('partials.field', ['name' => 'notes', 'label' => __('Catatan'), 'value' => $c?->notes, 'col' => 'col-md-6'])
                        </div>
                        <button class="btn btn-primary btn-sm mt-3"><i class="bi bi-check-lg me-1"></i>{{ $c ? __('Perbarui Kontrak') : __('Simpan Kontrak') }}</button>
                    </form>
                @else
                    <div class="card-body text-muted small">{{ __('Belum ada kontrak.') }}</div>
                @endif
            </div>
        </div>

        <div class="col-lg-5">
            {{-- Aksi sesuai status --}}
            @if ($a->status === 'proposed')
                <div class="card mb-4 border-warning">
                    <div class="card-header">{{ __('Menunggu Approval Manager') }}</div>
                    <div class="card-body">
                        @can('assignments.approve')
                            <form method="POST" action="{{ route('services.assignments.approve', $a) }}" data-confirm="{{ __('Setujui penempatan ini?') }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-success w-100" @disabled($liveCheck && ! $liveCheck['eligible'])><i class="bi bi-check2-circle me-1"></i>{{ __('Setujui Penempatan') }}</button>
                            </form>
                        @else
                            <p class="small text-muted mb-0">{{ __('Penempatan harus disetujui Manager sebelum sign on.') }}</p>
                        @endcan
                    </div>
                </div>
            @endif

            @if ($a->status === 'approved')
                @canany(['sign-on-off.create', 'sign-on-off.edit'])
                    <div class="card mb-4 border-primary">
                        <div class="card-header">{{ __('Sign On') }}</div>
                        <form method="POST" action="{{ route('services.sign.on', $a) }}" class="card-body" novalidate>
                            @csrf
                            <div class="row g-2">
                                @include('partials.field', ['name' => 'sign_on_date', 'label' => __('Tanggal'), 'type' => 'date', 'value' => $a->planned_sign_on->lt(today()) ? $a->planned_sign_on : today(), 'required' => true, 'col' => 'col-md-5'])
                                @include('partials.field', ['name' => 'sign_on_port_id', 'label' => __('Pelabuhan'), 'type' => 'select', 'options' => $ports, 'required' => true, 'col' => 'col-md-7'])
                            </div>
                            <button class="btn btn-primary w-100 mt-3"><i class="bi bi-box-arrow-in-right me-1"></i>{{ __('Sign On') }}</button>
                        </form>
                    </div>
                @endcanany
            @endif

            @if ($a->status === 'onboard')
                @canany(['sign-on-off.create', 'sign-on-off.edit'])
                    <div class="card mb-4 border-primary">
                        <div class="card-header">{{ __('Sign Off') }}</div>
                        <form method="POST" action="{{ route('services.sign.off', $a) }}" class="card-body" novalidate data-confirm="{{ __('Proses sign off crew ini?') }}">
                            @csrf
                            <div class="row g-2">
                                @include('partials.field', ['name' => 'sign_off_date', 'label' => __('Tanggal'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-md-5'])
                                @include('partials.field', ['name' => 'sign_off_port_id', 'label' => __('Pelabuhan'), 'type' => 'select', 'options' => $ports, 'required' => true, 'col' => 'col-md-7'])
                                @include('partials.field', ['name' => 'sign_off_reason', 'label' => __('Alasan'), 'type' => 'select', 'options' => $o::get('sign_off_reason'), 'value' => 'contract_end', 'required' => true, 'col' => 'col-12'])
                            </div>
                            <p class="small text-muted mt-2 mb-0">{{ __('Riwayat berlayar dibuat otomatis dan status crew kembali Standby.') }}</p>
                            <button class="btn btn-primary w-100 mt-2"><i class="bi bi-box-arrow-right me-1"></i>{{ __('Sign Off') }}</button>
                        </form>
                    </div>
                @endcanany
            @endif

            {{-- Cek kelayakan --}}
            <div class="card mb-4">
                <div class="card-header">{{ __('Cek Kelayakan') }} {{ $liveCheck ? __('(terkini)') : __('(saat diajukan/disetujui)') }}</div>
                <div class="card-body small">
                    @php $chk = $liveCheck ?? $a->eligibility_snapshot; @endphp
                    @if ($chk)
                        @if ($chk['eligible'])
                            <div class="text-success mb-2"><i class="bi bi-check-circle me-1"></i>{{ __('Lolos cek kelayakan') }}</div>
                        @else
                            <div class="text-danger mb-1"><i class="bi bi-x-octagon me-1"></i>{{ __('Tidak lolos:') }}</div>
                            <ul class="ps-3 text-danger">@foreach ($chk['issues'] as $i)<li>{{ \App\Support\SystemText::translate($i) }}</li>@endforeach</ul>
                        @endif
                        @foreach ($chk['required_certificates'] ?? [] as $rc)
                            <div><i class="bi {{ $rc['ok'] ? 'bi-check-circle text-success' : 'bi-x-circle text-danger' }} me-1"></i>{{ __($rc['name']) }} <span class="text-muted">{{ \App\Support\SystemText::translate($rc['note']) }}</span></div>
                        @endforeach
                        <div class="text-muted mt-2">{{ __('Dicek') }} {{ \Illuminate\Support\Carbon::parse($chk['checked_at'])->translatedFormat('d M Y H:i') }}</div>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </div>
            </div>

            @if ($a->travelRequests->isNotEmpty())
                <div class="card mb-4">
                    <div class="card-header">{{ __('Travel Request') }}</div>
                    <ul class="list-group list-group-flush small">
                        @foreach ($a->travelRequests as $tr)
                            <li class="list-group-item d-flex justify-content-between">
                                <a href="{{ route('travel.requests.show', $tr) }}" class="text-decoration-none">{{ $tr->request_no }} · {{ $o::label('travel_purpose', $tr->purpose) }}</a>
                                {{ badge('travel_status', $tr->status) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($a->isEditable())
                @can('assignments.edit')
                    <div class="card">
                        <div class="card-header">{{ __('Batalkan Penempatan') }}</div>
                        <form method="POST" action="{{ route('services.assignments.cancel', $a) }}" class="card-body" data-confirm="{{ __('Batalkan penempatan ini?') }}">
                            @csrf @method('PATCH')
                            <input type="text" name="cancel_reason" class="form-control form-control-sm mb-2 @error('cancel_reason') is-invalid @enderror" placeholder="{{ __('Alasan pembatalan') }}" required>
                            @error('cancel_reason')<div class="invalid-feedback mb-2">{{ $message }}</div>@enderror
                            <button class="btn btn-outline-danger btn-sm w-100">{{ __('Batalkan') }}</button>
                        </form>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endsection
