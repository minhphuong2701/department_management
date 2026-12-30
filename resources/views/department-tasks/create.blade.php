{{-- TODO(TV1): Replace standalone HTML shell with @extends('layouts.app') once TV1 merges shared layout. --}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giao nhiệm vụ phòng ban — Workvia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">Giao nhiệm vụ phòng ban</h1>
                <p class="text-muted mb-0">Giám đốc khởi tạo nhiệm vụ mới ở trạng thái Chờ tiếp nhận.</p>
            </div>
            <a href="{{ route('department-tasks.index') }}" class="btn btn-outline-secondary">
                Quay lại danh sách
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <div class="fw-semibold mb-1">Vui lòng kiểm tra lại thông tin:</div>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('department-tasks.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="department_id" class="form-label">Phòng ban phụ trách <span class="text-danger">*</span></label>
                        @if ($departments->isNotEmpty())
                            <select name="department_id" id="department_id" class="form-select @error('department_id') is-invalid @enderror" required>
                                <option value="">-- Chọn phòng ban --</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                                        {{ $department->name }} ({{ $department->code ?? ('#' . $department->id) }})
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="number" min="1" name="department_id" id="department_id"
                                class="form-control @error('department_id') is-invalid @enderror"
                                value="{{ old('department_id') }}"
                                placeholder="Nhập ID phòng ban" required>
                            <div class="form-text">Danh sách phòng ban sẽ tự hiển thị sau khi module Tổ chức (TV2) được merge.</div>
                        @endif
                        @error('department_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="title" class="form-label">Tiêu đề nhiệm vụ <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" maxlength="255"
                            class="form-control @error('title') is-invalid @enderror"
                            value="{{ old('title') }}" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Mô tả chi tiết <span class="text-danger">*</span></label>
                        <textarea name="description" id="description" rows="4"
                            class="form-control @error('description') is-invalid @enderror" required>{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="expected_result" class="form-label">Kết quả mong muốn <span class="text-danger">*</span></label>
                        <textarea name="expected_result" id="expected_result" rows="3"
                            class="form-control @error('expected_result') is-invalid @enderror" required>{{ old('expected_result') }}</textarea>
                        @error('expected_result')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="priority" class="form-label">Độ ưu tiên <span class="text-danger">*</span></label>
                            <select name="priority" id="priority" class="form-select @error('priority') is-invalid @enderror" required>
                                <option value="LOW" @selected(old('priority') === 'LOW')>Thấp</option>
                                <option value="MEDIUM" @selected(old('priority', 'MEDIUM') === 'MEDIUM')>Trung bình</option>
                                <option value="HIGH" @selected(old('priority') === 'HIGH')>Cao</option>
                                <option value="URGENT" @selected(old('priority') === 'URGENT')>Khẩn cấp</option>
                            </select>
                            @error('priority')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="start_at" class="form-label">Thời điểm bắt đầu</label>
                            <input type="datetime-local" name="start_at" id="start_at"
                                class="form-control @error('start_at') is-invalid @enderror"
                                value="{{ old('start_at') }}">
                            @error('start_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="deadline_at" class="form-label">Hạn hoàn thành <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="deadline_at" id="deadline_at"
                                class="form-control @error('deadline_at') is-invalid @enderror"
                                value="{{ old('deadline_at') }}" required>
                            @error('deadline_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('department-tasks.index') }}" class="btn btn-outline-secondary">Hủy</a>
                        <button type="submit" class="btn btn-primary">Giao nhiệm vụ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
