# Workvia — Kiến trúc hệ thống (Architecture Guide)

> **Tài liệu nguồn (Source of Truth):** Mọi yêu cầu nghiệp vụ, thiết kế kỹ thuật và lược đồ dữ liệu chính thức nằm tại `srs/srs.pdf` (v2.1 — 20/12/2026), `srs/sdd.pdf` (v2.0 — 16/12/2026) và `srs/diagram.drawio.html` (44 trang UML & ERD v2.1). Tài liệu này hướng dẫn cách tổ chức và triển khai mã nguồn bám sát SDD cho nhóm 6 thành viên (TV1–TV6).

---

## 1. System Overview

**Workvia** là hệ thống web quản lý phòng ban và quy trình nội bộ doanh nghiệp theo mô hình **Laravel Fullstack — Modular Monolith**:

- **Một ứng dụng duy nhất:** Backend, Blade SSR và asset Vite nằm chung trong một repository (`D:\Project\department_management`). Không tách SPA (React/Vue/Inertia) và không dùng REST API riêng/JWT.
- **4 vai trò (Actors):** `ADMIN`, `DIRECTOR`, `MANAGER`, `EMPLOYEE` (xem chi tiết phạm vi quyền tại `srs/srs.pdf` Mục 2).
- **Ngoài phạm vi v2.0:** Không triển khai đơn từ nội bộ (`FR-32–38`), hộp thư nội bộ (`FR-52–54`, `FR-61–67`), tự đăng ký công khai, chat/video, email Internet hay đa doanh nghiệp.

---

## 2. Technology Stack

| Thành phần | Công nghệ / Phiên bản chốt | Trạng thái |
| :--- | :--- | :--- |
| Backend Runtime | PHP `8.4.x` (`8.4.29`), Composer `2.x` (`2.11.4`) | Đã cài đặt |
| Web Framework | Laravel Framework `13.x` (`13.48.0`) | Đã khởi tạo |
| Database / ORM | MySQL `8.0+` / `8.4 LTS` (`utf8mb4_unicode_ci`) + Eloquent ORM | Đang cấu hình (W1-1.4) |
| Frontend SSR & Build | Laravel Blade, Vite `7.x`, Node.js `26 LTS`, `npm.cmd` | Đã khởi tạo |
| UI & Visualization | Tabler + Bootstrap 5, Chart.js, FullCalendar | Dự kiến tích hợp giai đoạn UI |
| Excel & Testing | PhpSpreadsheet (đề xuất SDD), PHPUnit `12.x` | PHPUnit sẵn sàng; Excel dự kiến |

---

## 3. Architectural Pattern & Request Lifecycle

Kiến trúc áp dụng **MVC kết hợp Service Layer** (chi tiết trong `srs/sdd.pdf` Mục 1–3):

```mermaid
flowchart TD
    Browser["Browser (Blade + Bootstrap/Tabler + JS)"] -->|"HTTP + Session + CSRF"| Routes["routes/web.php -> routes/*.php"]
    Routes --> Middleware["Middleware (Auth, Active, ForcePasswordChange, SessionVersion)"]
    Middleware --> Controller["Controller (HTTP Orchestration)"]
    Controller --> Request["Form Request (Validation)"]
    Controller --> Policy["Policy / Gate (Resource & Scope Authorization)"]
    Controller --> Service["Service Layer (Business Rules + DB::transaction)"]
    Service --> Model["Eloquent Model & Query Scopes"]
    Service --> Notif["NotificationService (Same MySQL Transaction)"]
    Service --> Storage["Private Filesystem (storage/app/private)"]
    Model --> MySQL[("MySQL 8.x (workvia)")]
    Notif --> MySQL
    Scheduler["Laravel Scheduler (reminders:scan hourly)"] --> Service
```

### Trạng thái triển khai
- **Đã triển khai (W1-1.2 – W1-1.6):** Bộ khung Laravel 13, cấu trúc thư mục theo module, cấu hình MySQL/UTC timezone, **Database Foundation TV1** (`roles`, `users`, `audit_logs` migrations, `RoleCode` enum, `Role`/`User`/`AuditLog` models, `UserFactory`, `RoleSeeder`, `DevelopmentUserSeeder`, `DatabaseSeeder`) và 22 automated tests.
- **Dự kiến triển khai (theo SDD):** Migration/Model/Seeder 14 bảng còn lại của TV2–TV6, Authentication & Authorization (Prompt 06–07), các module nghiệp vụ TV2–TV6, Scheduler `reminders:scan`, xuất Excel `.xlsx` và tích hợp giao diện Tabler/Bootstrap.

