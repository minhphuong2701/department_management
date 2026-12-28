@props([
    'name',
    'id' => null,
    'type' => 'text',
    'label' => null,
    'value' => null,
    'placeholder' => null,
    'help' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
])

@php
    $inputId = $id ?? 'field-'.str_replace(['[', ']', '.'], '-', $name);
    $isPassword = $type === 'password';
    $resolvedValue = $isPassword ? '' : old($name, $value);
    $hasError = $errors->has($name);
    $errorId = $inputId.'-error';
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $inputId }}" class="form-label {{ $required ? 'required' : '' }}">
            {{ $label }}
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if (! $isPassword) value="{{ $resolvedValue }}" @endif
        @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
        @required($required)
        @disabled($disabled)
        @readonly($readonly)
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}
    >

    @if ($help && ! $hasError)
        <div class="form-hint">{{ $help }}</div>
    @endif

    @error($name)
        <div id="{{ $errorId }}" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
