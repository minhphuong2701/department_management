# Workvia — Hệ thống Quản lý Phòng ban và Quy trình Nội bộ Doanh nghiệp

## 1. Giới thiệu

**Workvia** là ứng dụng web fullstack phục vụ quản lý cơ cấu tổ chức phòng ban, phân công và theo dõi nhiệm vụ nội bộ doanh nghiệp theo quy trình phân cấp (Giám đốc → Trưởng phòng → Nhân viên).

Hệ thống áp dụng kiến trúc **Laravel Fullstack Modular Monolith** (MVC kết hợp Service Layer, Server-side Rendering bằng Blade).

---

## 2. Công nghệ sử dụng

- **Backend:** PHP 8.4, Laravel 13.x, Eloquent ORM, Session-based Authentication, Laravel Policy & Middleware.
- **Database:** MySQL 8.x (`utf8mb4_unicode_ci`), SQLite (`:memory:`) cho kiểm thử nhanh.
- **Frontend:** Laravel Blade, Tabler Core 1.8.6, Tabler Icons Webfont 3.62.0, Bootstrap 5 (đi kèm Tabler), Vite 7, Axios.
- **Kiểm thử & Chất lượng mã nguồn:** PHPUnit 12, Laravel Pint (PSR-12).

---

## 3. Yêu cầu môi trường

