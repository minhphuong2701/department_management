@props([
    'title' => null,
    'subtitle' => null,
    'bodyClass' => '',
])

<div {{ $attributes->class(['card']) }}>
    @if (isset($header))
        <div class="card-header">
            {{ $header }}
        </div>
    @elseif ($title || isset($actions))
        <div class="card-header d-flex align-items-center justify-content-between gap-2">
            <div>
                @if ($title)
                    <h3 class="card-title mb-0">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="card-subtitle text-secondary mb-0 mt-1 small">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($actions))
                <div class="card-actions">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    <div class="card-body {{ $bodyClass }}">
        {{ $slot }}
    </div>

    @if (isset($footer))
        <div class="card-footer">
            {{ $footer }}
        </div>
    @endif
</div>
