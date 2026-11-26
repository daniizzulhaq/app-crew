@extends('layouts.app')

@section('title', 'Activity Log')

@section('content')
    @include('layouts.partials.page-header', ['title' => 'Activity Log', 'breadcrumbs' => ['System' => null, 'Activity Log' => null]])

    @php
        $eventBadge = ['created' => 'success', 'updated' => 'primary', 'deleted' => 'danger'];
    @endphp

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">{{ __('User') }}</label>
                    <select name="user_id" class="form-select form-select-sm">
                        <option value="">{{ __('Semua user') }}</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">{{ __('Modul') }}</label>
                    <select name="module" class="form-select form-select-sm">
                        <option value="">{{ __('Semua modul') }}</option>
                        @foreach ($modules as $key => $label)
                            <option value="{{ $key }}" @selected(request('module') === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-4 col-md-2">
                    <label class="form-label small mb-1">{{ __('Aksi') }}</label>
                    <select name="event" class="form-select form-select-sm">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($events as $key => $label)
                            <option value="{{ $key }}" @selected(request('event') === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-4 col-md-2">
                    <label class="form-label small mb-1">{{ __('Dari tanggal') }}</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm @error('date_from') is-invalid @enderror">
                </div>
                <div class="col-4 col-md-2">
                    <label class="form-label small mb-1">{{ __('Sampai tanggal') }}</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm @error('date_to') is-invalid @enderror">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filter') }}</button>
                    @if (request()->hasAny(['user_id', 'module', 'event', 'date_from', 'date_to']))
                        <a href="{{ route('system.activity-logs.index') }}" class="btn btn-sm btn-light">{{ __('Reset') }}</a>
                    @endif
                    @error('date_to') <span class="text-danger small align-self-center">{{ $message }}</span> @enderror
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                <tr>
                    <th>{{ __('Waktu') }}</th>
                    <th>{{ __('User') }}</th>
                    <th>{{ __('Modul') }}</th>
                    <th>{{ __('Aksi') }}</th>
                    <th>{{ __('Keterangan') }}</th>
                    <th class="text-end"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="text-nowrap small">
                            {{ $log->created_at->translatedFormat('d M Y') }}
                            <div class="text-muted">{{ $log->created_at->format('H:i:s') }}</div>
                        </td>
                        <td>{{ $log->causer?->name ?? __('Sistem') }}</td>
                        <td>{{ $modules[$log->log_name] ?? ucfirst((string) $log->log_name) }}</td>
                        <td>
                            @if ($log->event)
                                <span class="badge text-bg-{{ $eventBadge[$log->event] ?? 'secondary' }}">{{ $events[$log->event] ?? $log->event }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="text-capitalize">{{ __($log->description) }}</span>
                            @if ($log->subject_type)
                                <div class="text-muted small">
                                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                    @if ($log->subject && isset($log->subject->name))
                                        · {{ $log->subject->name }}
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('system.activity-logs.show', $log) }}" class="btn btn-sm btn-light">{{ __('Detail') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-clock-history"></i>{{ __('Belum ada aktivitas yang tercatat.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="card-footer bg-white">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
