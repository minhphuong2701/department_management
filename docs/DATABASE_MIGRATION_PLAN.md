# Workvia — Kế hoạch Migration & Thiết kế Database (Database Migration Plan)

> **Tài liệu nguồn (Source of Truth):**
> - `srs/srs.pdf` — Phiên bản **2.1** (20/12/2026)
> - `srs/sdd.pdf` — Phiên bản **2.0** (16/12/2026), Mục 5 & Mục 10
> - `srs/diagram.drawio.html` — Mô hình dữ liệu **2.1** (`ERD00`–`ERD04`, `CD01`–`CD07`)
>
> **Trạng thái hiện tại (W1-1.6 — Prompt 04):** Đã triển khai hoàn chỉnh **3 bảng nền tảng thuộc TV1** (`roles`, `users`, `audit_logs`), `RoleCode` enum, Models, `UserFactory`, `RoleSeeder`, `DevelopmentUserSeeder` và 22 automated tests. 14 bảng còn lại của **TV2–TV6** đang chờ các thành viên triển khai theo đúng thứ tự phụ thuộc bên dưới. Không tạo bảng `scheduler_runs`.

---

## 1. Database Overview

- **Hệ quản trị:** MySQL `8.0.x` / `8.4 LTS` (môi trường hiện tại: MySQL Community Server `8.0.46`).
- **Database local:** `workvia` (tài khoản riêng `workvia_user`, không dùng `root`).
- **Character Set / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`.
- **Storage Engine:** `InnoDB` (`ROW_FORMAT=DYNAMIC`, hỗ trợ đầy đủ FK, transaction, `SELECT ... FOR UPDATE`, CHECK constraint MySQL 8.0.16+).

---

## 2. Database Conventions (Đã xác nhận từ SDD 2.0 & ERD 2.1)

- **Primary Key:** `BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`).
- **Tên bảng:** `snake_case`, số nhiều (`department_tasks`, `meeting_participants`).
- **Tên cột & FK:** `snake_case`, khóa ngoại kết thúc bằng `_id` (`role_id`, `manager_employee_id`, `department_task_id`).
- **Trạng thái / Enum:** Lưu `VARCHAR(32)` (hoặc `VARCHAR(64)` cho `action`/`target_type`) kết hợp PHP Backed Enum + Form Request validation.
- **Thời gian:** Lưu **`DATETIME` theo chuẩn UTC** (`APP_TIMEZONE=UTC`, `DB_TIMEZONE=+00:00`), hiển thị `Asia/Ho_Chi_Minh`.
- **Không xóa vật lý lịch sử (`BR-09`):** Toàn bộ FK nghiệp vụ dùng `ON DELETE RESTRICT` (tuyệt đối không `CASCADE` xóa dữ liệu lịch sử).

---

## 3. Business Tables (17 bảng — Đã xác nhận từ ERD00–ERD04 2.1 & SDD 2.0)

| # | Bảng | Chủ sở hữu | Cột chính & Kiểu dữ liệu (ERD 2.1) | Nguồn thiết kế |
| :-: | :--- | :---: | :--- | :--- |
| 1 | `roles` | TV1 | `id`, `code VARCHAR(32) UQ`, `name VARCHAR(150)` | ERD01, SDD 5.1 |
| 2 | `users` | TV1 | `id`, `role_id FK`, `username VARCHAR(64) UQ`, `password VARCHAR(255)`, `is_active BOOL`, `must_change_password BOOL`, `session_version INT`, `remember_token`, timestamps | ERD01, SDD 5.1 |
| 3 | `audit_logs` | TV1 | `id`, `actor_user_id FK NULL`, `action VARCHAR(64)`, `target_type VARCHAR(64)`, `target_id BIGINT`, `safe_metadata JSON`, `created_at DATETIME` | ERD01, SDD 5.1 |
| 4 | `positions` | TV2 | `id`, `code VARCHAR(32) UQ`, `name VARCHAR(150)`, `is_active BOOL` | ERD01, SDD 5.1 |
| 5 | `departments` | TV2 | `id`, `code VARCHAR(32) UQ`, `name VARCHAR(150)`, `manager_employee_id FK NULL UQ`, `is_active BOOL` | ERD01, SDD 5.1 |
| 6 | `employees` | TV2 | `id`, `user_id FK NULL UQ`, `employee_code VARCHAR(32) UQ`, `full_name VARCHAR(150)`, `work_email VARCHAR(255)`, `phone VARCHAR(24) NULL`, `department_id FK`, `position_id FK`, `is_active BOOL` | ERD01, SDD 5.1 |
| 7 | `department_tasks` | TV3 | `id`, `department_id FK`, `created_by FK`, `title VARCHAR(255)`, `description TEXT`, `expected_result TEXT`, `priority VARCHAR(32)`, `start_at DATETIME`, `deadline_at DATETIME`, `status VARCHAR(32)`, `accepted_by FK NULL`, `accepted_at DATETIME NULL`, `issue_note TEXT NULL`, `completed_at DATETIME NULL` | ERD02, SDD 5.2 |
| 8 | `department_task_reports` | TV3 | `id`, `department_task_id FK U1`, `submitted_by FK`, `version_no INT U1`, `content TEXT`, `submitted_at DATETIME`, `reviewed_by FK NULL`, `decision VARCHAR(32) NULL`, `review_note TEXT NULL`, `reviewed_at DATETIME NULL` | ERD03, SDD 5.2 |
| 9 | `task_histories` | TV3 | `id`, `task_id FK NULL`, `department_task_id FK NULL`, `actor_user_id FK`, `action VARCHAR(64)`, `from_status VARCHAR(32) NULL`, `to_status VARCHAR(32) NULL`, `old_assignee_id FK NULL`, `new_assignee_id FK NULL`, `reason TEXT NULL`, `created_at DATETIME` | ERD02, SDD 5.2 |
| 10 | `tasks` | TV4 | `id`, `department_task_id FK`, `assigned_to FK`, `assigned_by FK`, `title VARCHAR(255)`, `description TEXT`, `priority VARCHAR(32)`, `start_at DATETIME`, `deadline_at DATETIME`, `progress_note TEXT NULL`, `status VARCHAR(32)`, `completed_at DATETIME NULL` | ERD02, SDD 5.2 |
| 11 | `task_submissions` | TV4 | `id`, `task_id FK U1`, `submitted_by FK`, `version_no INT U1`, `content TEXT`, `submitted_at DATETIME`, `reviewed_by FK NULL`, `decision VARCHAR(32) NULL`, `review_note TEXT NULL`, `reviewed_at DATETIME NULL` | ERD03, SDD 5.2 |
| 12 | `task_attachments` | TV4 | `id`, `submission_id FK NULL`, `report_id FK NULL`, `original_name VARCHAR(255)`, `storage_path VARCHAR(512) UQ`, `mime_type VARCHAR(120)`, `size_bytes BIGINT`, `uploaded_by FK` | ERD03, SDD 5.2 |
| 13 | `meetings` | TV5 | `id`, `organizer_id FK`, `title VARCHAR(255)`, `description TEXT`, `start_at DATETIME`, `end_at DATETIME`, `location_or_link VARCHAR(512)`, `status VARCHAR(32)`, `summary TEXT NULL`, `version_no INT`, `cancelled_at DATETIME NULL`, `completed_at DATETIME NULL` | ERD04, SDD 5.4 |
| 14 | `meeting_participants` | TV5 | `id`, `meeting_id FK U1`, `user_id FK U1`, `response_status VARCHAR(32)`, `responded_at DATETIME NULL`, `is_active_invite BOOL` | ERD04, SDD 5.4 |
| 15 | `announcements` | TV5 | `id`, `author_id FK`, `scope VARCHAR(32)`, `department_id FK NULL`, `title VARCHAR(255)`, `content TEXT`, `published_at DATETIME` | ERD04, SDD 5.3 |
| 16 | `notifications` | TV6 | `id`, `event_key VARCHAR(191) U1`, `user_id FK U1`, `title VARCHAR(255)`, `summary TEXT`, `target_type VARCHAR(64)`, `target_id BIGINT`, `read_at DATETIME NULL`, `created_at DATETIME` | ERD04, SDD 5.3 |
| 17 | `deadline_reminders` | TV6 | `id`, `target_type VARCHAR(32) U1`, `target_id BIGINT U1`, `recipient_id FK U1`, `reminder_type VARCHAR(32) U1`, `deadline_at DATETIME U1`, `event_key VARCHAR(191)`, `created_at DATETIME` | ERD04, SDD 5.5 |

*(Quyết định đã chốt: Giữ đúng 17 bảng nghiệp vụ theo ERD00 2.1; **không** tạo bảng `scheduler_runs`.)*

---

## 4. Laravel Infrastructure Tables

Phân biệt rõ với 17 bảng nghiệp vụ:
- `migrations`: Bảng hệ thống Laravel tự tạo để theo dõi lịch sử migration.
- `sessions` *(trong `0001_01_01_000000_create_users_table.php`)*: Giữ lại nếu nhóm chuyển `SESSION_DRIVER=database` về sau (hiện local đang dùng `file`).
- `cache`, `cache_locks` (`0001_01_01_000001_create_cache_table.php`): Giữ lại làm bảng hạ tầng tùy chọn (hiện local dùng `file`).
- `jobs`, `job_batches`, `failed_jobs` (`0001_01_01_000002_create_jobs_table.php`): Giữ lại làm bảng hạ tầng tùy chọn (V2 chạy `QUEUE_CONNECTION=sync`, không bắt buộc queue worker).
- **Loại bỏ:** `password_reset_tokens` (không dùng email reset; Admin cấp mật khẩu tạm theo `FR-07`).

---

## 5. Table Ownership (6 thành viên: TV1–TV6)

- **TV1 (Đã triển khai W1-1.6):** `roles`, `users`, `audit_logs`
- **TV2 (Chờ triển khai):** `departments`, `positions`, `employees`
- **TV3 (Chờ triển khai):** `department_tasks`, `department_task_reports`, `task_histories`
- **TV4 (Chờ triển khai):** `tasks`, `task_submissions`, `task_attachments`
- **TV5 (Chờ triển khai):** `meetings`, `meeting_participants`, `announcements`
- **TV6 (Chờ triển khai):** `notifications`, `deadline_reminders`

---

## 6. Migration Dependency Order

```mermaid
flowchart TD
    G1["Batch 1: roles, positions, departments (manager_employee_id nullable, chưa gắn FK)"]
    G2["Batch 2: users (FK role_id -> roles)"]
    G3["Batch 3: employees (FK user_id -> users, department_id -> departments, position_id -> positions)"]
    G4["Batch 4: ALTER departments ADD FK manager_employee_id -> employees (gỡ quan hệ vòng)"]
    G5["Batch 5: audit_logs, department_tasks, announcements, meetings"]
    G6["Batch 6: tasks, department_task_reports, meeting_participants, notifications, deadline_reminders"]
    G7["Batch 7: task_submissions, task_histories"]
    G8["Batch 8: task_attachments (FK submission_id, report_id)"]

    G1 --> G2 --> G3 --> G4 --> G5 --> G6 --> G7 --> G8
