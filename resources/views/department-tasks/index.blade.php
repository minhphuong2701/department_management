@extends('layouts.app')

@section('title', 'Nhiệm vụ phòng ban')

@section('breadcrumbs')
    <ol class="breadcrumb breadcrumb-arrows mb-0">
        <li class="breadcrumb-item">
            <a href="{{ Route::has('dashboard.index') ? route('dashboard.index') : route('home') }}">Tổng quan</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Nhiệm vụ phòng ban</li>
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
    @endphp

    <x-ui.page-header
        title="Nhiệm vụ phòng ban"
        pretitle="Điều hành công việc"
        description="Theo dõi danh sách nhiệm vụ được Giám đốc giao cho các phòng ban."
    >
        @can('create', \App\Models\DepartmentTask::class)
            <x-slot:actions>
                <a href="{{ route('department-tasks.create') }}" class="btn btn-primary">
                    <i class="ti ti-plus me-1" aria-hidden="true"></i>
                    Giao nhiệm vụ
                </a>
            </x-slot:actions>
        @endcan
    </x-ui.page-header>

    <x-ui.card bodyClass="p-0">
        @if ($tasks->isEmpty())
            <x-ui.empty-state
                icon="ti-clipboard-list"
                title="Chưa có nhiệm vụ phòng ban nào"
                description="Danh sách nhiệm vụ phòng ban trong phạm vi quản lý của bạn hiện đang trống."
            >
                @can('create', \App\Models\DepartmentTask::class)
                    <a href="{{ route('department-tasks.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-1" aria-hidden="true"></i>
                        Giao nhiệm vụ đầu tiên
                    </a>
                @endcan
            </x-ui.empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tiêu đề</th>
                            <th>Phòng ban</th>
                            <th>Độ ưu tiên</th>
                            <th>Hạn hoàn thành</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            @php
                                [$priorityLabel, $priorityVariant] = $priorityMap[$task->priority] ?? [$task->priority, 'secondary'];
                                $statusVariant = $statusVariantMap[$task->status->value] ?? 'secondary';
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('department-tasks.show', $task) }}" class="fw-semibold text-reset text-decoration-none">
                                        {{ $task->title }}
                                    </a>
                                </td>
                                <td class="text-secondary">
                                    {{ $task->department?->name ?? 'Phòng #'.$task->department_id }}
                                </td>
                                <td>
                                    <x-ui.badge :variant="$priorityVariant">{{ $priorityLabel }}</x-ui.badge>
                                </td>
                                <td class="text-nowrap text-secondary">
                                    {{ $task->deadline_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') }}
                                </td>
                                <td>
                                    <x-ui.badge :variant="$statusVariant">{{ $task->status->label() }}</x-ui.badge>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('department-tasks.show', $task) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="ti ti-eye me-1" aria-hidden="true"></i>
                                        Xem chi tiết
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($tasks->hasPages())
            <x-slot:footer>
                <div class="d-flex justify-content-end">
                    {{ $tasks->links() }}
                </div>
            </x-slot:footer>
        @endif
    </x-ui.card>
@endsection
