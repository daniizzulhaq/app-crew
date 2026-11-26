{{-- Pesan sukses/gagal ditampilkan sebagai toast di layouts/app. Di sini hanya ringkasan error validasi. --}}
@php $businessErrors = array_merge($errors->get('status'), $errors->get('eligibility'), $errors->get('contract'), $errors->get('verification')); @endphp
@if ($businessErrors)
    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
        <i class="bi bi-x-octagon mt-1"></i>
        <div>
            <strong>{{ __('Tindakan ditolak:') }}</strong>
            <ul class="mb-0 ps-3">@foreach ($businessErrors as $msg)<li>{{ $msg }}</li>@endforeach</ul>
        </div>
    </div>
@elseif ($errors->any() && ! isset($hideErrorSummary))
    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
        <i class="bi bi-exclamation-octagon mt-1"></i>
        <div>
            <strong>{{ __('Data belum bisa disimpan.') }}</strong> {{ __('Perbaiki isian yang ditandai merah, lalu simpan lagi.') }}
            @php $unbound = collect($errors->all()); @endphp
            @if ($unbound->isNotEmpty())<ul class="mb-0 ps-3 small">@foreach ($unbound->unique() as $m)<li>{{ $m }}</li>@endforeach</ul>@endif
        </div>
    </div>
@endif
