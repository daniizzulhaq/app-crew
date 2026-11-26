@extends('layouts.app')

@section('title', $title)

@section('page-actions')
    @can("$module.create")
        <a href="{{ route("$route.create") }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Tambah') }} {{ __($singular) }}</a>
    @endcan
@endsection

@section('content')
    @include('layouts.partials.page-header', ['title' => $title, 'breadcrumbs' => ['Directories' => null, $title => null]])

    <div class="card">
        <form method="GET" class="filter-bar">
            <div class="row g-2">
                <div class="col-md-4">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Cari…') }}">
                </div>
                @foreach ($filters as $name => [$placeholder, $opts])
                    <div class="col-6 col-md-3">
                        <select name="{{ $name }}" class="form-select form-select-sm">
                            <option value="">{{ __($placeholder) }}</option>
                            @foreach ($opts as $k => $v)
                                <option value="{{ $k }}" @selected((string) request($name) === (string) $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="col-auto d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filter') }}</button>
                    @if (request()->query())
                        <a href="{{ route("$route.index") }}" class="btn btn-sm btn-light">{{ __('Reset') }}</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                <tr>
                    @foreach ($columns as $c)
                        <th class="{{ $c['class'] ?? '' }}">{{ __($c['label']) }}</th>
                    @endforeach
                    <th class="text-end">{{ __('Aksi') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr>
                        @foreach ($columns as $c)
                            @php $val = is_callable($c['value']) ? ($c['value'])($item) : data_get($item, $c['value']); @endphp
                            <td class="{{ $c['class'] ?? '' }}">
                                @if (! empty($c['html'])) {!! $val !!} @else {{ \App\Support\Options::translateValue($val ?? '—') }} @endif
                            </td>
                        @endforeach
                        <td class="text-end text-nowrap">
                            @can("$module.edit")
                                <a href="{{ route("$route.edit", $item->id) }}" class="btn btn-sm btn-light" title="{{ __('Ubah') }}"><i class="bi bi-pencil"></i></a>
                            @endcan
                            @can("$module.delete")
                                <form method="POST" action="{{ route("$route.destroy", $item->id) }}" class="d-inline" data-confirm="{{ __('Hapus data ini?') }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger" title="{{ __('Hapus') }}"><i class="bi bi-trash"></i></button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 1 }}"><div class="empty-state"><i class="bi bi-inbox"></i>{{ __('Belum ada data.') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="card-footer bg-white">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
