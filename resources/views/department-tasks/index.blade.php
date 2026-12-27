{{-- TODO(TV1): Replace standalone HTML shell with @extends('layouts.app') once TV1 merges shared layout. --}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nhiệm vụ phòng ban — Workvia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">Nhiệm vụ phòng ban</h1>
                <p class="text-muted mb-0">Theo dõi danh sách nhiệm vụ được Giám đốc giao cho các phòng ban.</p>
            </div>
            @can('create', \App\Models\DepartmentTask::class)
                <a href="{{ route('department-tasks.create') }}" class="btn btn-primary">
                    Giao nhiệm vụ
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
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
                        @php
                            $displayTz = config('app.display_timezone', 'Asia/Ho_Chi_Minh');
                            $priorityLabels = [
                                'LOW' => ['Thấp', 'secondary'],
                                'MEDIUM' => ['Trung bình', 'info'],
                                'HIGH' => ['Cao', 'warning text-dark'],
                                'URGENT' => ['Khẩn cấp', 'danger'],
                            ];
                            $statusBadgeClasses = [
                                'PENDING_ACCEPTANCE' => 'bg-warning text-dark',
                                'IN_PROGRESS' => 'bg-primary',
                                'PENDING_REVIEW' => 'bg-info text-dark',
                                'REVISION_REQUESTED' => 'bg-danger',
                                'COMPLETED' => 'bg-success',
                            ];
                        @endphp

                        @forelse ($tasks as $task)
                            @php
                                [$priorityLabel, $priorityClass] = $priorityLabels[$task->priority] ?? [$task->priority, 'secondary'];
                                $statusValue = $task->status->value;
                                $statusClass = $statusBadgeClasses[$statusValue] ?? 'bg-secondary';
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $task->title }}</td>
                                <td>Phòng #{{ $task->department_id }}</td>
                                <td>
                                    <span class="badge bg-{{ $priorityClass }}">{{ $priorityLabel }}</span>
                                </td>
                                <td>
                                    {{ $task->deadline_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') }}
                                </td>
                                <td>
                                    <span class="badge {{ $statusClass }}">{{ $task->status->label() }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('department-tasks.show', $task) }}" class="btn btn-sm btn-outline-primary">
                                        Xem chi tiết
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Chưa có nhiệm vụ phòng ban nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tasks->hasPages())
                <div class="card-footer bg-white">
                    {{ $tasks->links() }}
                </div>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
