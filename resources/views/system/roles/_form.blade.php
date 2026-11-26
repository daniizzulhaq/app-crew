@php
    use App\Support\PermissionRegistry;
    $checked = old('permissions', $granted);
    $nameLocked = $role->exists && $role->isProtected();
@endphp

<div class="card mb-4">
    <div class="card-header">{{ __('Informasi Role') }}</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="name" class="form-label">{{ __('Nama Role') }} <span class="req">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $role->name) }}"
                       class="form-control @error('name') is-invalid @enderror" required @readonly($nameLocked)>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if ($nameLocked)
                    <div class="form-text">{{ __('Nama role bawaan sistem tidak dapat diubah.') }}</div>
                @endif
            </div>
            <div class="col-md-8">
                <label for="description" class="form-label">{{ __('Deskripsi') }}</label>
                <input id="description" name="description" type="text" value="{{ old('description', $role->description) }}"
                       class="form-control @error('description') is-invalid @enderror">
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>{{ __('Hak Akses per Menu') }}</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-light" data-check-all="1">{{ __('Centang semua') }}</button>
            <button type="button" class="btn btn-sm btn-light" data-check-all="0">{{ __('Kosongkan') }}</button>
        </div>
    </div>
    @error('permissions.*') <div class="alert alert-danger m-3 mb-0 small">{{ $message }}</div> @enderror

    <div class="table-responsive">
        <table class="table table-sm perm-matrix">
            <thead>
            <tr>
                <th>{{ __('Menu') }}</th>
                @foreach ($actions as $action)
                    <th class="action-col">{{ __($actionLabel[$action] ?? ucfirst($action)) }}</th>
                @endforeach
                <th class="action-col">{{ __('Semua') }}</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($groups as $groupKey => $group)
                <tr class="group-row">
                    <td colspan="{{ count($actions) + 1 }}">{{ __($group['label']) }}</td>
                    <td class="action-col">
                        <input type="checkbox" class="form-check-input" data-check-group="{{ $groupKey }}"
                               aria-label="{{ __('Centang semua :value1', ['value1' => __($group['label'])]) }}">
                    </td>
                </tr>
                @foreach ($group['modules'] as $module => $label)
                    @php $available = PermissionRegistry::actionsFor($module); @endphp
                    <tr>
                        <td class="ps-4">{{ __($label) }}</td>
                        @foreach ($actions as $action)
                            <td class="action-col">
                                @if (in_array($action, $available))
                                    @php $perm = "$module.$action"; @endphp
                                    <input type="checkbox" class="form-check-input" name="permissions[]" value="{{ $perm }}"
                                           data-row="{{ $module }}" data-group="{{ $groupKey }}"
                                           aria-label="{{ __($label) }} - {{ $action }}"
                                           @checked(in_array($perm, $checked))>
                                @else
                                    <span class="text-muted">–</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="action-col">
                            <input type="checkbox" class="form-check-input" data-check-row="{{ $module }}" data-group="{{ $groupKey }}"
                                   aria-label="{{ __('Centang semua :value1', ['value1' => __($label)]) }}">
                        </td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Simpan') }}</button>
        <a href="{{ route('system.roles.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
    </div>
</div>
