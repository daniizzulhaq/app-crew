{{-- Modal tambah data turunan crew. Butuh: $crew, $type, $title, $record (model kosong) --}}
@can('crews.edit')
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" action="{{ route('crew.records.store', [$crew, $type]) }}" enctype="multipart/form-data" class="modal-content" novalidate>
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-6">{{ __('Tambah') }} {{ $title }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body">
                    @include('crew.records.fields.'.$type, ['record' => $record])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                </div>
            </form>
        </div>
    </div>
    {{-- Buka kembali modal jika validasi gagal --}}
    @if ($errors->any())
        @push('scripts')
            <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('addModal')).show());</script>
        @endpush
    @endif
@endcan