```

---

## 7. Foreign Key Dependencies (Tóm tắt)

- `users.role_id` → `roles.id`
- `employees.user_id` → `users.id` (nullable, unique)
- `employees.department_id` → `departments.id`
- `employees.position_id` → `positions.id`
- `departments.manager_employee_id` → `employees.id` (nullable, unique — thêm ở Batch 4)
- `audit_logs.actor_user_id` → `users.id` (nullable)
- `department_tasks.department_id` → `departments.id`; `created_by`, `accepted_by` (nullable) → `users.id`
- `tasks.department_task_id` → `department_tasks.id`; `assigned_to`, `assigned_by` → `users.id`
- `department_task_reports.department_task_id` → `department_tasks.id`; `submitted_by`, `reviewed_by` (nullable) → `users.id`
- `task_submissions.task_id` → `tasks.id`; `submitted_by`, `reviewed_by` (nullable) → `users.id`
- `task_histories.task_id` (nullable) → `tasks.id`; `department_task_id` (nullable) → `department_tasks.id`; `actor_user_id`, `old_assignee_id` (nullable), `new_assignee_id` (nullable) → `users.id`
- `task_attachments.submission_id` (nullable) → `task_submissions.id`; `report_id` (nullable) → `department_task_reports.id`; `uploaded_by` → `users.id`
- `meetings.organizer_id` → `users.id`; `meeting_participants.meeting_id` → `meetings.id`; `meeting_participants.user_id` → `users.id`
- `announcements.author_id` → `users.id`; `announcements.department_id` (nullable) → `departments.id`
- `notifications.user_id` → `users.id`
- `deadline_reminders.recipient_id` → `users.id`

---

## 8. Circular Dependencies

- **Quan hệ vòng duy nhất:** `departments.manager_employee_id` ↔ `employees.department_id`.
- **Giải pháp (xác nhận trong ERD01):**
  1. Tạo `departments` trước với `manager_employee_id UNSIGNED BIGINT NULL` (chưa gắn FK).
  2. Tạo `employees` với FK `department_id` → `departments.id`.
  3. Tạo migration bổ sung `add_manager_fk_to_departments_table` để thêm `UNIQUE` + `FOREIGN KEY (manager_employee_id) REFERENCES employees(id) ON DELETE RESTRICT`.
  4. Khi rollback (`down()`), drop FK trên `departments.manager_employee_id` trước khi drop bảng `employees` và `departments`.

---

## 9. Unique Constraints

| Bảng | Unique Constraint | Mục đích |
| :--- | :--- | :--- |
| `roles`, `positions`, `departments` | `UQ(code)` | Mã danh mục duy nhất |
| `users` | `UQ(username)` | Tên đăng nhập duy nhất |
| `employees` | `UQ(employee_code)`, `UQ(user_id)` | Mã nhân viên duy nhất; quan hệ `1:0..1` với `users` |
| `departments` | `UQ(manager_employee_id)` | Một nhân viên tối đa là trưởng 1 phòng |
| `task_submissions` | `U1(task_id, version_no)` | Số phiên bản nộp duy nhất trong mỗi công việc |
| `department_task_reports` | `U1(department_task_id, version_no)` | Số phiên bản báo cáo duy nhất trong mỗi nhiệm vụ |
| `task_attachments` | `UQ(storage_path)` | Đường dẫn lưu trữ riêng tư không trùng |
| `meeting_participants` | `U1(meeting_id, user_id)` | Không tạo lời mời trùng (`FR-47`) |
| `notifications` | `U1(event_key, user_id)` | Chống trùng thông báo theo sự kiện (`BR-13`) |
| `deadline_reminders` | `U1(target_type, target_id, recipient_id, reminder_type, deadline_at)` | Chống trùng nhắc hạn, cho phép nhắc lại khi đổi hạn (`BR-14`) |

---

## 10. Check Constraints (MySQL 8.0.16+ kết hợp Service Validation)

1. **`task_histories` (Exclusive Arc — ERD02):** Chính xác một trong `task_id` hoặc `department_task_id` khác NULL:
   `CHECK ((task_id IS NOT NULL AND department_task_id IS NULL) OR (task_id IS NULL AND department_task_id IS NOT NULL))`
2. **`task_attachments` (Exclusive Arc — ERD03):** Chính xác một trong `submission_id` hoặc `report_id` khác NULL:
   `CHECK ((submission_id IS NOT NULL AND report_id IS NULL) OR (submission_id IS NULL AND report_id IS NOT NULL))`
3. **`announcements` (Scope Consistency — ERD04):**
   `CHECK ((scope = 'COMPANY' AND department_id IS NULL) OR (scope = 'DEPARTMENT' AND department_id IS NOT NULL))`
4. **Khoảng thời gian (`BR-04`, `BR-12` — đề xuất bổ sung):**
   - `department_tasks`: `CHECK (deadline_at > start_at)`
   - `tasks`: `CHECK (deadline_at > start_at)`
   - `meetings`: `CHECK (end_at > start_at)`

---

## 11. Delete Rules

- Toàn bộ FK nghiệp vụ: **`ON DELETE RESTRICT`** (`->restrictOnDelete()`).
- Tuân thủ `BR-09`: Tuyệt đối không xóa vật lý nhân viên, phòng ban, nhiệm vụ, công việc, báo cáo, lịch họp hay thông báo đã phát sinh nghiệp vụ; sử dụng `is_active = false` hoặc trạng thái `CANCELLED`.

---

## 12. Index Strategy (SDD Mục 5.7)

- `employees(department_id, is_active)`
- `department_tasks(department_id, status, deadline_at)`
- `tasks(assigned_to, status, deadline_at)` và `tasks(department_task_id, status)`
- `meetings(start_at, end_at, status)`
- `meeting_participants(user_id, meeting_id)`
- `notifications(user_id, read_at, created_at)`
- `audit_logs(target_type, target_id, created_at)` *(đề xuất kỹ thuật cho tra cứu nhật ký)*
- `task_histories(task_id, created_at)` và `task_histories(department_task_id, created_at)` *(đề xuất kỹ thuật)*
- Lưu ý InnoDB `utf8mb4`: `task_attachments.storage_path VARCHAR(512) UQ` = `2048 bytes` ≤ giới hạn `3072 bytes` của MySQL 8.0 `ROW_FORMAT=DYNAMIC` (hợp lệ).

---

## 13. Timestamp Conventions

- Toàn bộ cột thời gian nghiệp vụ (`start_at`, `deadline_at`, `accepted_at`, `completed_at`, `submitted_at`, `reviewed_at`, `published_at`, `read_at`, `responded_at`, `cancelled_at`, `created_at`, `updated_at`) lưu theo **UTC** (`DATETIME`).
- Quy đổi `Asia/Ho_Chi_Minh` ↔ `UTC` thực hiện tại tầng Form Request / Presenter / Blade helper.

---

## 14. Default Laravel Migration Adjustments (Cho Prompt 04)

- **`0001_01_01_000000_create_users_table.php`:** Thay đổi để tạo bảng `roles` trước (hoặc tách migration `create_roles_table` chạy trước `users`), sửa bảng `users` theo đúng ERD01 (`role_id`, `username`, `password`, `is_active`, `must_change_password`, `session_version`, `remember_token`, timestamps), bỏ cột `name`, `email`, `email_verified_at` và bỏ bảng `password_reset_tokens`.
- **`notifications`:** **Không** dùng `php artisan notifications:table` (UUID JSON mặc định của Laravel) vì xung đột hoàn toàn với bảng `notifications` trong ERD04.

---

## 15. Model Adjustments (Cho Prompt 04)

- **`app/Models/User.php`:**
  - Cập nhật PHP 8 attribute `#[Fillable([...])]` (Laravel 13) theo cột ERD01 (`role_id`, `username`, `password`, `is_active`, `must_change_password`, `session_version`).
  - Giữ `#[Hidden(['password', 'remember_token'])]`.
  - Cập nhật `casts()`: bỏ `email_verified_at`, thêm `'is_active' => 'boolean'`, `'must_change_password' => 'boolean'`, `'session_version' => 'integer'`, `'password' => 'hashed'`.
  - Khai báo quan hệ `role(): BelongsTo` và `employee(): HasOne` (`1:0..1`).
  - Xóa trait `Notifiable` mặc định nếu không dùng Laravel built-in notifications để tránh nhầm lẫn với bảng `notifications` tùy biến.
