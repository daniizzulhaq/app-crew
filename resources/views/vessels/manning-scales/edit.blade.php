@extends('layouts.app')

@section('title', __('Manning Scale').' '.$vessel->name)

@section('content')
    @include('layouts.partials.page-header', [
        'title' => 'Manning Scale: '.$vessel->name,
        'breadcrumbs' => ['Vessels' => null, 'Manning Scale' => route('vessels.manning-scales.index'), $vessel->name => null],
    ])

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('vessels.manning-scales.update', $vessel) }}">
                @csrf @method('PUT')
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <span>{{ __('Jumlah kru per rank') }}</span>
                        <span class="text-muted small">{{ __('Total:') }} <strong id="manningTotal">{{ $current->sum() }}</strong> {{ __('orang') }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Rank') }}</th><th>{{ __('Departemen') }}</th><th style="width:140px">{{ __('Jumlah') }}</th></tr></thead>
                            <tbody>
                            @foreach ($ranks as $rank)
                                <tr>
                                    <td><span class="fw-medium">{{ $rank->code }}</span> <span class="text-muted small">{{ $rank->name }}</span></td>
                                    <td class="small">{{ $rank->department_label }}</td>
                                    <td>
                                        <input type="number" min="0" max="50" name="scales[{{ $rank->id }}]" value="{{ old("scales.$rank->id", $current[$rank->id] ?? '') }}"
                                               class="form-control form-control-sm manning-input @error("scales.$rank->id") is-invalid @enderror" placeholder="0">
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white d-flex gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
                        <a href="{{ route('vessels.vessels.show', $vessel) }}" class="btn btn-light">{{ __('Lihat Kapal') }}</a>
                    </div>
                </div>
            </form>
        </div>
        <div class="col-lg-4">
            @if ($others->isNotEmpty())
                <form method="POST" action="{{ route('vessels.manning-scales.update', $vessel) }}" data-confirm="{{ __('Manning scale saat ini akan diganti. Lanjutkan?') }}">
                    @csrf @method('PUT')
                    <div class="card">
                        <div class="card-header">{{ __('Salin dari Kapal Lain') }}</div>
                        <div class="card-body">
                            <select name="copy_from" class="form-select form-select-sm mb-2" required>
                                @foreach ($others as $id => $name)<option value="{{ $id }}">{{ \App\Support\Options::translateValue($name) }}</option>@endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-copy me-1"></i>{{ __('Salin Manning Scale') }}</button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('.manning-input').forEach(i => i.addEventListener('input', () => {
                let t = 0; document.querySelectorAll('.manning-input').forEach(x => t += parseInt(x.value || 0));
                document.getElementById('manningTotal').textContent = t;
            }));
        </script>
    @endpush
@endsection
