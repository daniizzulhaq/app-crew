@php $type = 'families'; @endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ __('Keluarga & Next of Kin') }}</span>
        @can('crews.edit')<button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }}</button>@endcan
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Nama') }}</th><th>{{ __('Hubungan') }}</th><th>{{ __('Tempat, Tgl Lahir') }}</th><th>{{ __('Telepon') }}</th><th>{{ __('Alamat') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="fw-medium">{{ $item->name }} @if ($item->is_next_of_kin)<span class="badge text-bg-primary ms-1">{{ __('Next of Kin') }}</span>@endif</td>
                    <td>{{ \App\Support\Options::label('relationship', $item->relationship) }}</td>
                    <td>{{ $item->birth_place ?: '-' }}, {{ fdate($item->birth_date) }}</td>
                    <td>{{ $item->phone ?: '—' }}</td>
                    <td class="small">{{ $item->address ?: '—' }}</td>
                    <td class="text-end text-nowrap">@include('crew.crews.tabs._row-actions')</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state">{{ __('Belum ada data keluarga.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('crew.crews.tabs._add-modal', ['title' => __('Data Keluarga'), 'record' => new \App\Models\CrewFamily(['is_next_of_kin' => $items->isEmpty()])])
