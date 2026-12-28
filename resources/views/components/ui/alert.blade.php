@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $iconMap = [
        'success' => 'ti-circle-check',
        'danger' => 'ti-alert-circle',
        'warning' => 'ti-alert-triangle',
        'info' => 'ti-info-circle',
    ];
    $resolvedType = array_key_exists($type, $iconMap) ? $type : 'info';
    $iconClass = $iconMap[$resolvedType];
@endphp

<div
    role="alert"
    {{ $attributes->class(['alert', 'alert-'.$resolvedType, 'alert-dismissible' => $dismissible]) }}
>
    <div class="d-flex align-items-start gap-2">
        <div class="flex-shrink-0 pt-1">
            <i class="ti {{ $iconClass }} fs-3" aria-hidden="true"></i>
        </div>
        <div class="flex-grow-1">
            @if ($title)
                <h4 class="alert-title mb-1">{{ $title }}</h4>
            @endif
            <div class="{{ $title ? 'text-secondary' : '' }}">
                {{ $slot }}
            </div>
        </div>
    </div>

    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng thông báo"></button>
    @endif
</div>