- Tạo mới `app/Models/Role.php` và `app/Models/AuditLog.php` thuộc phạm vi TV1.

---

## 16. Factory Adjustments (Cho Prompt 04)

- **`database/factories/UserFactory.php`:**
  - Thay `name`, `email`, `email_verified_at` bằng `role_id`, `username`, `password`, `is_active`, `must_change_password`, `session_version`.
  - Bổ sung state helper: `inactive()`, `mustChangePassword()`, `forRole(RoleCode $code)`.

---

## 17. Seeder Strategy (Cho Prompt 04)

- `RoleSeeder`: Seed cố định 4 bản ghi `ADMIN`, `DIRECTOR`, `MANAGER`, `EMPLOYEE` bằng `updateOrCreate(['code' => ...])` (idempotent).
- `DatabaseSeeder`: Gọi `RoleSeeder` trước; sau đó seed tài khoản mẫu cho 4 vai trò (chỉ dùng cho môi trường `local`/demo, **không** dùng mật khẩu demo trên production — SDD 10.2).

---

## 18. Testing Database Isolation

- `phpunit.xml` hiện cấu hình `DB_CONNECTION=sqlite` và `DB_DATABASE=:memory:` giúp unit/feature test cơ bản không chạm vào DB `workvia` development.
- Theo SDD 10.1, các test tích hợp kiểm tra `CHECK` constraint, `UNIQUE` composite và `SELECT ... FOR UPDATE` cần chạy trên một **database MySQL test riêng** (vd: `workvia_test`) để bảo đảm hành vi khóa hàng khớp 100% với MySQL 8.

