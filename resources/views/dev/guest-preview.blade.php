@extends('layouts.guest')

@section('title', 'Xem trước Guest Layout')

@section('content')
    <x-ui.card title="Xem trước bố cục Guest Layout" subtitle="Dùng cho trang đăng nhập và đổi mật khẩu bắt buộc ở giai đoạn tiếp theo.">
        <x-ui.alert type="info" class="mb-3">
            Màn hình này chỉ hiển thị trong môi trường <code>local</code> để kiểm tra giao diện <code>layouts/guest.blade.php</code>.
        </x-ui.alert>

        <div class="d-grid">
            <a href="{{ url('/layout-preview') }}" class="btn btn-primary">
                <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>
                Quay lại Main Layout Preview
            </a>
        </div>
    </x-ui.card>
@endsection
