@extends('layouts.guest')

@section('title', 'Đăng nhập nội bộ')

@push('styles')
    @vite('resources/css/pages/auth.css')
@endpush

@section('content')
    <x-ui.card>
        <div class="mb-4">
            <h1 class="h2 mb-1">Đăng nhập nội bộ</h1>
            <p class="text-secondary small mb-0">
                Sử dụng tài khoản doanh nghiệp do quản trị viên cấp để truy cập hệ thống.
            </p>
        </div>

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

        <form id="login-form" method="POST" action="{{ route('login.store') }}" data-single-submit novalidate>
            @csrf

            <x-forms.input
                name="username"
                label="Tên đăng nhập"
                placeholder="Nhập tên đăng nhập"
                autocomplete="username"
                maxlength="64"
                autofocus
                :required="true"
            />

            <div class="mb-3">
                <label class="form-label required" for="password">Mật khẩu</label>
                <div class="input-group input-group-flat auth-password-group @error('password') is-invalid @enderror">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Nhập mật khẩu"
                        autocomplete="current-password"
                        maxlength="255"
                        required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    <span class="input-group-text">
                        <button
                            type="button"
                            class="btn btn-link link-secondary p-0 auth-password-toggle"
                            data-password-toggle="password"
                            aria-label="Hiện mật khẩu"
                            aria-pressed="false"
                        >
                            <i class="ti ti-eye" aria-hidden="true"></i>
                        </button>
                    </span>
                </div>
                @error('password')
                    <div id="password-error" class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="mt-4">
                <x-ui.button
                    id="login-submit-btn"
                    type="submit"
                    variant="primary"
                    icon="ti-login"
                    class="w-100"
                    data-submit-btn
                    data-loading-text="Đang đăng nhập..."
                >
                    Đăng nhập
                </x-ui.button>
            </div>
        </form>

        <div class="auth-support-note mt-4">
            <i class="ti ti-info-circle me-1" aria-hidden="true"></i>
            Hệ thống không hỗ trợ tự đăng ký. Vui lòng liên hệ quản trị viên nếu bạn chưa có tài khoản hoặc cần cấp lại mật khẩu.
        </div>
    </x-ui.card>
@endsection

@push('scripts')
    @vite('resources/js/pages/auth.js')
@endpush