---

## 19. Cross-Module Dependencies

- **TV1 ↔ TV2:** `users.id` (`BIGINT UNSIGNED`) ↔ `employees.user_id` (`BIGINT UNSIGNED NULL UNIQUE`, FK `ON DELETE RESTRICT`); `Employee::user()` (`BelongsTo`) và `User::employee()` (`HasOne`, bổ sung sau khi TV2 tạo `Employee` model). `ADMIN`/`DIRECTOR` có thể không có hồ sơ; `MANAGER`/`EMPLOYEE` bắt buộc có hồ sơ (`BR-01`). Khi thay trưởng phòng (`FR-12`), phải đồng bộ `departments.manager_employee_id`, `users.role_id` của cả hai người **và vô hiệu hóa/cập nhật hiệu lực session (`session_version`)** cho tài khoản bị ảnh hưởng (phối hợp với tầng Authentication/Authorization).
- **TV3 ↔ TV4:** `task_histories` và `task_attachments` phục vụ chung cả `department_tasks`/`department_task_reports` (TV3) và `tasks`/`task_submissions` (TV4).
- **TV6 ↔ TV3/TV4/TV5:** `notifications` và `deadline_reminders` tham chiếu logic (`target_type`, `target_id`) tới `DEPARTMENT_TASK` / `TASK` / `MEETING`.

---

## 20. Pending Decisions (Đang chờ xác nhận trước Prompt 04)

1. **Cột `created_at` / `updated_at`:** ERD01–04 ghi rõ `created_at` trên các bảng log/lịch sử/thông báo (`audit_logs`, `task_histories`, `notifications`, `deadline_reminders`), không ghi tường minh `timestamps()` trên mọi bảng danh mục — cần chốt chuẩn bật `created_at` + `updated_at` cho các bảng thực thể chính (`roles`, `users`, `positions`, `departments`, `employees`, `department_tasks`, `tasks`, `meetings`, `announcements`).
2. **Bảng `scheduler_runs`:** SDD 5.5 ghi là *tùy chọn* và không có trong ERD00 (17 bảng) — cần chốt có tạo bảng này hay ghi nhật ký scheduler vào `audit_logs` / Laravel log.
3. **Chính sách `sessions` / `cache` / `jobs`:** Chốt giữ `SESSION_DRIVER=file`, `CACHE_STORE=file` trong quá trình dev local hay chuyển sang `database` khi chạy `migrate`.
4. **Cột `users.remember_token`:** Có cần hỗ trợ chức năng "Ghi nhớ đăng nhập" hay giữ cột mặc định của Laravel `Authenticatable`.
