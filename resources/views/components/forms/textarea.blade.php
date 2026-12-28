@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => null,
    'rows' => 4,
    'help' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
])

@php
    $textareaId = $id ?? 'field-'.str_replace(['[', ']', '.'], '-', $name);
    $resolvedValue = old($name, $value);
    $hasError = $errors->has($name);
    $errorId = $textareaId.'-error';
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $textareaId }}" class="form-label {{ $required ? 'required' : '' }}">
            {{ $label }}
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
        @required($required)
        @disabled($disabled)
        @readonly($readonly)
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}
    >{{ $resolvedValue }}</textarea>

    @if ($help && ! $hasError)
        <div class="form-hint">{{ $help }}</div>
    @endif

    @error($name)
        <div id="{{ $errorId }}" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