---

## 4. Folder Structure

```text
app/
├── Console/Commands/       # Artisan commands (vd: reminders:scan)
├── Enums/                  # PHP Backed Enums (Role, Status, Priority, ReminderType...)
├── Exports/                # Lớp xuất Excel (.xlsx) theo bộ lọc & scope
├── Http/
│   ├── Controllers/        # Chia theo 8 nhóm: Auth, Admin, Organization, DepartmentTask, Task, Meeting, Notification, Dashboard
│   ├── Middleware/         # Kiểm tra phiên, trạng thái tài khoản, buộc đổi mật khẩu
│   └── Requests/           # Form Request chia theo module tương ứng
├── Models/                 # Eloquent Models (relationship, cast, scope)
├── Policies/               # Authorization theo đối tượng & phòng ban
├── Services/               # Business logic & DB::transaction theo module
└── Support/                # Tiện ích dùng chung nhỏ gọn (không lạm dụng)

resources/
├── views/                  # layouts/, components/{ui,forms}/, partials/, errors/, và thư mục view theo từng module
├── css/                    # app.css, components/, pages/
└── js/                     # app.js, components/, pages/

routes/
├── web.php                 # Entry point, require 8 file route module trong web middleware group
├── auth.php                # TV1: Đăng nhập, đăng xuất, đổi mật khẩu
├── admin.php               # TV1: Quản trị tài khoản, reset/khóa, audit log
├── organization.php        # TV2: Phòng ban, chức vụ, nhân viên, bổ nhiệm, điều chuyển
├── department-tasks.php    # TV3: Giao nhiệm vụ, tiếp nhận, báo cáo, xác nhận Director
├── tasks.php               # TV4: Công việc con, nộp kết quả, nghiệm thu, tệp đính kèm
├── meetings.php            # TV5: Lịch họp, lời mời, phản hồi RSVP, thông báo chung
├── notifications.php       # TV6: Notification cá nhân, chuông thông báo, số chưa đọc
├── dashboard.php           # TV2 (+ TV1 export): Dashboard, thống kê, báo cáo
└── console.php             # TV6: Lịch tác vụ Scheduler (reminders:scan)
```

> **Ghi chú đối chiếu SDD Mục 4:** SDD minh họa `routes/modules/*.php` và nhóm `Controllers/Employee`, `Controllers/Report`. Dự án đặt trực tiếp 8 file route trong `routes/` và gom `Organization` (gồm Department, Position, Employee) + `Dashboard` (gồm Dashboard & Statistics) + `Admin` để khớp chính xác ranh giới 6 thành viên (TV1–TV6) và giảm Git conflict.

---

## 5. Layer Responsibilities

| Tầng | Trách nhiệm | Tuyệt đối không làm |
| :--- | :--- | :--- |
| **Controller** | Nhận HTTP Request, gọi Form Request / Policy / Service, trả View / Redirect / JSON | Không chứa logic chuyển trạng thái, transaction hay query phức tạp |
| **Form Request** | Validate đầu vào, chuẩn hóa dữ liệu, thông báo lỗi tiếng Việt | Không thay thế Policy kiểm tra quyền trên đối tượng |
| **Policy** | Kiểm tra quyền theo vai trò + phòng ban + quan hệ bản ghi (`NFR-02`) | Không cho `ADMIN` bypass toàn cục thao tác nghiệp vụ (`BR-02`) |
| **Service** | Thực thi business rules, chuyển trạng thái tường minh, `DB::transaction()`, `lockForUpdate()`, gọi `NotificationService` | Không phụ thuộc `Illuminate\Http\Request`; không tạo `BaseService` thừa |
| **Model** | Eloquent relationship, Enum cast, query scope theo phạm vi | Không tạo lớp Generic Repository chỉ bọc lại `find()`/`save()` |
| **Middleware** | Xác thực, kiểm tra `is_active`, `must_change_password`, `session_version` | Không chứa nghiệp vụ đặc thù của từng module |
| **Blade View** | Hiển thị dữ liệu đã lọc, tái sử dụng layout & component | Không truy vấn DB trực tiếp; không dùng ẩn nút để thay thế phân quyền Backend |

