@props([
    'name',
    'id' => null,
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'help' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $selectId = $id ?? 'field-'.str_replace(['[', ']', '.'], '-', $name);
    $resolvedValue = (string) old($name, $selected ?? '');
    $hasError = $errors->has($name);
    $errorId = $selectId.'-error';
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $selectId }}" class="form-label {{ $required ? 'required' : '' }}">
            {{ $label }}
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @required($required)
        @disabled($disabled)
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
        {{ $attributes->class(['form-select', 'is-invalid' => $hasError]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $optionValue === $resolvedValue)>
                {{ $optionLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @if ($help && ! $hasError)
        <div class="form-hint">{{ $help }}</div>
    @endif

    @error($name)
        <div id="{{ $errorId }}" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
