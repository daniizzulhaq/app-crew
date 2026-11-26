{{-- Form tambah PIC. Butuh: $vessel, $users, $roles --}}
<form method="POST" action="{{ route('fleet.pics.store', $vessel) }}" class="row g-2 mt-2 align-items-center">
    @csrf
    <div class="col-sm-5">
        <select name="user_id" class="form-select form-select-sm" required aria-label="{{ __('User') }}">
            <option value="">- {{ __('Pilih user') }} -</option>
            @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role_name }})</option>@endforeach
        </select>
    </div>
    <div class="col-sm-4">
        <select name="role" class="form-select form-select-sm" required aria-label="{{ __('Peran') }}">
            @foreach ($roles as $k => $label)<option value="{{ $k }}" @selected($k === 'crew_operator')>{{ __($label) }}</option>@endforeach
        </select>
    </div>
    <div class="col-sm-3 d-flex gap-2 align-items-center">
        <div class="form-check m-0" title="{{ __('PIC utama') }}">
            <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="prim-{{ $vessel->id }}">
            <label class="form-check-label small" for="prim-{{ $vessel->id }}"><i class="bi bi-star"></i></label>
        </div>
        <button class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-plus-lg"></i> {{ __('Tambah') }}</button>
    </div>
</form>
