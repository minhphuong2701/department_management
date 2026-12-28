@php
    use App\Enums\RoleCode;

    $requestedRole = request()->query('role', 'ADMIN');
    $previewRole = RoleCode::tryFrom(strtoupper((string) $requestedRole)) ?? RoleCode::ADMIN;

    $breadcrumbs = [
        ['label' => 'Tổng quan', 'url' => url('/')],
        ['label' => 'Kiểm tra giao diện dùng chung'],
    ];
@endphp

@extends('layouts.app')

@section('title', 'Kiểm tra giao diện dùng chung')

@section('content')
    <x-ui.page-header
        pretitle="Môi trường phát triển (Local Only)"
        title="Kiểm tra giao diện dùng chung"
        description="Màn hình minh họa Main Layout, Sidebar, Header, Breadcrumb, Footer và bộ Blade Component dùng chung của Workvia."
    >
        <x-slot:actions>
            <x-ui.button variant="outline-primary" icon="ti-eye" data-bs-toggle="modal" data-bs-target="#preview-demo-modal">
                Mở hộp thoại mẫu
            </x-ui.button>
            <a href="{{ url('/guest-layout-preview') }}" class="btn btn-primary">
                <i class="ti ti-login me-1" aria-hidden="true"></i>
                Xem Guest Layout
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Bộ chuyển đổi minh họa menu theo 4 vai trò (chỉ dùng cho preview local, không giả lập Auth) --}}
    <x-ui.card title="Xem trước menu Sidebar theo vai trò" subtitle="Dữ liệu minh họa cô lập ở môi trường local, không tạo phiên đăng nhập thật." class="mb-4">
        <div class="d-flex flex-wrap gap-2">
            @foreach (RoleCode::cases() as $role)
                <a href="{{ url('/layout-preview?role='.$role->value) }}"
                   class="btn btn-sm {{ $previewRole === $role ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $role->value }} — {{ $role->label() }}
                </a>
            @endforeach
        </div>
    </x-ui.card>

    {{-- Alerts --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <x-ui.alert type="success" title="Thành công" :dismissible="true">
                Thao tác mẫu đã được thực hiện thành công.
            </x-ui.alert>
        </div>
        <div class="col-md-6">
            <x-ui.alert type="danger" title="Lỗi xác thực" :dismissible="true">
                Vui lòng kiểm tra lại dữ liệu đầu vào trước khi gửi.
            </x-ui.alert>
        </div>
        <div class="col-md-6">
            <x-ui.alert type="warning" title="Cảnh báo">
                Các mục menu chưa có route hiển thị ở trạng thái vô hiệu hóa an toàn.
            </x-ui.alert>
        </div>
        <div class="col-md-6">
            <x-ui.alert type="info" title="Thông tin">
                Đang hiển thị menu minh họa cho vai trò <strong>{{ $previewRole->label() }}</strong>.
            </x-ui.alert>
        </div>
    </div>

    {{-- Buttons & Badges --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <x-ui.card title="Buttons (<x-ui.button>)">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-ui.button variant="primary" icon="ti-plus">Tạo mới</x-ui.button>
                    <x-ui.button variant="secondary">Hủy bỏ</x-ui.button>
                    <x-ui.button variant="success" icon="ti-check">Xác nhận</x-ui.button>
                    <x-ui.button variant="danger" icon="ti-trash">Vô hiệu hóa</x-ui.button>
                    <x-ui.button variant="outline-primary" size="sm">Nhỏ</x-ui.button>
                    <x-ui.button variant="primary" :disabled="true">Vô hiệu</x-ui.button>
                </div>
            </x-ui.card>
        </div>

        <div class="col-lg-6">
            <x-ui.card title="Badges (<x-ui.badge>)">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <x-ui.badge variant="primary">Mặc định</x-ui.badge>
                    <x-ui.badge variant="success">Hoàn thành</x-ui.badge>
                    <x-ui.badge variant="warning">Đang chờ</x-ui.badge>
                    <x-ui.badge variant="danger">Quá hạn</x-ui.badge>
                    <x-ui.badge variant="info">Thông tin</x-ui.badge>
                    <x-ui.badge variant="secondary" :soft="false">Đậm</x-ui.badge>
                </div>
            </x-ui.card>
        </div>
    </div>

    {{-- Form Components & Empty State --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <x-ui.card title="Form Components (<x-forms.*>)" subtitle="Không gửi dữ liệu thật, chỉ minh họa hiển thị trường nhập liệu.">
                <form onsubmit="return false;">
                    <x-forms.input
                        name="sample_code"
                        label="Mã định danh"
                        placeholder="Ví dụ: PB-KT"
                        help="Trường văn bản tiêu chuẩn hỗ trợ old() và @error."
                        :required="true"
                    />

                    <x-forms.input
                        name="sample_password"
                        type="password"
                        label="Mật khẩu mẫu"
                        placeholder="Không tự động điền lại từ old()"
                    />

                    <x-forms.select
                        name="sample_option"
                        label="Danh mục lựa chọn"
                        placeholder="-- Chọn một mục --"
                        :options="['opt_a' => 'Lựa chọn A', 'opt_b' => 'Lựa chọn B']"
                    />

                    <x-forms.textarea
                        name="sample_note"
                        label="Ghi chú"
                        placeholder="Nhập mô tả ngắn..."
                        :rows="3"
                    />

                    <x-forms.checkbox
                        name="sample_active"
                        label="Kích hoạt trạng thái mẫu"
                        :checked="true"
                    />
                </form>

                <x-slot:footer>
                    <div class="d-flex justify-content-end gap-2">
                        <x-ui.button variant="secondary">Đặt lại</x-ui.button>
                        <x-ui.button variant="primary" icon="ti-device-floppy">Lưu mẫu</x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </div>

        <div class="col-lg-5">
            <x-ui.card title="Empty State (<x-ui.empty-state>)" class="h-100">
                <x-ui.empty-state
                    icon="ti-clipboard-off"
                    title="Chưa có bản ghi nào"
                    description="Khi module nghiệp vụ được tích hợp, danh sách dữ liệu sẽ hiển thị tại đây."
                >
                    <x-slot:action>
                        <x-ui.button variant="primary" size="sm" icon="ti-plus">
                            Tạo bản ghi mẫu
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </x-ui.card>
        </div>
    </div>

    {{-- Bảng dữ liệu mẫu đồng bộ Prototype (.workvia-table) --}}
    <x-ui.card title="Bảng dữ liệu mẫu (.workvia-table)" subtitle="Minh họa cấu trúc bảng dữ liệu responsive theo Workvia Prototype (không truy vấn DB)." bodyClass="p-0" class="mb-4">
        <div class="table-responsive">
            <table class="table table-vcenter card-table workvia-table mb-0">
                <thead>
                    <tr>
                        <th>Mã mục</th>
                        <th>Tiêu đề minh họa</th>
                        <th>Đơn vị</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-secondary">DEMO-01</td>
                        <td class="fw-medium">Mục minh họa cấu trúc bảng dữ liệu</td>
                        <td>Phòng Kỹ thuật</td>
                        <td><x-ui.badge variant="primary">Đang thực hiện</x-ui.badge></td>
                        <td class="text-end"><x-ui.button variant="outline-secondary" size="sm">Chi tiết</x-ui.button></td>
                    </tr>
                    <tr>
                        <td class="text-secondary">DEMO-02</td>
                        <td class="fw-medium">Mục minh họa trạng thái hoàn thành</td>
                        <td>Phòng Nhân sự</td>
                        <td><x-ui.badge variant="success">Hoàn thành</x-ui.badge></td>
                        <td class="text-end"><x-ui.button variant="outline-secondary" size="sm">Chi tiết</x-ui.button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-ui.card>

    {{-- Modal Component --}}
    <x-ui.modal id="preview-demo-modal" title="Hộp thoại xác nhận mẫu">
        <p class="mb-0 text-secondary">
            Đây là component <code>&lt;x-ui.modal&gt;</code> tích hợp sẵn JavaScript của Tabler Core 1.8.6,
            hỗ trợ đóng bằng nút X, phím Escape hoặc nút Đóng bên dưới.
        </p>

        <x-slot:footer>
            <x-ui.button variant="secondary" data-bs-dismiss="modal">Đóng</x-ui.button>
            <x-ui.button variant="primary" data-bs-dismiss="modal">Đã hiểu</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
@endsection
