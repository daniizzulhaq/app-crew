<div class="card-header d-flex flex-wrap justify-content-between gap-2">
    <span>{{ __('Training Matrix — persyaratan sertifikat, dokumen & medical crew onboard') }}</span>
    @include('fleet.partials.legend', ['withOptional' => true])
</div>
<div class="table-responsive">
    <table class="table table-sm table-bordered matrix-table mb-0">
        <thead>
        <tr>
            <th class="align-bottom">{{ __('Rank') }}</th>
            <th class="align-bottom">{{ __('Crew') }}</th>
            @foreach ($columns as $col)
                <th class="rot" title="{{ __($col['group']) }}">{{ __($col['name']) }}</th>
            @endforeach
            <th class="align-bottom">{{ __('Status') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $i => $r)
            <tr>
                <td class="name"><strong>{{ $r['rank']?->code }}</strong></td>
                <td class="name"><a href="{{ route('fleet.crew', [$vessel, $r['crew']]) }}" class="text-decoration-none">{{ $r['crew']->full_name }}</a></td>
                @foreach ($columns as $key => $col)
                    @php $cell = $cells[$i]->get($key); @endphp
                    <td title="{{ $cell ? ($cell['number'] ? 'No. '.$cell['number'].' · ' : '').($cell['expiry'] ? __('s/d').' '.fdate($cell['expiry']) : '') : __('Tidak wajib') }}">
                        @include('fleet.partials.comply-icon', ['status' => $cell['status'] ?? null])
                    </td>
                @endforeach
                <td class="name">@include('fleet.partials.crew-status', ['c' => $r['compliance']])</td>
            </tr>
        @empty
            <tr><td colspan="{{ $columns->count() + 3 }}"><div class="empty-state">{{ __('Belum ada crew onboard.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($rows->isNotEmpty() && $columns->where('group', __('Sertifikat Wajib (Matrix)'))->isEmpty())
    <div class="card-footer bg-white small text-muted">
        <i class="bi bi-info-circle me-1"></i>{{ __('Certificate Matrix untuk jenis kapal :type belum diatur.', ['type' => $vessel->vesselType?->name]) }}
        @can('certificate-matrix.view') <a href="{{ route('directories.certificate-matrix.index') }}">{{ __('Atur Certificate Matrix') }}</a>@endcan
    </div>
@endif
