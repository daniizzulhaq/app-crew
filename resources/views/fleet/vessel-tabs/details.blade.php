<div class="card-header d-flex justify-content-between align-items-center">
    <span>{{ __('Vessel Details') }}</span>
    @can('vessels.edit')
        <a href="{{ route('vessels.vessels.edit', $vessel) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah Data Kapal') }}</a>
    @endcan
</div>
<div class="card-body">
    <div class="row g-4">
        <div class="col-lg-6">
            <table class="table table-sm crew-info mb-3">
                @foreach ([
                    __('Nama Kapal') => $vessel->name,
                    'IMO' => $vessel->imo_number,
                    'Call Sign' => $vessel->call_sign ?: '—',
                    __('Jenis Kapal') => $vessel->vesselType?->name,
                    'Principal / Owner' => $vessel->principal?->name,
                    __('Bendera') => $vessel->flag?->name ?? '—',
                    'GT' => $vessel->gt ? number_format($vessel->gt) : '—',
                    'DWT' => $vessel->dwt ? number_format($vessel->dwt) : '—',
                    __('Tahun Pembuatan') => $vessel->year_built ?? '—',
                    'Status' => \App\Support\Options::label('vessel_status', $vessel->status),
                    __('Catatan') => $vessel->notes ?: '—',
                ] as $k => $v)
                    <tr><td class="k" style="width:40%">{{ __($k) }}</td><td class="v">{{ $v }}</td></tr>
                @endforeach
            </table>

            <div class="border rounded p-3">
                <div class="small text-muted text-uppercase mb-2">{{ __('Log Perubahan Kapal & PIC') }}</div>
                @forelse ($logs as $log)
                    @php $attrs = $log->properties['attributes'] ?? $log->properties['old'] ?? []; @endphp
                    <div class="small mb-1">
                        <span class="text-muted">{{ $log->created_at->translatedFormat('d M Y H:i') }}</span> ·
                        {{ $log->causer?->name ?? __('Sistem') }} —
                        @if ($log->subject_type === \App\Models\VesselPic::class)
                            {{ __('PIC') }} {{ \App\Support\Options::label('pic_role', $attrs['role'] ?? null) }}
                            ({{ \App\Models\User::find($attrs['user_id'] ?? 0)?->name ?? '—' }})
                        @endif
                        {{ __($log->description) }}
                    </div>
                @empty
                    <div class="small text-muted">{{ __('Belum ada log.') }}</div>
                @endforelse
            </div>
        </div>

        <div class="col-lg-6">
            {{-- Fleet --}}
            <div class="border rounded p-3 mb-3">
                <div class="small text-muted text-uppercase mb-2">{{ __('Fleet / Vessel Group') }}</div>
                @if ($vessel->fleet)
                    <div class="fw-semibold">{{ $vessel->fleet->name }} <span class="text-muted small">{{ $vessel->fleet->code }}</span></div>
                    <div class="small">{{ __('Fleet Manager:') }} <strong>{{ $vessel->fleet->manager?->name ?? '—' }}</strong>
                        @if ($vessel->fleet->manager)<span class="text-muted">· {{ $vessel->fleet->manager->email }}</span>@endif</div>
                @else
                    <div class="text-muted small">{{ __('Kapal ini belum masuk fleet mana pun.') }}</div>
                @endif
                @can('vessel-pics.edit')
                    <form method="POST" action="{{ route('fleet.pics.assign-fleet', $vessel) }}" class="d-flex gap-2 mt-2">
                        @csrf @method('PATCH')
                        <select name="fleet_id" class="form-select form-select-sm">
                            <option value="">- {{ __('Tanpa Fleet') }} -</option>
                            @foreach ($fleets as $f)<option value="{{ $f->id }}" @selected($vessel->fleet_id === $f->id)>{{ $f->name }}</option>@endforeach
                        </select>
                        <button class="btn btn-primary btn-sm text-nowrap">{{ __('Pindahkan') }}</button>
                    </form>
                @endcan
            </div>

            {{-- PIC --}}
            <div class="border rounded p-3">
                <div class="small text-muted text-uppercase mb-2">{{ __('PIC Kapal (Penanggung Jawab)') }}</div>
                @include('fleet.partials.pic-list', ['vessel' => $vessel, 'pics' => $vessel->pics])
                @can('vessel-pics.edit')
                    @include('fleet.partials.pic-form', ['vessel' => $vessel])
                @endcan
            </div>
        </div>
    </div>
</div>