- PHP >= 8.4 (đầy đủ extensions: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json`).
- Composer 2.x.
- Node.js >= 20 và npm (trên Windows PowerShell sử dụng `npm.cmd` nếu chính sách ExecutionPolicy hạn chế script `.ps1`).
- MySQL Server 8.x.
- Git.

---

## 4. Hướng dẫn clone và cài đặt

```bash
git clone https://github.com/minhphuong2701/department_management.git
cd department_management

composer install
npm.cmd ci
copy .env.example .env
php artisan key:generate
```

---

## 5. Cấu hình `.env` và MySQL

Tạo hai database riêng biệt trên MySQL local với charset `utf8mb4` và collation `utf8mb4_unicode_ci`:

- `workvia` — cơ sở dữ liệu phát triển (development).
- `workvia_testing` — cơ sở dữ liệu kiểm thử tự động (tài khoản riêng `workvia_test_user` chỉ có quyền trên `workvia_testing`).

Cấu hình các biến cơ bản trong `.env`:

```env
APP_NAME=Workvia
APP_ENV=local
APP_TIMEZONE=UTC
APP_DISPLAY_TIMEZONE=Asia/Ho_Chi_Minh

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=workvia
DB_USERNAME=workvia_user
DB_PASSWORD=<mat_khau_mysql_local>
DB_TIMEZONE=+00:00

# Mật khẩu tài khoản mẫu khi chạy seeder ở môi trường local (không commit lên Git)
DEV_ADMIN_PASSWORD=
DEV_DIRECTOR_PASSWORD=
DEV_ORGANIZATION_USER_PASSWORD=
```

> **Quy ước múi giờ:** Toàn bộ thời gian trong database và xử lý backend dùng **UTC** (`APP_TIMEZONE=UTC`, `DB_TIMEZONE=+00:00`). Dữ liệu nhập từ người dùng và hiển thị giao diện dùng `Asia/Ho_Chi_Minh`.

---

## 6. Chạy Migration và Seeder an toàn

```bash
# Tạo/cập nhật bảng dữ liệu theo thứ tự phụ thuộc
php artisan migrate

# Chạy dữ liệu mẫu (RoleSeeder chạy mọi môi trường; các seeder mẫu chỉ chạy ở local/testing)
php artisan db:seed
```

> **Cảnh báo:** Không chạy `php artisan migrate:fresh` hoặc `php artisan db:wipe` trên cơ sở dữ liệu đang chứa dữ liệu cần bảo toàn.

---

## 7. Chạy Laravel và Vite

Mở hai cửa sổ terminal:

```bash
# Terminal 1: Khởi chạy máy chủ Laravel
php artisan serve

# Terminal 2: Biên dịch tài nguyên Frontend (dev mode)
npm.cmd run dev
```

Để build bản production cho kiểm tra:

```bash
npm.cmd run build
```

---

## 8. Hướng dẫn chạy kiểm thử

Hệ thống được bảo vệ bởi `Tests\Support\TestingDatabaseGuard` — chỉ cho phép chạy kiểm thử trên SQLite `:memory:` hoặc MySQL `workvia_testing` với tài khoản `workvia_test_user`, ngăn tuyệt đối việc tác động vào database `workvia`.

```bash
# Chạy toàn bộ bộ test trên SQLite :memory:
php artisan test

# Chạy thứ tự ngẫu nhiên để kiểm tra tính độc lập của test
.\vendor\bin\phpunit.bat --order-by=random

# Chạy kiểm thử tích hợp trên MySQL workvia_testing (yêu cầu file .env.testing local)
.\vendor\bin\phpunit.bat -c phpunit.mysql.xml

# Kiểm tra chuẩn định dạng PSR-12 bằng Laravel Pint
.\vendor\bin\pint.bat --test
```

---

## 9. Cấu trúc thư mục chính

```text
app/
├── Enums/              # RoleCode, DepartmentTaskStatus, TaskStatus
├── Exceptions/         # InvalidSessionVersionException
├── Http/
│   ├── Controllers/    # Auth/, Task/ (Controller mỏng, gọi Request + Policy + Service)
│   ├── Middleware/     # EnsureAccountState, EnsureUserHasRole
│   └── Requests/       # Form Request validation và thông báo lỗi tiếng Việt
├── Models/             # Role, User, AuditLog, Position, Department, Employee,
│                       # DepartmentTask, DepartmentTaskReport, TaskHistory,
│                       # Task, TaskSubmission, TaskAttachment
├── Policies/           # DepartmentTaskPolicy (kiểm tra quyền theo vai trò & phạm vi)
└── Services/           # Auth/, Task/ (nghiệp vụ, DB::transaction, lockForUpdate)
database/
├── factories/          # UserFactory
├── migrations/         # Theo thứ tự phụ thuộc TV1 -> TV2 -> TV3 -> TV4
└── seeders/            # RoleSeeder, DevelopmentUserSeeder, OrganizationSeeder,
                        # DepartmentTaskSeeder, TaskSeeder
resources/
├── css/                # app.css (Tabler + Workvia theme), auth.css
├── js/                 # app.js, bootstrap.js (Axios CSRF), auth.js
└── views/
    ├── layouts/        # app.blade.php (Main), guest.blade.php (Auth)
    ├── partials/       # sidebar, header, breadcrumbs, footer
    ├── components/     # ui/ (alert, badge, card, empty-state, modal, page-header),
    │                   # forms/ (input, select, textarea)
    ├── auth/           # login, change-password
    ├── department-tasks/ # index, create, show
    └── errors/         # 403
routes/
├── web.php             # Nạp các file route theo module
├── auth.php            # Đăng nhập, đăng xuất, đổi mật khẩu
└── department-tasks.php # Nhiệm vụ phòng ban
```

---

## 10. Quy ước phát triển Laravel Fullstack

- **Controller:** Mỏng, chỉ tiếp nhận HTTP request, gọi Form Request / `Gate::authorize` / Service và trả về View hoặc Redirect.
- **Form Request:** Chịu trách nhiệm validate dữ liệu đầu vào với thông báo lỗi tiếng Việt rõ ràng; không tin tưởng ID người thao tác hay trạng thái do client gửi lên.
- **Service:** Xử lý nghiệp vụ, chuyển trạng thái tường minh, dùng `DB::transaction()` và `lockForUpdate()` khi cập nhật trạng thái nhạy cảm.
- **Model:** Khai báo `#[Fillable]` an toàn (không cho mass-assign `role_id`, `is_active`, `must_change_password`, `session_version`), typed Eloquent relationships, Enum casts và Query Scopes dùng chung.
- **Không xóa vật lý** bản ghi đã có lịch sử nghiệp vụ (ưu tiên `is_active = false` và `restrictOnDelete`).

---

## 11. Quy ước đặt tên Route và sử dụng Blade Layout

- **Route naming:** Chuẩn RESTful theo module (`department-tasks.index`, `department-tasks.create`, `department-tasks.store`, `department-tasks.show`, `department-tasks.accept`, ...).
- **Blade Layout:** Mọi trang nội bộ phải kế thừa `@extends('layouts.app')` và tái sử dụng các component dùng chung `<x-ui.*>`, `<x-forms.*>`.
- **Sidebar:** Tự động kiểm tra `Route::has(...)` cho các module chưa tích hợp và ẩn menu theo vai trò; không nạp Bootstrap CDN hay Tailwind riêng trong view con.

---

## 12. Quy ước phân quyền

Hệ thống có 4 vai trò cố định (`App\Enums\RoleCode`): `ADMIN`, `DIRECTOR`, `MANAGER`, `EMPLOYEE`.

- **Middleware bắt buộc cho route nội bộ:** `['auth', 'account.active', 'role:...']`.
  - `account.active` (`EnsureAccountState`): xác minh tài khoản đang hoạt động (`is_active`), kiểm tra `session_version` chống dùng lại phiên cũ và ép đổi mật khẩu khi `must_change_password = true`.
  - `role:...` (`EnsureUserHasRole`): kiểm tra vai trò ở lớp route, fail-closed `403`.
- **Policy bắt buộc ở backend:** Mọi hành động trên bản ghi phải gọi Policy kiểm tra phạm vi phòng ban/quyền sở hữu. `ADMIN` không mặc định vượt qua (bypass) các bước phê duyệt hoặc tiếp nhận nghiệp vụ.
- **Kiểm thử phân quyền:** Sử dụng trait `Tests\Concerns\InteractsWithAuthenticatedUsers` (`$this->actingAsActiveUser($user)`) để đồng bộ `session_version` thực tế.

---

## 13. Quy trình Git và Pull Request

- Không push trực tiếp lên `main` hoặc `develop`.
- Tạo nhánh feature/fix từ nhánh tích hợp hoặc `develop`, đặt tên rõ phạm vi (`feature/...`, `fix/...`, `chore/...`).
- Sử dụng Conventional Commits (`feat(...)`, `fix(...)`, `test(...)`, `refactor(...)`, `chore(...)`, `merge(...)`).
- Không commit `.env`, `.env.testing`, `vendor/`, `node_modules/`, `public/build/`, mật khẩu hay dữ liệu nhạy cảm.
- Chạy đầy đủ `php artisan test`, `npm.cmd run build` và `pint --test` trước khi tạo Pull Request.

---

## 14. Các module đã tích hợp thực tế

| Module | Phạm vi đã tích hợp | Trạng thái |
| --- | --- | --- |
| **Nền tảng & Xác thực (TV1)** | Database Foundation (`roles`, `users`, `audit_logs`), Đăng nhập/Đăng xuất, Đổi mật khẩu & Bắt buộc đổi mật khẩu, `EnsureAccountState`, `EnsureUserHasRole`, Common Layout Tabler & Shared Components | Đã tích hợp |
| **Tổ chức (TV2)** | Migrations, Models (`Position`, `Department`, `Employee`, `User::employee`), `OrganizationSeeder` (CRUD & Dashboard thuộc giai đoạn tiếp theo) | Đã tích hợp nền tảng |
| **Nhiệm vụ phòng ban (TV3)** | Migrations (`department_tasks`, `department_task_reports`, `task_histories`), Giao nhiệm vụ (`FR-19`), Tiếp nhận bắt buộc (`FR-20`), Chuẩn hóa múi giờ & điều kiện phòng ban, Giao diện Tabler (Báo cáo & xác nhận cuối thuộc giai đoạn tiếp theo) | Đã tích hợp giao & tiếp nhận |
| **Công việc cá nhân (TV4)** | Migrations (`tasks`, `task_submissions`, `task_attachments`, FK `task_histories.task_id`), Enum `TaskStatus`, Models, `AttachmentStorage`, `TaskSeeder` (Controller, Policy & Blade Views thuộc giai đoạn tiếp theo) | Đã tích hợp nền tảng dữ liệu |
| **Lịch họp & Thông báo chung (TV5)** | Migrations & Models `meetings`, `meeting_participants` (Announcements, Controller, Policy & Blade Views thuộc giai đoạn tiếp theo) | Đã tích hợp nền tảng lịch họp |
| **Thông báo & Nhắc hạn (TV6)** | Migrations (`notifications`, `deadline_reminders`), Enums, Models, `NotificationService`, `NotificationController`, giao diện `/notifications` tích hợp chuông thông báo trên Header (Scheduler & nút đánh dấu đã đọc thuộc giai đoạn tiếp theo) | Đã tích hợp nền tảng & giao diện |
