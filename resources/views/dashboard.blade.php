@extends('layouts.app')

@php
    $o = \App\Support\Options::class;
    $user = auth()->user();
    $hour = (int) now()->format('G');
    $greeting = $hour < 11 ? __('Selamat pagi') : ($hour < 15 ? __('Selamat siang') : ($hour < 18 ? __('Selamat sore') : __('Selamat malam')));

    // Daftar pekerjaan yang perlu ditindaklanjuti (hanya yang boleh diakses user)
    $todos = collect();
    if (isset($pendingAssignments)) {
        $todos->push(['count' => $pendingAssignments->count(), 'title' => __('Penempatan menunggu persetujuan'), 'sub' => __(':n siap sign on', ['n' => $readyToSignOn]),
            'icon' => 'bi-person-check', 'url' => route('services.assignments.index', ['status' => 'proposed']), 'level' => 'warn']);
    }
    if (isset($expiry)) {
        $todos->push(['count' => $expiry['expired'], 'title' => __('Dokumen & sertifikat kedaluwarsa'), 'sub' => __(':n lagi akan kedaluwarsa', ['n' => $expiry['critical'] + $expiry['warning']]),
            'icon' => 'bi-file-earmark-x', 'url' => route('crew.expiry.index'), 'level' => 'urgent']);
    }
    if (isset($endingContracts)) {
        $noRelief = $endingContracts->filter(fn ($a) => $a->reliefs->whereIn('status', ['proposed', 'approved'])->isEmpty())->count();
        $todos->push(['count' => $endingContracts->count(), 'title' => __('Kontrak berakhir dalam 30 hari'), 'sub' => __(':n belum ada pengganti', ['n' => $noRelief]),
            'icon' => 'bi-calendar-x', 'url' => route('services.crew-change.index', ['days' => 30]), 'level' => $noRelief ? 'warn' : 'normal']);
    }
    if (isset($vacantTotal)) {
        $todos->push(['count' => $vacantTotal, 'title' => __('Posisi kosong di kapal'), 'sub' => __('di :n kapal', ['n' => $vacancies->count()]),
            'icon' => 'bi-person-dash', 'url' => route('vessels.crew.index'), 'level' => 'urgent']);
    }
    if (isset($unbookedTravel)) {
        $soon = $unbookedTravel->filter(fn ($t) => $t->travel_date->lte(today()->addDays(3)))->count();
        $todos->push(['count' => $unbookedTravel->count(), 'title' => __('Travel belum dipesan'), 'sub' => __(':n berangkat ≤ 3 hari', ['n' => $soon]),
            'icon' => 'bi-airplane', 'url' => route('travel.requests.index', ['status' => 'submitted']), 'level' => $soon ? 'urgent' : 'normal']);
    }
    if (isset($pendingPayrolls)) {
        $todos->push(['count' => $pendingPayrolls->count(), 'title' => __('Payroll belum selesai'), 'sub' => __('menunggu approval atau pembayaran'),
            'icon' => 'bi-cash-stack', 'url' => route('payroll.payrolls.index'), 'level' => 'normal']);
    }
    $todos = $todos->sortByDesc(fn ($t) => $t['count'] > 0 ? ['urgent' => 3, 'warn' => 2, 'normal' => 1][$t['level']] : 0)->values();
    $openTodos = $todos->where('count', '>', 0)->count();

    $statusColors = ['onboard' => '#002b65', 'standby' => '#0086c9', 'leave' => '#ffbd16', 'inactive' => '#ced9e5', 'blacklisted' => '#e6002b'];
@endphp



@section('title', __('Dashboard'))

