@extends('layouts.app')
@section('title', __('Kesehatan Sistem'))
@section('page-actions')<a href="{{ route('system.settings.edit') }}" class="btn btn-light"><i class="bi bi-gear me-1"></i>{{ __('Pengaturan Perusahaan') }}</a>@endsection
@section('content')
    @include('layouts.partials.page-header', ['title' => __('Kesehatan Sistem'), 'breadcrumbs' => ['System' => null, 'Kesehatan Sistem' => null], 'desc' => __('Pantau backup, scheduler, dan hasil pengiriman pengingat tanpa membuka data konfigurasi rahasia.')])
    @php
        $schedulerOk = $heartbeat && \Illuminate\Support\Carbon::parse($heartbeat)->gte(now()->subMinutes(5));
        $backupOk = $backup && $backup->created_at->gte(now()->subHours(36));
        $emailConfigured = ! in_array($mailer, ['log', 'array']);
        $statusLabels = ['running' => __('Berjalan'), 'success' => __('Berhasil'), 'failed' => __('Gagal'), 'skipped' => __('Tidak dikirim')];
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-md-4"><section class="card h-100"><div class="card-body"><i class="bi bi-database-lock fs-4"></i><h2 class="h6 mt-3">{{ __('Backup terenkripsi') }}</h2><span class="badge badge-{{ $backupOk ? 'success' : 'warning' }}">{{ $backupOk ? __('Tersedia') : __('Perlu perhatian') }}</span><p class="small text-muted mt-3 mb-1">{{ $backup ? $backup->created_at->translatedFormat('d M Y H:i') : __('Belum ada backup berhasil yang tercatat.') }}</p><small>{{ __('Database dan berkas; integritas diperiksa dengan checksum.') }}</small></div></section></div>
        <div class="col-md-4"><section class="card h-100"><div class="card-body"><i class="bi bi-clock-history fs-4"></i><h2 class="h6 mt-3">{{ __('Scheduler') }}</h2><span class="badge badge-{{ $schedulerOk ? 'success' : 'warning' }}">{{ $schedulerOk ? __('Aktif') : __('Belum terdeteksi') }}</span><p class="small text-muted mt-3 mb-1">{{ $heartbeat ? __('Terakhir terdeteksi:').' '.\Illuminate\Support\Carbon::parse($heartbeat)->translatedFormat('d M Y H:i') : __('Jadwal otomatis memerlukan scheduler server.') }}</p><small>{{ __('Backup 01:00; pengingat kedaluwarsa 07:00, zona waktu aplikasi.') }}</small></div></section></div>
        <div class="col-md-4"><section class="card h-100"><div class="card-body"><i class="bi bi-envelope-check fs-4"></i><h2 class="h6 mt-3">{{ __('Pengingat email') }}</h2><span class="badge badge-{{ $emailConfigured ? 'info' : 'warning' }}">{{ $emailConfigured ? __('Transport terkonfigurasi') : __('Belum aktif') }}</span><p class="small text-muted mt-3 mb-1">{{ $emailConfigured ? __('Pengiriman nyata harus dikonfirmasi dari riwayat di bawah.') : __('Mode log/array tidak mengirim email ke penerima.') }}</p><small>{{ $reminder ? __($statusLabels[$reminder->status] ?? $reminder->status).' · '.$reminder->created_at->translatedFormat('d M Y H:i') : __('Belum ada pengiriman yang tercatat.') }}</small></div></section></div>
    </div>
    <section class="card"><div class="card-header">{{ __('Riwayat operasional') }}</div><div class="table-responsive"><table class="table"><thead><tr><th>{{ __('Waktu') }}</th><th>{{ __('Proses') }}</th><th>{{ __('Status') }}</th><th>{{ __('Keterangan') }}</th></tr></thead><tbody>
    @forelse ($runs as $run)<tr><td class="text-nowrap">{{ $run->created_at->translatedFormat('d M Y H:i') }}</td><td>{{ $run->type === 'backup' ? __('Backup') : __('Pengingat kedaluwarsa') }}</td><td><span class="badge badge-{{ ['success' => 'success', 'failed' => 'danger', 'skipped' => 'warning', 'running' => 'info'][$run->status] ?? 'secondary' }}">{{ __($statusLabels[$run->status] ?? $run->status) }}</span></td><td>{{ \App\Support\SystemText::translate($run->message) ?: __('Proses sedang berjalan.') }}</td></tr>@empty<tr><td colspan="4"><div class="empty-state">{{ __('Belum ada proses yang tercatat.') }}</div></td></tr>@endforelse
    </tbody></table></div>@if($runs->hasPages())<div class="card-footer">{{ $runs->links() }}</div>@endif</section>
@endsection
