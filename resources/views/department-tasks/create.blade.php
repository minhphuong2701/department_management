@extends('layouts.app')

@section('title', 'Giao nhiệm vụ phòng ban')

@section('breadcrumbs')
    <ol class="breadcrumb breadcrumb-arrows mb-0">
        <li class="breadcrumb-item">
            <a href="{{ Route::has('dashboard.index') ? route('dashboard.index') : route('home') }}">Tổng quan</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('department-tasks.index') }}">Nhiệm vụ phòng ban</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Giao nhiệm vụ</li>
    </ol>
@endsection

@section('content')
    @php
        $departmentOptions = $departments->pluck('name', 'id')->all();
        $priorityOptions = [
            'LOW' => 'Thấp',
            'MEDIUM' => 'Trung bình',
            'HIGH' => 'Cao',
            'URGENT' => 'Khẩn cấp',
        ];
    @endphp

    <x-ui.page-header
        title="Giao nhiệm vụ phòng ban"
        pretitle="Điều hành công việc"
        description="Tạo nhiệm vụ cấp phòng ban mới ở trạng thái Chờ tiếp nhận để Trưởng phòng triển khai."
    >
        <x-slot:actions>
            <a href="{{ route('department-tasks.index') }}" class="btn btn-outline-secondary">
                <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>
                Quay lại danh sách
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="row">
        <div class="col-lg-9">
            @if ($departments->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        icon="ti-building-off"
                        title="Chưa có phòng ban đủ điều kiện nhận nhiệm vụ"
                        description="Chỉ những phòng ban đang hoạt động và đã bổ nhiệm Trưởng phòng hợp lệ mới có thể được giao nhiệm vụ."
                    >
                        <a href="{{ route('department-tasks.index') }}" class="btn btn-outline-secondary">
                            <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>
                            Quay lại danh sách nhiệm vụ
                        </a>
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <x-ui.card title="Thông tin nhiệm vụ">
                    <form action="{{ route('department-tasks.store') }}" method="POST" novalidate>
                        @csrf

                        <div class="row g-3">
                            <div class="col-md-7">
                                <x-forms.select
                                    name="department_id"
                                    label="Phòng ban phụ trách"
                                    placeholder="-- Chọn phòng ban --"
                                    :options="$departmentOptions"
                                    :required="true"
                                />
                            </div>

                            <div class="col-md-5">
                                <x-forms.select
                                    name="priority"
                                    label="Độ ưu tiên"
                                    placeholder="-- Chọn độ ưu tiên --"
                                    :options="$priorityOptions"
                                    selected="MEDIUM"
                                    :required="true"
                                />
                            </div>

                            <div class="col-12">
                                <x-forms.input
                                    name="title"
                                    label="Tiêu đề nhiệm vụ"
                                    placeholder="Nhập tiêu đề nhiệm vụ phòng ban"
                                    maxlength="255"
                                    :required="true"
                                />
                            </div>

                            <div class="col-md-6">
                                <x-forms.input
                                    name="start_at"
                                    type="datetime-local"
                                    label="Thời điểm bắt đầu"
                                    help="Để trống nếu bắt đầu ngay thời điểm giao nhiệm vụ."
                                />
                            </div>

                            <div class="col-md-6">
                                <x-forms.input
                                    name="deadline_at"
                                    type="datetime-local"
                                    label="Thời hạn hoàn thành"
                                    :required="true"
                                />
                            </div>

                            <div class="col-12">
                                <x-forms.textarea
                                    name="description"
                                    label="Mô tả chi tiết"
                                    rows="4"
                                    placeholder="Mô tả nội dung, yêu cầu triển khai và phạm vi nhiệm vụ..."
                                    :required="true"
                                />
                            </div>

                            <div class="col-12">
                                <x-forms.textarea
                                    name="expected_result"
                                    label="Kết quả mong muốn"
                                    rows="3"
                                    placeholder="Mô tả sản phẩm đầu ra hoặc tiêu chí nghiệm thu dự kiến..."
                                    :required="true"
                                />
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-3 pt-3 border-top">
                            <a href="{{ route('department-tasks.index') }}" class="btn btn-outline-secondary">
                                Hủy
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-send me-1" aria-hidden="true"></i>
                                Giao nhiệm vụ
                            </button>
                        </div>
                    </form>
                </x-ui.card>
            @endif
        </div>
    </div>
@endsection
