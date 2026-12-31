@php
    use Illuminate\Support\Facades\Route;

    $currentUser = auth()->user();

    if ($currentUser !== null && $currentUser->must_change_password && Route::has('password.edit')) {
        $homeUrl = route('password.edit');
    } elseif (Route::has('dashboard.index')) {
        $homeUrl = route('dashboard.index');
    } elseif (Route::has('home')) {
        $homeUrl = route('home');
    } else {
        $homeUrl = url('/');
    }

    $previousUrl = url()->previous();
    $currentUrl = url()->current();
    $parsedPrevious = is_string($previousUrl) ? parse_url($previousUrl) : false;
    $isSafeBackUrl = is_array($parsedPrevious)
        && $previousUrl !== $currentUrl
        && isset($parsedPrevious['host'])
        && strtolower($parsedPrevious['host']) === strtolower(request()->getHost())
        && ! in_array(rtrim((string) ($parsedPrevious['path'] ?? '/'), '/') ?: '/', ['/login', '/logout'], true);
@endphp

@extends('layouts.guest')

@section('title', '403 - Không có quyền truy cập')

@section('content')
    <x-ui.card>
        <div class="text-center py-2">
            <div class="mb-3">
                <span class="avatar avatar-lg bg-danger-lt text-danger">
                    <i class="ti ti-shield-off fs-2" aria-hidden="true"></i>
                </span>
            </div>

            <div class="text-danger fw-bold fs-1 lh-1 mb-2">403</div>
            <h1 class="h2 mb-2">Bạn không có quyền truy cập</h1>
            <p class="text-secondary small mb-4">
                Tài khoản của bạn không được phép truy cập chức năng này.
                Vui lòng liên hệ quản trị viên nếu bạn cần hỗ trợ.
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-2">
                @if ($isSafeBackUrl)
                    <a href="{{ $previousUrl }}" class="btn btn-outline-secondary">
                        <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>
                        Quay lại
                    </a>
                @endif

                <a href="{{ $homeUrl }}" class="btn btn-primary">
                    <i class="ti ti-home me-1" aria-hidden="true"></i>
                    Về trang tổng quan
                </a>
            </div>
        </div>
    </x-ui.card>
@endsection
