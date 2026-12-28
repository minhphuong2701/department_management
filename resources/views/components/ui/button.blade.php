@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => null,
    'icon' => null,
    'disabled' => false,
])

@php
    $allowedVariants = [
        'primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark', 'ghost-secondary',
        'outline-primary', 'outline-secondary', 'outline-danger', 'outline-success',
    ];
    $resolvedVariant = in_array($variant, $allowedVariants, true) ? $variant : 'primary';
    $sizeClass = in_array($size, ['sm', 'lg'], true) ? 'btn-'.$size : '';
@endphp

<button
    type="{{ $type }}"
    @disabled($disabled)
    {{ $attributes->class(['btn', 'btn-'.$resolvedVariant, $sizeClass]) }}
>
    @if ($icon)
        <i class="ti {{ $icon }} {{ $slot->isNotEmpty() ? 'me-1' : '' }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</button>
