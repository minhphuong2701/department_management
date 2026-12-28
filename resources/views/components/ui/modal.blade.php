@props([
    'id',
    'title' => '',
    'size' => null,
    'staticBackdrop' => false,
])

@php
    $sizeClass = in_array($size, ['sm', 'lg', 'xl'], true) ? 'modal-'.$size : '';
    $titleId = $id.'-label';
@endphp

<div
    class="modal modal-blur fade"
    id="{{ $id }}"
    tabindex="-1"
    role="dialog"
    aria-labelledby="{{ $titleId }}"
    aria-hidden="true"
    @if ($staticBackdrop) data-bs-backdrop="static" data-bs-keyboard="false" @endif
    {{ $attributes }}
>
    <div class="modal-dialog modal-dialog-centered {{ $sizeClass }}" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $titleId }}">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng hộp thoại"></button>
            </div>

            <div class="modal-body">
                {{ $slot }}
            </div>

            @if (isset($footer))
                <div class="modal-footer">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
