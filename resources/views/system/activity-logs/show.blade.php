@extends('layouts.app')

@section('title', __('Detail Aktivitas'))

@section('page-actions')
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('system.activity-logs.index') }}" class="btn btn-light btn-sm">
        <i class="bi bi-arrow-left me-1"></i>{{ __('Kembali') }}
    </a>
@endsection

@section('content')
    @include('layouts.partials.page-header', [
        'title' => __('Detail Aktivitas #').$log->id,
        'breadcrumbs' => ['System' => null, 'Activity Log' => route('system.activity-logs.index'), 'Detail' => null],
    ])

    @php
        $changes = $log->attribute_changes ?? collect();
        $new = (array) ($changes['attributes'] ?? []);
        $old = (array) ($changes['old'] ?? []);
        $fields = array_unique(array_merge(array_keys($old), array_keys($new)));
        $props = $log->properties ?? collect();
        $fmt = fn ($v) => is_null($v) ? '—' : (is_bool($v) ? ($v ? __('Ya') : __('Tidak')) : (is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : \App\Support\Options::translateValue($v)));
    @endphp

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">{{ __('Informasi') }}</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted fw-normal">{{ __('Waktu') }}</dt>
                        <dd class="col-7">{{ $log->created_at->translatedFormat('d M Y H:i:s') }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('User') }}</dt>
                        <dd class="col-7">{{ $log->causer?->name ?? __('Sistem') }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Modul') }}</dt>
                        <dd class="col-7">{{ $modules[$log->log_name] ?? ucfirst((string) $log->log_name) }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Aksi') }}</dt>
                        <dd class="col-7 text-capitalize">{{ __($log->description) }}</dd>
                        <dt class="col-5 text-muted fw-normal">{{ __('Data') }}</dt>
                        <dd class="col-7 mb-0">
                            {{ $log->subject_type ? __(class_basename($log->subject_type)).' #'.$log->subject_id : '—' }}
                            @if ($log->subject && isset($log->subject->name))
                                <div class="text-muted">{{ $log->subject->name }}</div>
                            @elseif ($log->subject_type && ! $log->subject)
                                <div class="text-muted">{{ __('(data sudah dihapus)') }}</div>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Perubahan Data') }}</div>
                @if ($fields)
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                            <tr>
                                <th>{{ __('Field') }}</th>
                                <th>{{ __('Sebelum') }}</th>
                                <th>{{ __('Sesudah') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($fields as $field)
                                <tr>
                                    <td class="fw-medium">{{ __($field) }}</td>
                                    <td>@if (array_key_exists($field, $old))<span class="diff-old px-1 rounded">{{ $fmt($old[$field]) }}</span>@else — @endif</td>
                                    <td>@if (array_key_exists($field, $new))<span class="diff-new px-1 rounded">{{ $fmt($new[$field]) }}</span>@else — @endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($props->isNotEmpty())
                    <div class="card-body {{ $fields ? 'border-top' : '' }}">
                        @foreach ($props as $key => $value)
                            <div class="mb-3">
                                <div class="small text-muted text-capitalize mb-1">{{ __(str_replace('_', ' ', $key)) }}</div>
                                @if (is_array($value))
                                    @forelse ($value as $item)
                                        <code class="me-1 {{ $key === 'dihapus' ? 'text-danger' : '' }}">{{ is_array($item) ? json_encode($item) : $item }}</code>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                @else
                                    {{ $value }}
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if (! $fields && $props->isEmpty())
                    <div class="empty-state">{{ __('Tidak ada detail perubahan.') }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
