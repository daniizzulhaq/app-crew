@php $type = 'banks'; @endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Rekening Bank') }}</span>
        @can('crews.edit')<button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</button>@endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Bank') }}</th><th>{{ __('No. Rekening') }}</th><th>{{ __('Atas Nama') }}</th><th>{{ __('Cabang') }}</th><th>{{ __('Mata Uang') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="fw-medium">{{ $item->bank->name }} @if ($item->is_primary)<span class="badge text-bg-primary ms-1">{{ __('Utama') }}</span>@endif</td>
                    <td>{{ $item->account_number }}</td>
                    <td>{{ $item->account_name }}</td>
                    <td>{{ $item->branch ?: '—' }}</td>
                    <td>{{ $item->currency?->code ?? '—' }}</td>
                    <td class="text-end text-nowrap">@include('crew.crews.tabs._row-actions')</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state">{{ __('Belum ada rekening bank.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('crew.crews.tabs._add-modal', ['title' => __('Rekening Bank'), 'record' => new \App\Models\CrewBankAccount(['is_primary' => $items->isEmpty(), 'account_name' => $crew->full_name])])
