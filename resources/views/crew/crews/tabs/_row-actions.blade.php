{{-- Tombol ubah/hapus untuk data turunan crew. Butuh: $crew, $type, $item --}}
@can('crews.edit')
    <a href="{{ route('crew.records.edit', [$crew, $type, $item->id]) }}" class="btn btn-sm btn-light" title="{{ __('Ubah') }}"><i class="bi bi-pencil"></i></a>
    <form method="POST" action="{{ route('crew.records.destroy', [$crew, $type, $item->id]) }}" class="d-inline" data-confirm="{{ __('Hapus data ini?') }}">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-light text-danger" title="{{ __('Hapus') }}"><i class="bi bi-trash"></i></button>
    </form>
@endcan
