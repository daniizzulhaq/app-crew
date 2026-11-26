{{--
    Field form generik (Bootstrap 5).
    @include('partials.field', [
        'name' => 'code', 'label' => 'Kode', 'type' => 'text|number|email|date|datetime-local|select|textarea|checkbox|file|password',
        'value' => $model->code, 'options' => [key => label], 'required' => true, 'col' => 'col-md-6',
        'help' => '...', 'placeholder' => '...', 'step' => '0.01', 'empty' => '— Pilih —', 'accept' => '.pdf', 'disabled' => false,
    ])
--}}
@php
    $type = $type ?? 'text';
    $col = $col ?? 'col-md-6';
    $required = $required ?? false;
    $dot = str_replace(['[', ']'], ['.', ''], $name);
    $id = $id ?? 'f_'.str_replace(['[', ']', '.'], '_', $name);
    $raw = $value ?? null;
    if ($raw instanceof \Carbon\CarbonInterface) {
        $raw = $type === 'datetime-local' ? $raw->format('Y-m-d\TH:i') : $raw->format('Y-m-d');
    }
    $current = old($dot, $raw);
    $invalid = $errors->has($dot) ? 'is-invalid' : '';
    $disabled = $disabled ?? false;
@endphp

<div class="{{ $col }}">
    @if ($type === 'checkbox')
        <div class="form-check form-switch mt-md-4 pt-md-2">
            <input type="hidden" name="{{ $name }}" value="0">
            <input class="form-check-input {{ $invalid }}" type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="1"
                   @checked((bool) $current) @disabled($disabled)>
            <label class="form-check-label" for="{{ $id }}">{{ __($label) }}</label>
        </div>
    @else
        <label for="{{ $id }}" class="form-label">{{ __($label) }} @if ($required)<span class="req">*</span>@endif</label>

        @if ($type === 'select')
            <select id="{{ $id }}" name="{{ $name }}" class="form-select {{ $invalid }}" @required($required) @disabled($disabled)>
                <option value="">{{ __($empty ?? '— Pilih —') }}</option>
                @foreach ($options ?? [] as $key => $text)
                    <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ \App\Support\Options::translateValue($text) }}</option>
                @endforeach
            </select>
        @elseif ($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows ?? 3 }}" class="form-control {{ $invalid }}"
                      placeholder="{{ __($placeholder ?? '') }}" @required($required) @disabled($disabled)>{{ $current }}</textarea>
        @elseif ($type === 'file')
            <input id="{{ $id }}" type="file" name="{{ $name }}" class="form-control {{ $invalid }}" accept="{{ $accept ?? '.pdf,.jpg,.jpeg,.png' }}" @disabled($disabled)>
            @if (! empty($fileUrl))
                <div class="form-text"><a href="{{ $fileUrl }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> {{ __('Lihat file saat ini') }}</a> {{ __('· upload baru untuk mengganti') }}</div>
            @endif
        @else
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $current }}"
                   class="form-control {{ $invalid }}" placeholder="{{ __($placeholder ?? '') }}"
                   @isset($step) step="{{ $step }}" @endisset
                   @isset($min) min="{{ $min }}" @endisset
                   @required($required) @disabled($disabled)>
        @endif
    @endif

    @error($dot) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    @if (! empty($help)) <div class="form-text">{{ __($help) }}</div> @endif
</div>
