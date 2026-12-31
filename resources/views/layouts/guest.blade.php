<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/workvia-logo.svg') }}">
    <title>@yield('title', 'Đăng nhập') - {{ config('app.name', 'Workvia') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex flex-column">
    <div class="page page-center">
        @php
            $brandUrl = url('/');
            $guestAuthUser = auth()->user();

            if ($guestAuthUser !== null) {
                $brandUrl = $guestAuthUser->must_change_password && \Illuminate\Support\Facades\Route::has('password.edit')
                    ? route('password.edit')
                    : (\Illuminate\Support\Facades\Route::has('dashboard.index')
                        ? route('dashboard.index')
                        : (\Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/')));
            } elseif (\Illuminate\Support\Facades\Route::has('login')) {
                $brandUrl = route('login');
            }
        @endphp
        <div class="container container-tight py-4">
            <div class="text-center mb-4">
                <a href="{{ $brandUrl }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                    <img src="{{ asset('images/workvia-logo.svg') }}" alt="" width="38" height="38">
                    <span class="fs-2 fw-bold text-body" style="letter-spacing: -0.04em;">{{ config('app.name', 'Workvia') }}</span>
                </a>
                <p class="text-secondary mt-2 mb-0 small">
                    Hệ thống quản lý phòng ban và quy trình nội bộ
                </p>
            </div>

            <div class="workvia-guest-card mx-auto">
                @yield('content')
            </div>

            <div class="text-center text-secondary small mt-4">
                &copy; {{ date('Y') }} {{ config('app.name', 'Workvia') }}
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
