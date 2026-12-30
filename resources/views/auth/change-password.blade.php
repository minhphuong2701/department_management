@php
    $breadcrumbs = $isForced
        ? []
        : [
            ['label' => 'Tổng quan', 'url' => $cancelUrl ?? route('home')],
            ['label' => 'Đổi mật khẩu'],
        ];
@endphp

@extends($isForced ? 'layouts.guest' : 'layouts.app')

@section('title', $isForced ? 'Đổi mật khẩu lần đầu' : 'Đổi mật khẩu')

@push('styles')
    @vite('resources/css/pages/auth.css')
@endpush

@section('content')
    @if ($isForced)
        <x-ui.card>
            <div class="mb-4">
                <h1 class="h2 mb-1">Đổi mật khẩu lần đầu</h1>
                <p class="text-secondary small mb-0">
                    Tài khoản <strong>{{ $user->username }}</strong> đang dùng mật khẩu tạm. Bạn bắt buộc phải đổi mật khẩu trước khi truy cập hệ thống.
                </p>
            </div>

            @if (session('warning'))
                <x-ui.alert type="warning" class="mb-3">
                    {{ session('warning') }}
                </x-ui.alert>
            @endif

            @if (session('error'))
                <x-ui.alert type="danger" :dismissible="true" class="mb-3">
                    {{ session('error') }}
                </x-ui.alert>
            @endif

            @include('auth.partials.password-form', ['isForced' => true, 'cancelUrl' => null])

            <div class="mt-3 pt-3 border-top">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="outline-danger" icon="ti-logout" class="w-100">
                        Đăng xuất
                    </x-ui.button>
                </form>
            </div>
        </x-ui.card>
    @else
        <x-ui.page-header
            pretitle="Bảo mật tài khoản"
            title="Đổi mật khẩu"
            description="Cập nhật mật khẩu cá nhân cho tài khoản {{ $user->username }}."
        />

        <div class="row">
            <div class="col-12 col-lg-7 col-xl-6">
                <x-ui.card title="Thông tin mật khẩu">
                    @include('auth.partials.password-form', ['isForced' => false, 'cancelUrl' => $cancelUrl])
                </x-ui.card>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @vite('resources/js/pages/auth.js')
@endpush
