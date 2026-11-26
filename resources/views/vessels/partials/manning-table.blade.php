{{-- Perbandingan manning scale vs crew onboard. Butuh: $comparison --}}
<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead>
        <tr><th>{{ __('Rank') }}</th><th class="text-center">{{ __('Dibutuhkan') }}</th><th class="text-center">{{ __('Onboard') }}</th><th>{{ __('Crew Onboard') }}</th><th>{{ __('Akhir Kontrak') }}</th></tr>
        </thead>
        <tbody>
        @forelse ($comparison as $row)
            @php $list = $row['onboard']; @endphp
            @foreach (range(0, max($row['required'], $list->count(), 1) - 1) as $i)
                @php $a = $list->get($i); @endphp
                <tr class="{{ ! $a && $i < $row['required'] ? 'table-danger-subtle' : '' }}">
                    @if ($i === 0)
                        <td rowspan="{{ max($row['required'], $list->count(), 1) }}" class="fw-medium">
                            {{ $row['rank']->code }} <span class="text-muted small d-block">{{ $row['rank']->name }}</span>
                        </td>
                        <td rowspan="{{ max($row['required'], $list->count(), 1) }}" class="text-center">{{ $row['required'] }}</td>
                        <td rowspan="{{ max($row['required'], $list->count(), 1) }}" class="text-center">
                            {{ $list->count() }}
                            @if ($row['vacant']) <span class="badge text-bg-danger ms-1">-{{ $row['vacant'] }}</span> @endif
                            @if ($list->count() > $row['required']) <span class="badge text-bg-warning ms-1">+{{ $list->count() - $row['required'] }}</span> @endif
                        </td>
                    @endif
                    @if ($a)
                        <td>
                            <a href="{{ route('crew.crews.show', $a->crew_id) }}" class="text-decoration-none">{{ $a->crew->full_name }}</a>
                            <span class="text-muted small">{{ __('· sign on') }} {{ fdate($a->sign_on_date) }}</span>
                        </td>
                        <td>{{ expiry_badge($a->end_date) }}</td>
                    @elseif ($i < $row['required'])
                        <td colspan="2" class="text-danger small"><i class="bi bi-exclamation-circle me-1"></i>{{ __('Posisi kosong') }}</td>
                    @else
                        <td colspan="2" class="text-muted small">—</td>
                    @endif
                </tr>
            @endforeach
        @empty
            <tr><td colspan="5"><div class="empty-state">{{ __('Manning scale belum diatur.') }}</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
