# Workvia — Phân công sở hữu Module (Module Ownership)

> Mọi thành viên chịu trách nhiệm **cả Backend (Controller, Request, Service, Policy, Model/Test) và Frontend (Blade View, JS/CSS của module)** trong phạm vi mình phụ trách.

---

## 1. Bảng phân chia trách nhiệm 6 thành viên

| Member | Module | FR / NFR (theo SRS 2.1) | Tables (theo ERD 2.1 / SDD 2.0) | Routes | Views |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TV1** | Auth & System Foundation: Setup, Auth, Authorization, Account, Session, Shared UI/Export, Audit Logs | `FR-01`, `FR-03`–`FR-09`, `FR-58`–`FR-60` *(shared export utility)*; `NFR-01`, `NFR-02`, `NFR-03`, `NFR-08`, `NFR-09`, `NFR-13` | `roles`, `users`, `audit_logs` | `routes/web.php`, `routes/auth.php`, `routes/admin.php` | `layouts/`, `components/`, `partials/`, `errors/`, `auth/`, `admin/` |
| **TV2** | Organization & Dashboard: Departments, Positions, Employees, Manager Appointment, Dashboard & Statistics | `FR-02`, `FR-10`–`FR-18`, `FR-42`–`FR-45`, `FR-58`–`FR-60` *(org/report exports)*; `NFR-04`, `NFR-05`, `NFR-07` | `departments`, `positions`, `employees` | `routes/organization.php`, `routes/dashboard.php` | `organization/`, `dashboard/` |
| **TV3** | Department Tasks: Assignment, Mandatory Acceptance, Tracking, Reports, Director Approval, History | `FR-19`–`FR-23`; `BR-04`, `BR-06`, `BR-08`, `BR-09`, `BR-10`; `NFR-05` | `department_tasks`, `department_task_reports`, `task_histories` | `routes/department-tasks.php` | `department-tasks/` |
| **TV4** | Individual Tasks: Task CRUD, Execution, Submission Versions, Manager Review/Revision, Private Attachments | `FR-24`–`FR-31`; `BR-04`, `BR-05`, `BR-08`, `BR-09`; `NFR-02`, `NFR-10` | `tasks`, `task_submissions`, `task_attachments` | `routes/tasks.php` | `tasks/` |
| **TV5** | Meetings & Announcements: Calendar, Meeting Participants, RSVP, Company & Department Announcements | `FR-39`, `FR-46`–`FR-51`; `BR-11`, `BR-12`; `NFR-05`, `NFR-11` | `meetings`, `meeting_participants`, `announcements` | `routes/meetings.php` | `meetings/` |
| **TV6** | Notifications & Deadline Reminders: Personal Notifications, Bell, Unread Counter, Hourly Scheduler | `FR-40`, `FR-41`, `FR-55`–`FR-57`; `BR-13`, `BR-14`; `NFR-11`, `NFR-12` | `notifications`, `deadline_reminders` | `routes/notifications.php`, `routes/console.php` | `notifications/` |

---

## 2. File dùng chung & Phối hợp chỉnh sửa

Các file dưới đây ảnh hưởng trực tiếp tới toàn nhóm; **không tự ý sửa ngoài phạm vi task** khi chưa trao đổi và thống nhất với TV1 (Technical Lead):

- **Khởi tạo & Cấu hình:** `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `bootstrap/app.php`, `config/app.php`, `config/database.php`, `.env.example`, `.gitignore`.
- **Routes & Seeders/Models trung tâm:** `routes/web.php` (mỗi thành viên chỉ thêm route trong file `routes/<module>.php` của mình), `database/seeders/DatabaseSeeder.php`, `app/Models/User.php`.
- **Layout & Shared UI:** `resources/views/layouts/*`, `resources/views/components/*`, `resources/views/partials/*`.
- **Shared Services / Utilities:**
  - `NotificationService` (TV6 xây dựng interface/contract sớm để TV3, TV4 và TV5 gọi trong cùng `DB::transaction()`).
  - Shared Excel Export Utility (`app/Exports/`, TV1 cung cấp chuẩn chung, TV2/TV3/TV4 gọi theo Query Scope).
  - `AuditLogService` (TV1 cung cấp để các module ghi nhận thao tác quan trọng theo `NFR-09`).
- **Database Schema chung (theo SRS 2.1 & ERD 2.1):**
  - Quan hệ vòng giữa `departments.manager_employee_id` ↔ `employees.department_id` (TV2) và liên kết `employees.user_id` (`BIGINT UNSIGNED NULL UNIQUE`, FK `ON DELETE RESTRICT`) ↔ `users.id` (`BIGINT UNSIGNED`) (TV1 + TV2 phối hợp: `MANAGER`/`EMPLOYEE` bắt buộc có hồ sơ; `ADMIN`/`DIRECTOR` có thể không có hồ sơ; khi thay trưởng phòng phải cập nhật đồng thời `manager_employee_id`, `users.role_id` của cả hai người **và phối hợp xử lý hiệu lực session `session_version`** với tầng Auth/Authorization).
  - Thay đổi hạn/nội dung công việc ghi vào `audit_logs.safe_metadata` (`BR-08`, ERD02) bên cạnh `task_histories`.

---

## 3. Nguyên tắc tránh Git Conflict

1. Chỉ chỉnh sửa thư mục Controller, Request, Service, View, Route và Test thuộc module của mình.
2. Khi cần bổ sung quan hệ trên Model thuộc module khác (ví dụ thêm relation trên `User` hoặc `DepartmentTask`), tạo PR nhỏ rõ ràng hoặc phối hợp với chủ sở hữu Model đó.
3. Luôn tách migration theo từng bảng/quan hệ rõ ràng; tuyệt đối không sửa file migration đã được merge vào `develop`.
4. Đồng bộ `develop` thường xuyên trước khi bắt đầu mỗi task mới.
