@extends('layouts.app')

@section('title', 'Certificate Matrix')

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Certificate Matrix', 'breadcrumbs' => ['Directories' => null, 'Certificate Matrix' => null]])

    @if (! $selected)
        <div class="card"><div class="empty-state"><i class="bi bi-diagram-3"></i>{{ __('Tambahkan Vessel Type terlebih dahulu.') }}</div></div>
    @else
        @php $canEdit = auth()->user()->can('certificate-matrix.edit'); @endphp

        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap align-items-end gap-3">
                <form method="GET" class="d-flex align-items-end gap-2">
                    <div>
                        <label class="form-label small mb-1">{{ __('Jenis Kapal') }}</label>
                        <select name="vessel_type_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($vesselTypes as $vt)
                                <option value="{{ $vt->id }}" @selected($vt->id === $selected->id)>{{ $vt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>

                @if ($canEdit && $vesselTypes->count() > 1)
                    <form method="POST" action="{{ route('directories.certificate-matrix.copy', $selected) }}" class="d-flex align-items-end gap-2 ms-md-auto"
                          data-confirm="Matrix {{ $selected->name }} akan diganti dengan salinan. Lanjutkan?">
                        @csrf
                        <div>
                            <label class="form-label small mb-1">{{ __('Salin dari') }}</label>
                            <select name="from_vessel_type_id" class="form-select form-select-sm" required>
                                @foreach ($vesselTypes->where('id', '!=', $selected->id) as $vt)
                                    <option value="{{ $vt->id }}">{{ $vt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-copy me-1"></i>{{ __('Salin') }}</button>
                    </form>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('directories.certificate-matrix.update', $selected) }}">
            @csrf @method('PUT')
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ __('Sertifikat wajib per rank —') }} {{ $selected->name }}</span>
                    @if ($canEdit)
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-light" data-check-all="1">{{ __('Centang semua') }}</button>
                            <button type="button" class="btn btn-sm btn-light" data-check-all="0">{{ __('Kosongkan') }}</button>
                        </div>
                    @endif
                </div>
                <div class="table-responsive" style="max-height: 70vh">
                    <table class="table table-sm table-bordered perm-matrix mb-0 matrix-table">
                        <thead class="sticky-top">
                        <tr>
                            <th class="sticky-col bg-light">{{ __('Rank') }}</th>
                            @foreach ($certTypes as $ct)
                                <th class="text-center matrix-head" title="{{ __($ct->name) }}" data-bs-toggle="tooltip"><span>{{ $ct->code }}</span></th>
                            @endforeach
                        </tr>
                        </thead>
                        <tbody>
                        @php $currentDept = null; @endphp
                        @foreach ($ranks as $rank)
                            @if ($currentDept !== $rank->department)
                                @php $currentDept = $rank->department; @endphp
                                <tr class="group-row"><td colspan="{{ $certTypes->count() + 1 }}">{{ $rank->department_label }}</td></tr>
                            @endif
                            @php $owned = $matrix->get($rank->id, []); @endphp
                            <tr>
                                <td class="sticky-col bg-white text-nowrap">
                                    @if ($canEdit)
                                        <input type="checkbox" class="form-check-input me-1" data-check-row="r{{ $rank->id }}" title="{{ __('Centang semua untuk rank ini') }}">
                                    @endif
                                    <span class="fw-medium">{{ $rank->code }}</span> <span class="text-muted small">{{ $rank->name }}</span>
                                </td>
                                @foreach ($certTypes as $ct)
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input" name="matrix[{{ $rank->id }}][]" value="{{ $ct->id }}"
                                               data-row="r{{ $rank->id }}" aria-label="{{ $rank->code }} - {{ $ct->code }}"
                                               @checked(in_array($ct->id, $owned)) @disabled(! $canEdit)>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($canEdit)
                    <div class="card-footer bg-white">
                        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan Matrix') }}</button>
                    </div>
                @endif
            </div>
        </form>

        <div class="card mt-3">
            <div class="card-body small text-muted">
                <strong>{{ __('Keterangan kode:') }}</strong>
                @foreach ($certTypes as $ct)
                    <span class="me-3 text-nowrap"><strong>{{ $ct->code }}</strong> = {{ __($ct->name) }}</span>
                @endforeach
            </div>
        </div>
    @endif
@endsection
