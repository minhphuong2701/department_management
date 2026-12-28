<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/workvia-logo.svg') }}">
    <title>@yield('title', 'Tổng quan') - {{ config('app.name', 'Workvia') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <div class="page">
        @include('partials.sidebar')

        <div class="page-wrapper">
            @include('partials.header')

            @include('partials.breadcrumbs')

            <main class="page-body workvia-page-body">
                <div class="container-xl workvia-container">
                    @if (session('success'))
                        <x-ui.alert type="success" :dismissible="true" class="mb-3">
                            {{ session('success') }}
                        </x-ui.alert>
                    @endif

                    @if (session('error'))
                        <x-ui.alert type="danger" :dismissible="true" class="mb-3">
                            {{ session('error') }}
                        </x-ui.alert>
                    @endif

                    @if (session('warning'))
                        <x-ui.alert type="warning" :dismissible="true" class="mb-3">
                            {{ session('warning') }}
                        </x-ui.alert>
                    @endif

                    @if (session('info'))
                        <x-ui.alert type="info" :dismissible="true" class="mb-3">
                            {{ session('info') }}
                        </x-ui.alert>
                    @endif

                    @yield('content')
                </div>
            </main>

            @include('partials.footer')
        </div>
    </div>

    @stack('scripts')
</body>
</html>
