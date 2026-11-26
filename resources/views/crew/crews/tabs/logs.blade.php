<div class="card">
    <div class="card-header">{{ __('Log Aktivitas') }}</div>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>{{ __('Waktu') }}</th><th>{{ __('User') }}</th><th>{{ __('Data') }}</th><th>{{ __('Aksi') }}</th><th>{{ __('Perubahan') }}</th></tr></thead>
            <tbody>
            @forelse ($items as $log)
                @php $changes = $log->attribute_changes ?? collect(); $new = (array) ($changes['attributes'] ?? []); @endphp
                <tr>
                    <td class="small text-nowrap">{{ $log->created_at->translatedFormat('d M Y H:i') }}</td>
                    <td>{{ $log->causer?->name ?? __('Sistem') }}</td>
                    <td class="small">{{ class_basename($log->subject_type) }}</td>
                    <td class="text-capitalize">{{ __($log->description) }}</td>
                    <td class="small text-muted">
                        {{ \Illuminate\Support\Str::limit(collect($new)->except(['crew_id'])->map(fn ($v, $k) => $k.': '.(is_array($v) ? json_encode($v) : $v))->implode(', '), 120) }}
                        @can('activity-logs.view')
                            <a href="{{ route('system.activity-logs.show', $log) }}" class="ms-1">{{ __('detail') }}</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state">{{ __('Belum ada aktivitas.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
</div>
