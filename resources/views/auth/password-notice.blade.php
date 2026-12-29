@extends('layouts.guest')

@section('title', 'Yêu cầu đổi mật khẩu tạm')

@section('content')
    <x-ui.card>
        <div class="text-center mb-3">
            <span class="avatar avatar-lg bg-warning-lt text-warning mb-3">
                <i class="ti ti-key fs-2" aria-hidden="true"></i>
            </span>
            <h1 class="h2 mb-1">Bắt buộc đổi mật khẩu tạm</h1>
            <p class="text-secondary small mb-0">
                Tài khoản <strong>{{ $user->username }}</strong> đang sử dụng mật khẩu tạm do quản trị viên cấp.
            </p>
        </div>

        @if (session('warning'))
            <x-ui.alert type="warning" class="mb-3">
                {{ session('warning') }}
            </x-ui.alert>
        @endif

        <x-ui.alert type="info" title="Giới hạn truy cập an toàn" class="mb-4">
            Theo quy định bảo mật (FR-06), bạn cần đổi mật khẩu tạm trước khi truy cập các chức năng nghiệp vụ.
            Biểu mẫu đổi mật khẩu sẽ được kích hoạt ở bước triển khai tiếp theo (Prompt 08).
        </x-ui.alert>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="outline-danger" icon="ti-logout" class="w-100">
                Đăng xuất
            </x-ui.button>
        </form>
    </x-ui.card>
@endsection