@section('content')
<div class="pulse-dashboard">
    <div class="pulse-breadcrumb"><span class="pulse-brand-dot"></span>{{ __('CREW OPERATIONS') }}<span>/</span>{{ __('Ringkasan') }}</div>

    <header class="pulse-welcome">
        <div>
            <p class="pulse-greeting">{{ $greeting }}, {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }} <span aria-hidden="true">✳</span></p>
            <h1>{{ __('Semua crew.') }} <span>{{ __('Satu kendali.') }}</span></h1>
            <p class="pulse-description">{{ __('Ruang untuk tim Anda bergerak lebih jauh. Mulai dari sini.') }}</p>
        </div>
        <div class="pulse-header-actions">
            <span class="pulse-date"><i class="bi bi-calendar3"></i>{{ now()->translatedFormat('d M Y') }}</span>
            @can('crews.create')
                <a href="{{ route('crew.crews.create') }}" class="pulse-button"><i class="bi bi-plus-lg"></i>{{ __('Tambah Crew') }}</a>
            @elsecan('fleet.view')
                <a href="{{ route('fleet.index') }}" class="pulse-button"><i class="bi bi-arrow-up-right"></i>{{ __('Lihat Armada') }}</a>
            @endcan
        </div>
    </header>

    <div class="pulse-section-line"><h2>{{ __('Sekilas operasional') }}</h2><span><span class="pulse-status-dot"></span>{{ __('Data saat halaman dibuka') }}</span></div>
    <section class="pulse-metrics" aria-label="{{ __('Ringkasan operasional') }}">
        <article class="pulse-metric pulse-metric-featured">
            <div class="pulse-metric-label">{{ __('Total Crew') }}<i class="bi bi-people"></i></div>
            <div class="pulse-number">{{ number_format($crewTotal) }}<span>{{ __('personel') }}</span></div>
            <div class="pulse-metric-bottom"><span>{{ __('Satu tim. Banyak kemungkinan.') }}</span>@can('crews.view')<a href="{{ route('crew.crews.index') }}" aria-label="{{ __('Lihat semua crew') }}"><i class="bi bi-arrow-up-right"></i></a>@endcan</div>
        </article>
        @foreach (['onboard' => ['Crew Onboard', 'bi-person-badge', __('Sedang bertugas di kapal')], 'standby' => [__('Crew Standby'), 'bi-person-check', __('Menunggu penempatan')]] as $st => [$label, $icon, $description])
            @php $count = $crewByStatus[$st] ?? 0; $percentage = $crewTotal ? round($count / $crewTotal * 100) : 0; @endphp
            <article class="pulse-metric">
                <div class="pulse-metric-label">{{ __($label) }}<i class="bi {{ $icon }}"></i></div>
                <div class="pulse-number">{{ number_format($count) }}<span>{{ __('personel') }}</span></div>
                <div class="pulse-metric-bottom"><span>{{ $percentage }}% {{ __('dari seluruh crew') }}</span>@can('crews.view')<a href="{{ route('crew.crews.index', ['status' => $st]) }}" aria-label="{{ __($label) }}"><i class="bi bi-arrow-up-right"></i></a>@endcan</div>
                <div class="pulse-meter" aria-hidden="true"><span style="width:{{ $percentage }}%;background:{{ $statusColors[$st] }}"></span></div>
            </article>
        @endforeach
        <article class="pulse-metric pulse-metric-gold">
            <div class="pulse-metric-label">{{ isset($vesselTotal) ? __('Armada Aktif') : __('Crew Cuti') }}<i class="bi {{ isset($vesselTotal) ? 'bi-water' : 'bi-calendar-heart' }}"></i></div>
            <div class="pulse-number">{{ number_format($vesselTotal ?? ($crewByStatus['leave'] ?? 0)) }}<span>{{ isset($vesselTotal) ? __('kapal') : __('personel') }}</span></div>
            <div class="pulse-metric-bottom"><span>{{ isset($vesselTotal) ? __('Terhubung dalam satu ruang kerja') : __('Sedang dalam masa cuti') }}</span>@isset($vesselTotal)<a href="{{ route($user->can('vessels.view') ? 'vessels.vessels.index' : 'vessels.crew.index') }}" aria-label="{{ __('Lihat armada aktif') }}"><i class="bi bi-arrow-up-right"></i></a>@endisset</div>
        </article>
    </section>

    <div class="pulse-bento">
        <section class="pulse-panel pulse-crew-chart">
            <div class="pulse-panel-head"><div><h2>{{ __('Tim Anda, dalam angka.') }}</h2><p>{{ __('Distribusi crew berdasarkan status saat ini.') }}</p></div><span class="pulse-tag">{{ __('Komposisi Crew') }}</span></div>
            <div class="pulse-chart-summary"><strong>{{ $crewTotal ? round(($crewByStatus['onboard'] ?? 0) / $crewTotal * 100) : 0 }}<span>%</span></strong><span>{{ __('crew sedang onboard') }}<small>{{ __('Kesiapan tim dimulai dari informasi yang jelas.') }}</small></span></div>
            @php $maximum = max(1, $crewByStatus->max() ?? 0); @endphp
            <div class="pulse-bars" role="img" aria-label="{{ __('Komposisi status crew') }}: @foreach($statusColors as $st => $color){{ $o::label('crew_status', $st) }} {{ $crewByStatus[$st] ?? 0 }}; @endforeach">
                @foreach ($statusColors as $st => $color)
                    @php $count = $crewByStatus[$st] ?? 0; @endphp
                    <div class="pulse-bar-column"><div class="pulse-bar-track"><div class="pulse-bar" style="--bar-height:{{ $count / $maximum * 100 }}%;--bar-color:{{ $color }}"><span>{{ $count }}</span></div></div><span class="pulse-bar-label">{{ $o::label('crew_status', $st) }}</span></div>
                @endforeach
            </div>
            <div class="pulse-chart-foot"><span><i class="bi bi-people"></i>{{ __('Setiap personel punya peran.') }}</span>@can('crews.view')<a href="{{ route('crew.crews.index') }}">{{ __('Jelajahi crew') }}<i class="bi bi-arrow-up-right"></i></a>@endcan</div>
        </section>

        <section class="pulse-focus">
            <div class="pulse-focus-top"><span><i class="bi bi-crosshair"></i>{{ __('FOKUS HARI INI') }}</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></div>
            <div class="pulse-orbit" aria-hidden="true"><span></span><span></span><i class="bi bi-compass"></i></div>
            <div class="pulse-focus-copy"><div class="pulse-focus-number">{{ str_pad((string) $openTodos, 2, '0', STR_PAD_LEFT) }}<span>{{ __('area perlu') }}<br>{{ __('perhatian Anda') }}</span></div><h2>{{ $openTodos ? __('Langkah kecil. Dampak besar.') : __('Semua terkendali.') }}</h2><p>{{ $openTodos ? __('Selesaikan yang penting, jaga setiap pelayaran tetap berjalan.') : __('Tidak ada prioritas terbuka. Tim Anda siap melangkah.') }}</p></div>
            <a href="#pulsePriorities" class="pulse-focus-link">{{ __('Tinjau prioritas') }}<span><i class="bi bi-arrow-right"></i></span></a>
        </section>
    </div>

    @php
        $shortcuts = collect([
            ['permission' => 'assignments.create', 'route' => 'services.assignments.create', 'icon' => 'bi-arrow-left-right', 'label' => __('Buat Penempatan'), 'desc' => __('Tempatkan crew ke kapal')],
            ['permission' => 'eligible-search.view', 'route' => 'crew.eligible.index', 'icon' => 'bi-person-check', 'label' => __('Cari Crew Layak'), 'desc' => __('Periksa kelayakan personel')],
            ['permission' => 'expiry.view', 'route' => 'crew.expiry.index', 'icon' => 'bi-file-earmark-check', 'label' => __('Pantau Dokumen'), 'desc' => __('Cek dokumen & sertifikat')],
            ['permission' => 'fleet.view', 'route' => 'fleet.index', 'icon' => 'bi-water', 'label' => __('Lihat Armada'), 'desc' => __('Pantau kesiapan setiap kapal')],
        ])->filter(fn ($s) => $user->can($s['permission']));
    @endphp
    @if ($shortcuts->isNotEmpty())
        <nav class="pulse-shortcuts" aria-label="{{ __('Akses Cepat') }}">
            @foreach ($shortcuts as $shortcut)
                <a href="{{ route($shortcut['route']) }}"><span class="pulse-shortcut-icon"><i class="bi {{ $shortcut['icon'] }}"></i></span><span><strong>{{ __($shortcut['label']) }}</strong><small>{{ __($shortcut['desc']) }}</small></span><i class="bi bi-arrow-up-right"></i></a>
            @endforeach
        </nav>
    @endif

    <div class="pulse-bottom-grid {{ isset($fleetSnapshot) ? '' : 'pulse-single' }}">
        @isset($fleetSnapshot)
            <section class="pulse-panel pulse-fleet">
                <div class="pulse-panel-head"><div><h2>{{ __('Armada, siap bergerak.') }}</h2><p>{{ __('Kebutuhan personel di setiap kapal aktif.') }}</p></div><a class="pulse-text-link" href="{{ route($user->can('vessel-crew.view') ? 'vessels.crew.index' : 'vessels.vessels.index') }}">{{ __('Lihat semua') }}<i class="bi bi-arrow-up-right"></i></a></div>
                <div class="table-responsive"><table class="pulse-fleet-table"><thead><tr><th>{{ __('Kapal') }}</th><th>{{ __('Onboard') }}</th><th>{{ __('Kesiapan') }}</th><th><span class="visually-hidden">{{ __('Lihat detail') }}</span></th></tr></thead><tbody>
                    @forelse ($fleetSnapshot->take(5) as $snapshot)
                        @php
                            $vessel = $snapshot['vessel'];
                            $filled = $snapshot['required'] ? round(max(0, $snapshot['required'] - $snapshot['vacant']) / $snapshot['required'] * 100) : 0;
                            $url = route($user->can('vessel-crew.view') ? 'vessels.crew.show' : 'vessels.vessels.show', $vessel);
                        @endphp
                        <tr><td><a href="{{ $url }}" class="pulse-vessel-name"><span class="pulse-vessel-icon"><i class="bi bi-water"></i></span><span>{{ $vessel->name }}<small>{{ $snapshot['required'] ? __(':n personel dibutuhkan', ['n' => $snapshot['required']]) : __('Manning belum diatur') }}</small></span></a></td><td><strong>{{ $snapshot['onboard'] }}</strong><span class="pulse-cell-muted">{{ __('crew') }}</span></td><td><div class="pulse-readiness"><span>{{ $snapshot['required'] ? $filled.'%' : '—' }}</span><div class="pulse-meter"><span style="width:{{ $filled }}%"></span></div></div><small class="{{ $snapshot['vacant'] ? 'pulse-vacancy' : 'pulse-cell-muted' }}">{{ $snapshot['vacant'] ? __(':n posisi kosong', ['n' => $snapshot['vacant']]) : ($snapshot['required'] ? __('Kebutuhan terpenuhi') : __('Belum ada target')) }}</small></td><td><a href="{{ $url }}" class="pulse-row-link" aria-label="{{ __('Lihat detail') }} {{ $vessel->name }}"><i class="bi bi-arrow-up-right"></i></a></td></tr>
                    @empty
                        <tr><td colspan="4" class="pulse-table-empty"><i class="bi bi-water"></i>{{ __('Belum ada kapal aktif.') }}</td></tr>
                    @endforelse
                </tbody></table></div>
            </section>
        @endisset

        <section class="pulse-panel pulse-priorities" id="pulsePriorities" tabindex="-1">
            <div class="pulse-panel-head"><div><h2>{{ __('Perlu perhatian') }}<span class="pulse-count">{{ $openTodos }}</span></h2><p>{{ __('Prioritas Anda, diurutkan berdasarkan urgensi.') }}</p></div></div>
            <div class="pulse-priority-filters" role="group" aria-label="{{ __('Filter prioritas') }}"><button type="button" class="is-active" data-priority-filter="all" aria-pressed="true">{{ __('Semua') }}</button><button type="button" data-priority-filter="open" aria-pressed="false">{{ __('Belum selesai') }}<span>{{ $openTodos }}</span></button></div>
            <ul class="pulse-task-list">
                @forelse ($todos as $todo)
                    <li data-priority-open="{{ $todo['count'] ? '1' : '0' }}"><a href="{{ $todo['url'] }}"><span class="pulse-task-icon {{ $todo['count'] ? 'is-'.$todo['level'] : 'is-done' }}"><i class="bi {{ $todo['count'] ? $todo['icon'] : 'bi-check2' }}"></i></span><span class="pulse-task-copy"><strong>{{ $todo['title'] }}</strong><small>{{ $todo['count'] ? $todo['sub'] : __('Tidak ada, sudah beres.') }}</small></span><span class="pulse-task-count">{{ $todo['count'] }}</span><i class="bi bi-chevron-right"></i></a></li>
                @empty
                    <li class="pulse-tasks-empty"><i class="bi bi-check2-circle"></i>{{ __('Semua pekerjaan sudah beres.') }}</li>
                @endforelse
            </ul>
            <p class="pulse-tasks-empty" data-priorities-empty hidden><i class="bi bi-check2-circle"></i>{{ __('Semua pekerjaan sudah beres.') }}</p>
        </section>
    </div>

    <details class="pulse-details">
        <summary><span><i class="bi bi-layers"></i>{{ __('Detail operasional') }}<small>{{ __('Kontrak, dokumen, perjalanan, dan aktivitas lainnya') }}</small></span><i class="bi bi-plus-lg"></i></summary>
    <div class="row g-3 operational-details">
        @isset($endingContracts)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between">
                        <span>{{ __('Kontrak berakhir dalam 30 hari') }}</span>
                        <a href="{{ route('services.crew-change.index', ['days' => 30]) }}" class="small fw-semibold text-decoration-none">{{ __('Lihat semua') }}</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($endingContracts->take(6) as $a)
                            <li class="list-group-item list-row">
                                <span class="min-w-0">
                                    <a href="{{ route('services.assignments.show', $a) }}" class="fw-semibold text-decoration-none">{{ $a->crew->full_name }}</a>
                                    <span class="meta d-block">{{ $a->rank->code }} {{ __('di') }} {{ $a->vessel->name }}
                                        @if ($a->reliefs->whereIn('status', ['proposed', 'approved'])->isNotEmpty())<span class="badge badge-success ms-1">{{ __('pengganti siap') }}</span>@endif</span>
                                </span>
                                {{ expiry_badge($a->end_date) }}
                            </li>
                        @empty
                            <li class="list-group-item"><div class="empty-state py-3">{{ __('Tidak ada kontrak yang berakhir dalam 30 hari.') }}</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset

        @isset($expiry)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between">
                        <span>{{ __('Dokumen & sertifikat perlu diperbarui') }}</span>
                        <a href="{{ route('crew.expiry.index') }}" class="small fw-semibold text-decoration-none">{{ __('Lihat semua') }}</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($expiry['items']->take(6) as $r)
                            <li class="list-group-item list-row">
                                <span class="min-w-0">
                                    <a href="{{ route('crew.crews.show', $r['crew']) }}" class="fw-semibold text-decoration-none">{{ $r['crew']->full_name }}</a>
                                    <span class="meta d-block">{{ $r['name'] }}</span>
                                </span>
                                {{ expiry_badge($r['expiry_date']) }}
                            </li>
                        @empty
                            <li class="list-group-item"><div class="empty-state py-3">{{ __('Semua dokumen masih berlaku.') }}</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset

        @isset($pendingAssignments)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between">
                        <span>{{ __('Penempatan menunggu approval') }}</span>
                        <a href="{{ route('services.assignments.index', ['status' => 'proposed']) }}" class="small fw-semibold text-decoration-none">{{ __('Lihat semua') }}</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($pendingAssignments->take(6) as $a)
                            <li class="list-group-item list-row">
                                <span class="min-w-0">
                                    <a href="{{ route('services.assignments.show', $a) }}" class="fw-semibold text-decoration-none">{{ $a->crew->full_name }}</a>
                                    <span class="meta d-block">{{ $a->rank->code }} {{ __('di') }} {{ $a->vessel->name }}</span>
                                </span>
                                <span class="meta text-nowrap">{{ __('join') }} {{ fdate($a->planned_sign_on) }}</span>
                            </li>
                        @empty
                            <li class="list-group-item"><div class="empty-state py-3">{{ __('Tidak ada penempatan yang menunggu approval.') }}</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset

        @isset($vacancies)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between">
                        <span>{{ __('Posisi kosong di kapal') }}</span>
                        <a href="{{ route('vessels.crew.index') }}" class="small fw-semibold text-decoration-none">{{ __('Lihat semua') }}</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($vacancies->take(6) as $v)
                            <li class="list-group-item list-row">
                                <a href="{{ route('vessels.crew.show', $v['vessel']) }}" class="fw-semibold text-decoration-none">{{ $v['vessel']->name }}</a>
                                <span class="d-flex flex-wrap gap-1 justify-content-end">
                                    @foreach ($v['rows'] as $r)<span class="badge badge-danger">{{ $r['rank']->code }}{{ $r['vacant'] > 1 ? ' ×'.$r['vacant'] : '' }}</span>@endforeach
                                </span>
                            </li>
                        @empty
                            <li class="list-group-item"><div class="empty-state py-3">{{ __('Semua kapal terisi sesuai manning scale.') }}</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset

        @isset($unbookedTravel)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between">
                        <span>{{ __('Travel belum dipesan') }}</span>
                        <a href="{{ route('travel.requests.index', ['status' => 'submitted']) }}" class="small fw-semibold text-decoration-none">{{ __('Lihat semua') }}</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($unbookedTravel->take(6) as $tr)
                            <li class="list-group-item list-row">
                                <span class="min-w-0">
                                    <a href="{{ route('travel.requests.show', $tr) }}" class="fw-semibold text-decoration-none">{{ $tr->crew->full_name }}</a>
                                    <span class="meta d-block">{{ $tr->origin }} – {{ $tr->destination }}</span>
                                </span>
                                <span class="{{ $tr->travel_date->lte(today()->addDays(3)) ? 'badge badge-danger' : 'meta' }}">{{ fdate($tr->travel_date) }}</span>
                            </li>
                        @empty
                            <li class="list-group-item"><div class="empty-state py-3">{{ __('Semua travel sudah dipesan.') }}</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset

        @isset($pendingPayrolls)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">{{ __('Payroll belum selesai') }}</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($pendingPayrolls as $p)
                            <li class="list-group-item list-row">
                                <span>
                                    <a href="{{ route('payroll.payrolls.show', $p) }}" class="fw-semibold text-decoration-none">{{ $p->label }}</a>
                                    <span class="meta d-block">{{ $p->items_count }} {{ __('crew ·') }} {{ $p->status === 'draft' ? __('menunggu approval') : __('menunggu pembayaran') }}</span>
                                </span>
                                {{ badge('payroll_status', $p->status) }}
                            </li>
                        @empty
                            <li class="list-group-item"><div class="empty-state py-3">{{ __('Semua payroll sudah dibayar.') }}</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset

        @isset($recentActivities)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between">
                        <span>{{ __('Aktivitas terbaru') }}</span>
                        <a href="{{ route('system.activity-logs.index') }}" class="small fw-semibold text-decoration-none">{{ __('Lihat semua') }}</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($recentActivities as $log)
                            <li class="list-group-item list-row">
                                <span class="min-w-0"><strong>{{ $log->causer?->name ?? __('Sistem') }}</strong> {{ __($log->description) }}
                                    <span class="meta">{{ class_basename((string) $log->subject_type) }}</span></span>
                                <span class="meta text-nowrap">{{ $log->created_at->diffForHumans() }}</span>
                            </li>
                        @empty
                            <li class="list-group-item"><div class="empty-state py-3">{{ __('Belum ada aktivitas.') }}</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset
    </div>
    </details>
</div>
@endsection
