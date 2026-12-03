<div class="alert alert-info small mt-3"><i class="bi bi-shield-check me-1"></i>{{ __('Dokumen, sertifikat, dan medical perlu diverifikasi Manager atau petugas berizin sebelum crew dapat sign on. Perubahan data membatalkan verifikasi sebelumnya.') }}</div>
@can('crews.verify')
    @foreach ($items as $item)
        <div class="modal fade" id="review-{{ $type }}-{{ $item->id }}" tabindex="-1" aria-labelledby="review-title-{{ $type }}-{{ $item->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><h2 class="modal-title fs-6" id="review-title-{{ $type }}-{{ $item->id }}">{{ __('Pemeriksaan data & berkas') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button></div>
                <div class="modal-body">
                    <p class="fw-semibold mb-1">{{ $crew->full_name }}</p>
                    <p class="small text-muted">{{ __($item->documentType?->name ?? $item->certificateType?->name ?? __('Medical Check-up')) }} · {{ $item->number ?? $item->certificate_number ?? '—' }}</p>
                    @if ($item->file_url)<a href="{{ $item->file_url }}" class="btn btn-light btn-sm mb-3" target="_blank" rel="noopener"><i class="bi bi-paperclip me-1"></i>{{ __('Buka berkas untuk diperiksa') }}</a>@else<p class="alert alert-warning small">{{ __('Belum ada berkas terunggah. Cantumkan dasar pemeriksaan pada catatan.') }}</p>@endif
                    <form method="POST" action="{{ route('crew.records.verify', [$crew, $type, $item->id]) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="version" value="{{ $item->verificationFingerprint() }}">
                        <label class="form-label" for="review-status-{{ $type }}-{{ $item->id }}">{{ __('Hasil pemeriksaan') }}</label>
                        <select name="status" id="review-status-{{ $type }}-{{ $item->id }}" class="form-select mb-3"><option value="verified">{{ __('Terverifikasi') }}</option><option value="rejected">{{ __('Ditolak') }}</option></select>
                        <label class="form-label" for="review-notes-{{ $type }}-{{ $item->id }}">{{ __('Catatan pemeriksaan') }}</label>
                        <textarea name="notes" id="review-notes-{{ $type }}-{{ $item->id }}" class="form-control" rows="3" maxlength="2000" @required(! $item->file_path)></textarea>
                        <p class="form-text">{{ __('Wajib untuk penolakan atau pemeriksaan tanpa berkas. Riwayat pemeriksaan akan disimpan.') }}</p>
                        <div class="d-flex justify-content-end gap-2 mt-3"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Batal') }}</button><button type="submit" class="btn btn-primary">{{ __('Simpan pemeriksaan') }}</button></div>
                    </form>
                    @if (($reviews[$item->id] ?? collect())->isNotEmpty())
                        <details class="mt-4 small"><summary>{{ __('Riwayat pemeriksaan') }}</summary>
                            @foreach ($reviews[$item->id] as $review)<div class="border-top mt-2 pt-2"><strong>{{ $review->status === 'verified' ? __('Terverifikasi') : __('Ditolak') }}</strong> · {{ $review->reviewer?->name ?? __('Pengguna dihapus') }}<span class="text-muted d-block">{{ $review->created_at->translatedFormat('d M Y H:i') }}</span><p class="mb-1">{{ $review->notes }}</p></div>@endforeach
                        </details>
                    @endif
                </div>
            </div></div>
        </div>
    @endforeach
@endcan
