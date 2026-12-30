@extends('layouts.app')

@section('title', $departmentTask->title)

@section('breadcrumbs')
    <ol class="breadcrumb breadcrumb-arrows mb-0">
        <li class="breadcrumb-item">
            <a href="{{ Route::has('dashboard.index') ? route('dashboard.index') : route('home') }}">Tổng quan</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('department-tasks.index') }}">Nhiệm vụ phòng ban</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Chi tiết nhiệm vụ</li>
    </ol>
@endsection

@section('content')
    @php
        $displayTz = config('app.display_timezone', 'Asia/Ho_Chi_Minh');
        $priorityMap = [
            'LOW' => ['Thấp', 'secondary'],
            'MEDIUM' => ['Trung bình', 'info'],
            'HIGH' => ['Cao', 'warning'],
            'URGENT' => ['Khẩn cấp', 'danger'],
        ];
        $statusVariantMap = [
            'PENDING_ACCEPTANCE' => 'warning',
            'IN_PROGRESS' => 'primary',
            'PENDING_REVIEW' => 'info',
            'REVISION_REQUESTED' => 'danger',
            'COMPLETED' => 'success',
        ];
        [$priorityLabel, $priorityVariant] = $priorityMap[$departmentTask->priority] ?? [$departmentTask->priority, 'secondary'];
        $statusVariant = $statusVariantMap[$departmentTask->status->value] ?? 'secondary';
    @endphp

    <x-ui.page-header
        :title="$departmentTask->title"
        pretitle="Chi tiết nhiệm vụ phòng ban"
    >
        <x-slot:actions>
            <a href="{{ route('department-tasks.index') }}" class="btn btn-outline-secondary">
                <i class="ti ti-arrow-left me-1" aria-hidden="true"></i>
                Quay lại danh sách
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="row g-3">
        <div class="col-12">
            <x-ui.card title="Thông tin chung">
                <x-slot:actions>
                    <div class="d-flex align-items-center gap-2">
                        <x-ui.badge :variant="$priorityVariant">Ưu tiên: {{ $priorityLabel }}</x-ui.badge>
                        <x-ui.badge :variant="$statusVariant">{{ $departmentTask->status->label() }}</x-ui.badge>
                    </div>
                </x-slot:actions>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <div class="text-secondary small">Phòng ban phụ trách</div>
                        <div class="fw-semibold">
                            {{ $departmentTask->department?->name ?? 'Phòng #'.$departmentTask->department_id }}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-secondary small">Người giao nhiệm vụ</div>
                        <div class="fw-semibold">{{ $departmentTask->creator?->username ?? 'N/A' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-secondary small">Thời điểm bắt đầu</div>
                        <div>{{ $departmentTask->start_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') ?? '—' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-secondary small">Thời hạn hoàn thành</div>
                        <div class="fw-semibold">{{ $departmentTask->deadline_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') ?? '—' }}</div>
                    </div>
                </div>

                <hr class="my-3">

                <div class="mb-3">
                    <div class="text-secondary small mb-1">Mô tả chi tiết</div>
                    <div class="text-body" style="white-space: pre-line;">{{ $departmentTask->description }}</div>
                </div>

                <div class="mb-0">
                    <div class="text-secondary small mb-1">Kết quả mong muốn</div>
                    <div class="text-body" style="white-space: pre-line;">{{ $departmentTask->expected_result }}</div>
                </div>

                @if ($departmentTask->accepted_at)
                    <hr class="my-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-secondary small">Người tiếp nhận</div>
                            <div class="fw-semibold">{{ $departmentTask->acceptor?->username ?? 'N/A' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary small">Thời điểm tiếp nhận</div>
                            <div>{{ $departmentTask->accepted_at->copy()->timezone($displayTz)->format('d/m/Y H:i') }}</div>
                        </div>
                        @if ($departmentTask->issue_note)
                            <div class="col-12">
                                <x-ui.alert type="warning" title="Ghi chú vướng mắc khi tiếp nhận" class="mb-0">
                                    {{ $departmentTask->issue_note }}
                                </x-ui.alert>
                            </div>
                        @endif
                    </div>
                @endif
            </x-ui.card>
        </div>

        @can('accept', $departmentTask)
            <div class="col-12">
                <x-ui.card
                    title="Xác nhận tiếp nhận nhiệm vụ"
                    subtitle="Theo quy định nghiệp vụ (BR-10), Trưởng phòng có trách nhiệm xác nhận tiếp nhận nhiệm vụ được giao. Nếu có vướng mắc ban đầu, vui lòng ghi chú bên dưới."
                >
                    <form action="{{ route('department-tasks.accept', $departmentTask) }}" method="POST">
                        @csrf

                        <x-forms.textarea
                            name="acceptance_note"
                            label="Ghi chú vướng mắc (không bắt buộc)"
                            rows="3"
                            maxlength="2000"
                            placeholder="Nhập ghi chú vướng mắc ban đầu nếu có..."
                        />

                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-check me-1" aria-hidden="true"></i>
                            Xác nhận tiếp nhận
                        </button>
                    </form>
                </x-ui.card>
            </div>
        @endcan

        <div class="col-12">
            <x-ui.card title="Lịch sử thao tác" bodyClass="p-0">
                @if ($departmentTask->histories->isEmpty())
                    <x-ui.empty-state
                        icon="ti-history"
                        title="Chưa có lịch sử thao tác"
                        description="Các mốc thay đổi trạng thái của nhiệm vụ sẽ được ghi nhận tại đây."
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Thời gian</th>
                                    <th>Người thực hiện</th>
                                    <th>Hành động</th>
                                    <th>Chuyển trạng thái</th>
                                    <th>Ghi chú / Lý do</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($departmentTask->histories as $history)
                                    <tr>
                                        <td class="text-nowrap text-secondary">
                                            {{ $history->created_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="fw-medium">{{ $history->actor?->username ?? 'Hệ thống' }}</td>
                                        <td>
                                            <x-ui.badge variant="secondary">{{ $history->action }}</x-ui.badge>
                                        </td>
                                        <td class="text-nowrap text-secondary">
                                            @if ($history->from_status || $history->to_status)
                                                {{ $history->from_status ?? '—' }} → {{ $history->to_status ?? '—' }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $history->reason ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection
