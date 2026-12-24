# Workvia — Quy ước lập trình (Coding Conventions)

> Áp dụng cho toàn bộ 6 thành viên (TV1–TV6) dự án Workvia nhằm đảm bảo tính nhất quán, dễ review PR và hạn chế xung đột Git.

---

## 1. Chuẩn mã nguồn & Ngôn ngữ

- **Code (class, method, variable, route name, DB column, comment kỹ thuật):** Tiếng Anh.
- **Giao diện người dùng, thông báo lỗi validation, flash message, báo cáo:** Tiếng Việt (`NFR-07`).
- **Chuẩn định dạng PHP:** **PSR-12** kết hợp chuẩn **Laravel Pint** (đã cài sẵn trong `require-dev`).
  - Chạy kiểm tra trước khi commit: `vendor\bin\pint --test` (hoặc `vendor\bin\pint` để tự định dạng các file mình sửa).

---

## 2. Quy ước đặt tên (Naming Conventions)

| Thành phần | Quy ước | Ví dụ đúng |
| :--- | :--- | :--- |
| **Class / Model / Policy / Service / Enum** | `PascalCase`, số ít cho Model | `DepartmentTask`, `DepartmentTaskService`, `TaskPolicy`, `TaskStatus` |
| **Controller** | `PascalCase` + `Controller` | `DepartmentController`, `TaskReviewController` |
| **Form Request** | `<Action><Entity>Request` | `StoreDepartmentTaskRequest`, `UpdateMeetingRequest` |
| **Method / Variable** | `camelCase`, rõ ý nghĩa | `submitReport()`, `$departmentTask`, `$isActive` |
| **Database Table** | `snake_case`, số nhiều | `department_tasks`, `meeting_participants`, `audit_logs` |
| **Database Column / FK** | `snake_case`, FK là `<entity>_id` | `manager_employee_id`, `department_task_id`, `deadline_at` |
| **Migration File** | Chuẩn Laravel timestamp + hành động | `create_departments_table`, `add_manager_fk_to_departments_table` |
| **Enum Case** | `UPPER_SNAKE_CASE` hoặc `PascalCase` có backed string khớp SDD | `case PendingAccept = 'PENDING_ACCEPT';` |
| **Route URI** | `kebab-case`, số nhiều | `/department-tasks/{departmentTask}/reports` |
| **Route Name** | `<resource>.<action>` (`kebab-case`) | `department-tasks.accept`, `tasks.submit`, `notifications.read` |
| **Blade View & Folder** | `kebab-case` | `resources/views/department-tasks/show.blade.php` |
| **Blade Component** | `kebab-case` | `<x-ui.status-badge :status="$task->status" />` |

---

## 3. Quy ước từng tầng kiến trúc

### 3.1. Controller
- Mỏng, chỉ nhận Request → kiểm quyền (`$this->authorize(...)`) → gọi Service → trả View / Redirect + flash message.
- Dùng Dependency Injection qua constructor; không dùng `new SomeService()`.

```php
public function accept(DepartmentTask $departmentTask): RedirectResponse
{
    $this->authorize('accept', $departmentTask);

    $this->departmentTaskService->accept($departmentTask, auth()->user());

    return redirect()
        ->route('department-tasks.show', $departmentTask)
        ->with('success', 'Đã xác nhận tiếp nhận nhiệm vụ.');
}
```

### 3.2. Form Request
- Đặt toàn bộ validation rules và thông báo lỗi tiếng Việt trong Form Request; không viết `$request->validate(...)` lặp lại trong Controller.
- Luôn khai báo rõ kiểu dữ liệu, độ dài tối đa, ràng buộc ngày tháng (`after:start_at`), định dạng tệp (`NFR-03`, `NFR-10`).

### 3.3. Service
- Chứa toàn bộ business rules (`BR-01` đến `BR-15`), chuyển trạng thái tường minh (không nhận `status` tùy ý từ client), quản lý `DB::transaction()` và `lockForUpdate()`.
- Ghi `Notification` trong cùng transaction với dữ liệu nghiệp vụ (`NFR-11`).
- Không tạo `BaseService` hoặc Generic Repository khi không cần thiết.

```php
public function submitReport(DepartmentTask $task, User $actor, array $payload): DepartmentTaskReport
{
    return DB::transaction(function () use ($task, $actor, $payload): DepartmentTaskReport {
        $lockedTask = DepartmentTask::query()->lockForUpdate()->findOrFail($task->id);
        // Kiểm tra trạng thái, BR-06, tạo report version mới và gọi NotificationService
    });
}
```

### 3.4. Policy & Authorization
- Mọi hành động bảo vệ đều phải kiểm tra Policy ở Backend (`FR-08`, `NFR-02`).
- Danh sách/tìm kiếm/báo cáo/Excel bắt buộc áp dụng Query Scope theo vai trò và phòng ban.
- `ADMIN` không được phép bypass phê duyệt nghiệp vụ của `DIRECTOR` hoặc `MANAGER` (`BR-02`).

### 3.5. Exception & Error Handling
- Lỗi nghiệp vụ (vi phạm `BR-*` hoặc trạng thái không hợp lệ) ném Domain/Business Exception rõ ràng hoặc `ValidationException` để Controller hiển thị thông báo tiếng Việt thân thiện cho người dùng.
- Không nuốt lỗi (`catch (\Throwable $e) {}` rỗng). Khi ghi log lỗi, tuyệt đối không log mật khẩu, token hoặc dữ liệu nhạy cảm (`NFR-09`).

---

## 4. Quy ước Timezone (Bắt buộc)

- **Lưu trữ & Xử lý nội bộ (DB + Scheduler):** Luôn dùng **UTC** (`APP_TIMEZONE=UTC`, MySQL session `DB_TIMEZONE=+00:00`).
- **Hiển thị & Nhập liệu người dùng:** Quy đổi sang **`Asia/Ho_Chi_Minh`** (`config('app.display_timezone')`).
  - Ví dụ: Người dùng nhập `2026-12-25 17:00:00` (`Asia/Ho_Chi_Minh`) → lưu DB `2026-12-25 10:00:00` (`UTC`) → hiển thị lại `2026-12-25 17:00:00` (`Asia/Ho_Chi_Minh`).

---

## 5. Quy ước Bảo mật (Security Checklist)

1. **Mass Assignment:** Luôn khai báo `$fillable` rõ ràng trên Model; không truyền `$request->all()` vào `create()`/`update()`, chỉ dùng `$request->validated()`.
2. **SQL Injection & XSS:** Dùng Eloquent / query binding; trên Blade mặc định dùng `{{ $value }}`, tránh `{!! ... !!}` với dữ liệu người dùng (`NFR-03`).
3. **CSRF:** Mọi form `POST`/`PUT`/`PATCH`/`DELETE` đều phải có `@csrf`; mọi AJAX mutation gửi header `X-CSRF-TOKEN`.
4. **Tệp đính kèm riêng tư (`NFR-10`):** Lưu trên disk `local` (`storage/app/private`), kiểm tra MIME thực tế & kích thước tối đa (`10 MB`), tên file do server sinh, tải xuống qua Controller có kiểm tra Policy (không expose qua `public/storage`).
5. **Xuất Excel (`NFR-13`):** Áp dụng cùng Query Scope & bộ lọc với màn hình; xuất dữ liệu người dùng dưới dạng chuỗi văn bản (tránh Excel Formula Injection); không xuất cột nhạy cảm (`password`, `remember_token`, `session_version`).
6. **Audit Log Privacy (`NFR-09`):** Khi ghi `audit_logs.safe_metadata`, **bắt buộc dùng allowlist theo từng loại sự kiện** (chỉ ghi các trường ngữ cảnh tối thiểu được duyệt như `role`, `old_deadline`, `new_deadline`, `reason`). Tuyệt đối không dump toàn bộ `$request->all()` hay model vào `safe_metadata`; không bao giờ lưu mật khẩu plaintext, password hash, access/session/remember token, `APP_KEY` hoặc DB credential.
