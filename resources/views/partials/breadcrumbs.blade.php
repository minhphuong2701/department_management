@php
    $items = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
@endphp

@if (View::hasSection('breadcrumbs'))
    <div class="workvia-breadcrumb-bar">
        <div class="container-xl">
            <nav aria-label="Breadcrumb">
                @yield('breadcrumbs')
            </nav>
        </div>
    </div>
@elseif (count($items) > 0)
    <div class="workvia-breadcrumb-bar">
        <div class="container-xl">
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb breadcrumb-arrows mb-0">
                    @foreach ($items as $crumb)
                        @php
                            $isLast = $loop->last;
                            $label = $crumb['label'] ?? '';
                            $url = $crumb['url'] ?? null;
                        @endphp
                        @if ($isLast || empty($url))
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @else
                            <li class="breadcrumb-item">
                                <a href="{{ $url }}">{{ $label }}</a>
                            </li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        </div>
    </div>
@endif
