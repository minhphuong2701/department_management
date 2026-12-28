@props([
    'title',
    'pretitle' => null,
    'description' => null,
])

<div {{ $attributes->class(['page-header d-print-none workvia-page-header']) }}>
    <div class="row g-2 align-items-center">
        <div class="col">
            @if ($pretitle)
                <div class="page-pretitle">{{ $pretitle }}</div>
            @endif
            <h1 class="page-title">{{ $title }}</h1>
            @if ($description)
                <p class="text-secondary mt-1 mb-0">{{ $description }}</p>
            @endif
        </div>

        @if (isset($actions))
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list">
                    {{ $actions }}
                </div>
            </div>
        @endif
    </div>
</div>