---

## 6. Module Dependency

```mermaid
flowchart LR
    TV1["TV1: Auth, Account, Authorization, Audit, Shared UI & Export"]
    TV2["TV2: Organization & Dashboard"]
    TV3["TV3: Department Tasks"]
    TV4["TV4: Individual Tasks"]
    TV5["TV5: Meetings & Announcements"]
    TV6["TV6: Notifications & Deadline Reminders"]

    TV2 --> TV1
    TV3 --> TV1
    TV3 --> TV2
    TV4 --> TV1
    TV4 --> TV3
    TV5 --> TV1
    TV5 --> TV2
    TV6 --> TV1
    TV3 -. "gọi NotificationService" .-> TV6
    TV4 -. "gọi NotificationService" .-> TV6
    TV5 -. "gọi NotificationService" .-> TV6
```

---

## 7. Database, Auth, Authorization & Transaction Overview

- **Database (17 bảng nghiệp vụ theo ERD 2.1 / SDD 2.0 — không tạo `scheduler_runs`):**
  - TV1: `roles`, `users`, `audit_logs` *(đã triển khai W1-1.6)*
  - TV2: `departments`, `positions`, `employees`
  - TV3: `department_tasks`, `department_task_reports`, `task_histories`
  - TV4: `tasks`, `task_submissions`, `task_attachments`
  - TV5: `meetings`, `meeting_participants`, `announcements`
  - TV6: `notifications`, `deadline_reminders`
  - **Ràng buộc cốt lõi (SRS 2.1 / ERD 2.1):** `users` và `employees` tách riêng (`1:0..1`: `MANAGER` và `EMPLOYEE` bắt buộc có hồ sơ, `ADMIN` và `DIRECTOR` có thể không có hồ sơ); đăng nhập bằng `username` (không dùng `email`); không xóa vật lý dữ liệu đã phát sinh nghiệp vụ (`BR-09`, khóa ngoại `RESTRICT`).
- **Quy chuẩn Timezone (SDD 2.0 Mục 5 & 8.3, ERD 2.1):**
  - Ứng dụng và kết nối MySQL lưu thời gian theo **UTC** (`APP_TIMEZONE=UTC`, `DB_TIMEZONE=+00:00`).
  - Giao diện hiển thị và người dùng nhập theo giờ Việt Nam (**`Asia/Ho_Chi_Minh`**, `APP_DISPLAY_TIMEZONE=Asia/Ho_Chi_Minh`).
  - Scheduler (`reminders:scan`) xử lý mốc thời gian theo **UTC**.
- **Chi tiết thiết kế Migration:** Xem [docs/DATABASE_MIGRATION_PLAN.md](DATABASE_MIGRATION_PLAN.md).
- **Authentication (dự kiến theo SDD Mục 6.1):** Session-based, mật khẩu băm `bcrypt`/`Argon2id`, `must_change_password` cho lần đăng nhập đầu, `session_version` để vô hiệu phiên cũ ngay khi khóa/reset mật khẩu. Không có chức năng tự đăng ký.
- **Authorization (dự kiến theo SDD Mục 9):** Middleware + Policy + Query Scope ở Backend. Kiểm tra lại quyền bên trong transaction đối với các thao tác phê duyệt/nộp báo cáo.
- **Transaction Management (dự kiến theo SDD Mục 6.3 & 8.1):** Mọi thao tác thay đổi trạng thái, bổ nhiệm, nghiệm thu, nộp báo cáo, tạo nhắc hạn đều bọc trong `DB::transaction()` kèm `lockForUpdate()` và ghi `notifications` trong cùng transaction (rollback đồng bộ nếu lỗi — `NFR-11`).

---

## 8. Team Module Ownership

Xem phân công chi tiết từng FR/NFR, bảng dữ liệu, routes và views tại [docs/MODULE_OWNERSHIP.md](MODULE_OWNERSHIP.md).
