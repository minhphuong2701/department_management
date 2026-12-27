{{-- TODO(TV1): Replace standalone HTML shell with @extends('layouts.app') once TV1 merges shared layout. --}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $departmentTask->title }} — Workvia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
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
        [$priorityLabel, $priorityClass] = $priorityLabels[$departmentTask->priority] ?? [$departmentTask->priority, 'secondary'];
        $statusClass = $statusBadgeClasses[$departmentTask->status->value] ?? 'bg-secondary';
    @endphp

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">{{ $departmentTask->title }}</h1>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge {{ $statusClass }}">{{ $departmentTask->status->label() }}</span>
                    <span class="badge bg-{{ $priorityClass }}">Ưu tiên: {{ $priorityLabel }}</span>
                    <span class="text-muted small">Phòng ban #{{ $departmentTask->department_id }}</span>
                </div>
            </div>
            <a href="{{ route('department-tasks.index') }}" class="btn btn-outline-secondary">
                Quay lại danh sách
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Thông tin nhiệm vụ</div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="text-muted small">Người giao (Giám đốc)</div>
                        <div class="fw-semibold">{{ $departmentTask->creator?->username ?? 'N/A' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Thời điểm bắt đầu</div>
                        <div>{{ $departmentTask->start_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Hạn hoàn thành</div>
                        <div class="fw-semibold text-danger">{{ $departmentTask->deadline_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') }}</div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Mô tả chi tiết</div>
                    <div class="border rounded p-3 bg-light">{!! nl2br(e($departmentTask->description)) !!}</div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Kết quả mong muốn</div>
                    <div class="border rounded p-3 bg-light">{!! nl2br(e($departmentTask->expected_result)) !!}</div>
                </div>

                @if ($departmentTask->accepted_at)
                    <div class="row g-3 pt-2 border-top">
                        <div class="col-md-6">
                            <div class="text-muted small">Người tiếp nhận</div>
                            <div class="fw-semibold">{{ $departmentTask->acceptor?->username ?? 'N/A' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Thời điểm tiếp nhận</div>
                            <div>{{ $departmentTask->accepted_at->copy()->timezone($displayTz)->format('d/m/Y H:i') }}</div>
                        </div>
                        @if ($departmentTask->issue_note)
                            <div class="col-12">
                                <div class="text-muted small mb-1">Ghi chú vướng mắc khi tiếp nhận</div>
                                <div class="alert alert-warning mb-0">{{ $departmentTask->issue_note }}</div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @can('accept', $departmentTask)
            <div class="card border-primary shadow-sm mb-4">
                <div class="card-header bg-primary text-white fw-semibold">
                    Xác nhận tiếp nhận nhiệm vụ
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        Theo quy định nghiệp vụ (BR-10), Trưởng phòng có trách nhiệm xác nhận tiếp nhận nhiệm vụ được giao. Nếu có vướng mắc ban đầu, vui lòng ghi chú bên dưới.
                    </p>
                    <form action="{{ route('department-tasks.accept', $departmentTask) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="acceptance_note" class="form-label">Ghi chú vướng mắc (không bắt buộc)</label>
                            <textarea name="acceptance_note" id="acceptance_note" rows="3" maxlength="2000"
                                class="form-control @error('acceptance_note') is-invalid @enderror"
                                placeholder="Nhập ghi chú vướng mắc ban đầu nếu có...">{{ old('acceptance_note') }}</textarea>
                            @error('acceptance_note')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">
                            Xác nhận tiếp nhận
                        </button>
                    </form>
                </div>
            </div>
        @endcan

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Lịch sử thao tác</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Thời gian</th>
                            <th>Người thực hiện</th>
                            <th>Hành động</th>
                            <th>Chuyển trạng thái</th>
                            <th>Ghi chú / Lý do</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($departmentTask->histories as $history)
                            <tr>
                                <td class="text-nowrap">
                                    {{ $history->created_at?->copy()->timezone($displayTz)->format('d/m/Y H:i') }}
                                </td>
                                <td>{{ $history->actor?->username ?? 'Hệ thống' }}</td>
                                <td><span class="badge bg-secondary">{{ $history->action }}</span></td>
                                <td>
                                    @if ($history->from_status || $history->to_status)
                                        {{ $history->from_status ?? '—' }} → {{ $history->to_status ?? '—' }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $history->reason ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Chưa có lịch sử thao tác nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
