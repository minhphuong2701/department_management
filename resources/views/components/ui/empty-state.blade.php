@props([
    'icon' => 'ti-inbox',
    'title' => 'Chưa có dữ liệu',
    'description' => null,
])

<div {{ $attributes->class(['empty py-5']) }}>
    <div class="empty-icon">
        <i class="ti {{ $icon }} fs-1 text-secondary" aria-hidden="true"></i>
    </div>
    <p class="empty-title">{{ $title }}</p>
    @if ($description)
        <p class="empty-subtitle text-secondary">{{ $description }}</p>
    @endif

    @if (isset($action))
        <div class="empty-action">
            {{ $action }}
        </div>
    @elseif ($slot->isNotEmpty())
        <div class="empty-action">
            {{ $slot }}
        </div>
    @endif
</div>
