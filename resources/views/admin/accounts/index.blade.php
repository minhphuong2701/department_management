@extends('layouts.app')

@section('title', 'Quản lý tài khoản')

{{-- Thanh điều hướng --}}
@section('breadcrumbs')
    <ol class="breadcrumb breadcrumb-arrows mb-0">
        <li class="breadcrumb-item">
            <a href="{{ Route::has('dashboard.index') ? route('dashboard.index') : route('home') }}">
                Tổng quan
            </a>
        </li>

        <li class="breadcrumb-item active" aria-current="page">
            Quản lý tài khoản
        </li>
    </ol>
@endsection

@section('content')
    @php
        // Chuẩn hóa giá trị bộ lọc an toàn cho old() và query string, tránh lỗi khi tham số không phải scalar.
        $rawKeyword = old('keyword', request()->query('keyword'));
        $keywordValue = is_scalar($rawKeyword) ? (string) $rawKeyword : '';

        $rawRoleId = old('role_id', request()->query('role_id'));
        $roleIdValue = is_scalar($rawRoleId) ? (string) $rawRoleId : '';

        $rawDepartmentId = old('department_id', request()->query('department_id'));
        $departmentIdValue = is_scalar($rawDepartmentId) ? (string) $rawDepartmentId : '';

        $rawStatus = old('status', request()->query('status'));
        $statusValue = is_scalar($rawStatus) ? (string) $rawStatus : '';
    @endphp

    {{-- Tiêu đề trang --}}
    <x-ui.page-header
        pretitle="Quản trị hệ thống"
        title="Quản lý tài khoản"
        description="Quản lý tài khoản và quyền truy cập người dùng trong hệ thống."
    >
        <x-slot:actions>
            <x-ui.button
                variant="primary"
                icon="ti-plus"
                :disabled="true"
            >
                Cấp tài khoản
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Bộ lọc tài khoản --}}
    <x-ui.card class="mb-3">
        <form method="GET" action="{{ route('admin.accounts.index') }}">
            <div class="row g-3 align-items-end">
                {{-- Tìm kiếm theo thông tin tài khoản và nhân viên --}}
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="keyword" class="form-label">
                        Tìm kiếm
                    </label>

                    <div class="input-icon">
                        <span class="input-icon-addon">
                            <i class="ti ti-search" aria-hidden="true"></i>
                        </span>

                        <input
                            type="search"
                            id="keyword"
                            name="keyword"
                            class="form-control @error('keyword') is-invalid @enderror"
                            placeholder="Tên đăng nhập, họ tên, mã nhân viên, email..."
                            value="{{ $keywordValue }}"
                            maxlength="100"
                        >
                    </div>

                    @error('keyword')
                        <div class="text-danger small mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Lọc theo vai trò --}}
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="role_id" class="form-label">
                        Vai trò
                    </label>

                    <select
                        id="role_id"
                        name="role_id"
                        class="form-select @error('role_id') is-invalid @enderror"
                    >
                        <option value="">Tất cả vai trò</option>

                        @foreach ($roles as $role)
                            <option
                                value="{{ $role->id }}"
                                @selected($roleIdValue === (string) $role->id)
                            >
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('role_id')
                        <div class="text-danger small mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Lọc theo phòng ban --}}
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="department_id" class="form-label">
                        Phòng ban
                    </label>

                    <select
                        id="department_id"
                        name="department_id"
                        class="form-select @error('department_id') is-invalid @enderror"
                    >
                        <option value="">Tất cả phòng ban</option>

                        @foreach ($departments as $department)
                            <option
                                value="{{ $department->id }}"
                                @selected($departmentIdValue === (string) $department->id)
                            >
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('department_id')
                        <div class="text-danger small mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Lọc theo trạng thái tài khoản --}}
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="status" class="form-label">
                        Trạng thái
                    </label>

                    <select
                        id="status"
                        name="status"
                        class="form-select @error('status') is-invalid @enderror"
                    >
                        <option value="">Tất cả trạng thái</option>

                        <option value="1" @selected($statusValue === '1')>
                            Hoạt động
                        </option>

                        <option value="0" @selected($statusValue === '0')>
                            Đã khóa
                        </option>
                    </select>

                    @error('status')
                        <div class="text-danger small mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Thao tác tìm kiếm và đặt lại bộ lọc --}}
                <div class="col-12 col-xl-2">
                    <div class="d-flex gap-2">
                        <x-ui.button
                            type="submit"
                            variant="primary"
                            icon="ti-search"
                            class="flex-fill"
                        >
                            Tìm
                        </x-ui.button>

                        <a
                            href="{{ route('admin.accounts.index') }}"
                            class="btn btn-outline-secondary"
                            title="Đặt lại bộ lọc"
                            aria-label="Đặt lại bộ lọc"
                        >
                            <i class="ti ti-refresh" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </x-ui.card>

    {{-- Danh sách tài khoản --}}
    <x-ui.card bodyClass="p-0">
        {{-- Hiển thị trạng thái trống theo ngữ cảnh (chưa có dữ liệu hoặc không khớp bộ lọc) --}}
        @if ($accounts->isEmpty())
            @if ($hasFilters)
                <x-ui.empty-state
                    icon="ti-search"
                    title="Không tìm thấy tài khoản phù hợp"
                    description="Hãy thử thay đổi từ khóa hoặc điều kiện lọc."
                >
                    <a href="{{ route('admin.accounts.index') }}" class="btn btn-outline-primary">
                        <i class="ti ti-refresh me-1" aria-hidden="true"></i>
                        Đặt lại bộ lọc
                    </a>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state
                    icon="ti-users"
                    title="Chưa có tài khoản"
                    description="Hiện chưa có tài khoản nào trong hệ thống."
                />
            @endif
        @else
            {{-- Bảng dữ liệu tài khoản --}}
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Tài khoản</th>
                            <th scope="col">Vai trò</th>
                            <th scope="col">Phòng ban</th>
                            <th scope="col">Email công việc</th>
                            <th scope="col">Truy cập</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                {{-- Tên đăng nhập và họ tên nhân viên --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $account->username }}
                                    </div>

                                    <div class="text-secondary small">
                                        {{ $account->employee?->full_name ?? 'Chưa liên kết hồ sơ' }}
                                    </div>
                                </td>

                                {{-- Vai trò hệ thống --}}
                                <td>
                                    {{ $account->role?->name ?? '—' }}
                                </td>

                                {{-- Phòng ban --}}
                                <td>
                                    {{ $account->employee?->department?->name ?? '—' }}
                                </td>

                                {{-- Email công việc --}}
                                <td>
                                    {{ $account->employee?->work_email ?? '—' }}
                                </td>

                                {{-- Trạng thái tài khoản --}}
                                <td>
                                    <x-ui.badge
                                        :variant="$account->is_active ? 'success' : 'danger'"
                                    >
                                        {{ $account->is_active ? 'Hoạt động' : 'Đã khóa' }}
                                    </x-ui.badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Phân trang Bootstrap 5 --}}
        @if ($accounts->hasPages())
            <x-slot:footer>
                <div>
                    {{ $accounts->links() }}
                </div>
            </x-slot:footer>
        @endif
    </x-ui.card>
@endsection
