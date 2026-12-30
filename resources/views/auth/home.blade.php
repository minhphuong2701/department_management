@extends('layouts.app')

@section('title', 'Trang làm việc')

@section('content')
    <x-ui.page-header
        pretitle="Phiên làm việc nội bộ"
        title="Xin chào, {{ $user->username }}"
        description="Bạn đã đăng nhập thành công vào hệ thống Workvia."
    />

    <x-ui.card title="Thông tin phiên đăng nhập">
        <dl class="row mb-0">
            <dt class="col-sm-3 text-secondary">Tên đăng nhập</dt>
            <dd class="col-sm-9 fw-semibold">{{ $user->username }}</dd>

            <dt class="col-sm-3 text-secondary">Vai trò truy cập</dt>
            <dd class="col-sm-9">
                <x-ui.badge variant="primary">
                    {{ $user->role?->code?->label() ?? $user->role?->name }}
                </x-ui.badge>
            </dd>

            <dt class="col-sm-3 text-secondary mb-0">Trạng thái bảng điều khiển</dt>
            <dd class="col-sm-9 mb-0 text-secondary">
                Bảng điều khiển thống kê theo vai trò (Dashboard — TV2) sẽ tự động thay thế trang này sau khi được tích hợp vào nhánh <code>develop</code>.
            </dd>
        </dl>
    </x-ui.card>
@endsection
