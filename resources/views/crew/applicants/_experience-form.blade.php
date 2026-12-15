@php
    $experienceRows = old('experience_entries', $applicant->experience_entries ?? []);
    $experienceRows = is_array($experienceRows) ? $experienceRows : [];
    $experienceColumns = \App\Support\ApplicantExperience::COLUMNS;
@endphp
<div class="col-12" id="applicant-experience">
    <div class="border rounded p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h2 class="h6 mb-0">{{ __('applicant_experience.title') }}</h2>
            <a class="btn btn-sm btn-outline-success" href="{{ route('crew.applicants.experience.template') }}"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('applicant_experience.template') }}</a>
        </div>
        <p class="small text-muted">{{ __('applicant_experience.help') }}</p>
        <input type="hidden" name="experience_entries_present" value="1">
        <div class="d-flex flex-wrap gap-2 mb-1">
            <input type="file" id="experience-file" accept=".xlsx" class="form-control form-control-sm" style="max-width: 340px" aria-label="{{ __('applicant_experience.import') }}">
            <button type="button" class="btn btn-sm btn-outline-success" id="experience-import">{{ __('applicant_experience.import') }}</button>
        </div>
        <p class="small text-muted">{{ __('applicant_experience.import_help') }}</p>
        <div id="experience-message" class="alert small py-2" style="white-space: pre-line" role="status" aria-live="polite" hidden></div>
        @foreach ($errors->get('experience_entries') as $error)
            <div class="text-danger small mb-2">{{ $error }}</div>
        @endforeach
        <div class="table-responsive mb-2" style="contain: layout paint">
            <table class="table table-sm align-middle mb-0">
                <thead><tr>
                    @foreach ($experienceColumns as $key => $heading)
                        <th scope="col">{{ __('applicant_experience.'.$key) }}@if(in_array($key, ['vessel_name', 'rank', 'sign_on'])) <span class="text-danger">*</span>@endif</th>
                    @endforeach
                    <th scope="col"><span class="visually-hidden">{{ __('applicant_experience.remove') }}</span></th>
                </tr></thead>
                <tbody id="experience-rows">
                    @foreach ($experienceRows as $index => $entry)
                        <tr>
                            @foreach ($experienceColumns as $key => $heading)
                                <td style="min-width: {{ in_array($key, ['sign_on', 'sign_off']) ? '150' : '135' }}px">
                                    <input type="{{ in_array($key, ['sign_on', 'sign_off']) ? 'date' : 'text' }}" name="experience_entries[{{ $index }}][{{ $key }}]" data-field="{{ $key }}" value="{{ is_array($entry) ? ($entry[$key] ?? '') : '' }}" class="form-control form-control-sm @error('experience_entries.'.$index.'.'.$key) is-invalid @enderror" aria-label="{{ __('applicant_experience.'.$key) }}" @if(in_array($key, ['vessel_name', 'rank', 'sign_on'])) required @endif @if(!in_array($key, ['sign_on', 'sign_off'])) maxlength="{{ ['vessel_name' => 150, 'vessel_type' => 100, 'company' => 150, 'rank' => 100, 'gt_dwt' => 50][$key] }}" @endif>
                                    @error('experience_entries.'.$index.'.'.$key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </td>
                            @endforeach
                            <td><button type="button" class="btn btn-sm btn-light text-danger" data-remove-experience aria-label="{{ __('applicant_experience.remove') }}"><i class="bi bi-trash"></i></button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p id="experience-empty" class="small text-muted" @if(count($experienceRows)) hidden @endif>{{ __('applicant_experience.empty') }}</p>
        <button type="button" class="btn btn-sm btn-outline-primary" id="experience-add"><i class="bi bi-plus-lg me-1"></i>{{ __('applicant_experience.add') }}</button>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const container = document.getElementById('applicant-experience');
    const rows = document.getElementById('experience-rows');
    const file = document.getElementById('experience-file');
    const importButton = document.getElementById('experience-import');
    const message = document.getElementById('experience-message');
    const labels = @json(collect($experienceColumns)->mapWithKeys(fn ($heading, $key) => [$key => __('applicant_experience.'.$key)]));
    const texts = @json(__('applicant_experience'));
    let nextIndex = @json(count($experienceRows) ? max(array_map('intval', array_keys($experienceRows))) + 1 : 0);
    const maxRows = @json(\App\Support\ApplicantExperience::MAX_ROWS);
    function notice(text, error = false) {
        message.textContent = text;
        message.className = 'alert small py-2 ' + (error ? 'alert-danger' : 'alert-success');
        message.hidden = false;
    }
    function updateEmpty() {
        document.getElementById('experience-empty').hidden = rows.children.length > 0;
    }
    function addRow(entry = {}) {
        const row = document.createElement('tr');
        const index = nextIndex++;
        for (const [key, label] of Object.entries(labels)) {
            const td = document.createElement('td');
            const input = document.createElement('input');
            const isDate = ['sign_on', 'sign_off'].includes(key);
            td.style.minWidth = isDate ? '150px' : '135px';
            input.type = isDate ? 'date' : 'text';
            input.name = `experience_entries[${index}][${key}]`;
            input.dataset.field = key;
            input.value = entry[key] ?? '';
            input.className = 'form-control form-control-sm';
            input.setAttribute('aria-label', label);
            input.required = ['vessel_name', 'rank', 'sign_on'].includes(key);
            if (!isDate) input.maxLength = {vessel_name: 150, vessel_type: 100, company: 150, rank: 100, gt_dwt: 50}[key];
            td.append(input);
            row.append(td);
        }
        const td = document.createElement('td');
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm btn-light text-danger';
        remove.dataset.removeExperience = '';
        remove.setAttribute('aria-label', texts.remove);
        const icon = document.createElement('i');
        icon.className = 'bi bi-trash';
        remove.append(icon);
        td.append(remove);
        row.append(td);
        rows.append(row);
        updateEmpty();
        return row;
    }
    document.getElementById('experience-add').addEventListener('click', () => {
        if (rows.children.length >= maxRows) return notice(texts.limit, true);
        addRow().querySelector('input').focus();
    });
    // Ganti bahasa di tengah pengisian: susun ulang baris pengalaman dari draft
    container.closest('form')?.addEventListener('draft:restore', event => {
        const entries = {};
        event.detail.fields.forEach(({n, v}) => {
            const match = /^experience_entries\[(\d+)\]\[(\w+)\]$/.exec(n);
            if (match) (entries[match[1]] ??= {})[match[2]] = v;
        });
        rows.replaceChildren();
        Object.values(entries).slice(0, maxRows).forEach(entry => addRow(entry));
        updateEmpty();
    });
    rows.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-experience]');
        if (remove) { remove.closest('tr').remove(); updateEmpty(); }
    });
    importButton.addEventListener('click', async () => {
        if (!file.files[0]) return notice(texts.choose_file, true);
        const data = new FormData();
        data.append('experience_file', file.files[0]);
        importButton.disabled = true;
        importButton.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(@json(route('crew.applicants.experience.import')), {
                method: 'POST', body: data,
                headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': container.closest('form').querySelector('[name="_token"]').value},
            });
            const result = await response.json();
            if (!response.ok) {
                const errors = Object.values(result.errors ?? {}).flat();
                throw new Error(errors.length ? errors.join('\n') : texts.failed);
            }
            if (rows.children.length + result.entries.length > maxRows) throw new Error(texts.limit);
            result.entries.forEach(addRow);
            notice(texts.preview.replace(':count', result.entries.length));
            file.value = '';
        } catch (error) {
            notice(error instanceof SyntaxError || error instanceof TypeError ? texts.failed : error.message, true);
        } finally {
            importButton.disabled = false;
            importButton.removeAttribute('aria-busy');
        }
    });
})();
</script>
@endpush
