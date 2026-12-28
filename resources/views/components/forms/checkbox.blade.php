@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => '1',
    'checked' => false,
    'help' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $checkboxId = $id ?? 'field-'.str_replace(['[', ']', '.'], '-', $name);
    $isChecked = session()->has('_old_input') ? (bool) old($name) : (bool) $checked;
    $hasError = $errors->has($name);
    $errorId = $checkboxId.'-error';
@endphp

<div class="mb-3">
    <label class="form-check" for="{{ $checkboxId }}">
        <input
            id="{{ $checkboxId }}"
            name="{{ $name }}"
            type="checkbox"
            value="{{ $value }}"
            @checked($isChecked)
            @required($required)
            @disabled($disabled)
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            {{ $attributes->class(['form-check-input', 'is-invalid' => $hasError]) }}
        >
        @if ($label)
            <span class="form-check-label {{ $required ? 'required' : '' }}">{{ $label }}</span>
        @elseif ($slot->isNotEmpty())
            <span class="form-check-label">{{ $slot }}</span>
        @endif
    </label>

    @if ($help && ! $hasError)
        <div class="form-hint">{{ $help }}</div>
    @endif

    @error($name)
        <div id="{{ $errorId }}" class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
