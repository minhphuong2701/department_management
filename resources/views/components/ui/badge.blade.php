@props([
    'variant' => 'secondary',
    'soft' => true,
])

@php
    $allowedVariants = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'blue', 'azure', 'green', 'yellow', 'red', 'purple'];
    $resolvedVariant = in_array($variant, $allowedVariants, true) ? $variant : 'secondary';
    $colorClass = $soft
        ? 'bg-'.$resolvedVariant.'-lt text-'.$resolvedVariant
        : 'bg-'.$resolvedVariant.' text-'.$resolvedVariant.'-fg';
@endphp

<span {{ $attributes->class(['badge', $colorClass]) }}>
    {{ $slot }}
</span>
