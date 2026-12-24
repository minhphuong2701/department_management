# Workvia — Website quản lý phòng ban và quy trình nội bộ doanh nghiệp

Đồ án môn học Lập trình Web với PHP và Framework (kỳ 1 2026) — Nhóm 6 thành viên (`TV1`–`TV6`), thời gian triển khai 6 tuần.

---

## 1. Giới thiệu & Mục tiêu dự án

**Workvia** tập trung hóa cơ cấu tổ chức (phòng ban, chức vụ, nhân viên) và quy trình phối hợp nội bộ doanh nghiệp:
- **Giám đốc (`DIRECTOR`)** giao nhiệm vụ cấp phòng ban và là cấp xác nhận hoàn thành cuối cùng.
- **Trưởng phòng (`MANAGER`)** bắt buộc tiếp nhận nhiệm vụ, phân công công việc con cho nhân viên cùng phòng, nghiệm thu và gửi báo cáo.
- **Nhân viên (`EMPLOYEE`)** thực hiện công việc, nộp kết quả/minh chứng theo phiên bản và theo dõi tiến độ.
- **Quản trị viên (`ADMIN`)** cấp/quản trị tài khoản, tổ chức và theo dõi nhật ký kỹ thuật (không duyệt thay nghiệp vụ).
- Các phân hệ hỗ trợ: Lịch họp & RSVP, Thông báo chung, Notification cá nhân đồng bộ, Scheduler nhắc deadline mỗi giờ, Thống kê/Dashboard và Xuất Excel `.xlsx`.

---

## 2. Technology Stack

- **Backend:** PHP `8.4`, Laravel Framework `13.x`, Composer `2.x`, Eloquent ORM.
- **Frontend:** Laravel Blade (Server-side Rendering), Vite `7.x`, Node.js `26 LTS`, Tabler + Bootstrap 5 *(tích hợp ở giai đoạn UI)*.
- **Database:** MySQL Community Server `8.0+` / `8.4 LTS` (`utf8mb4` / `utf8mb4_unicode_ci`, lưu thời gian **UTC**, hiển thị `Asia/Ho_Chi_Minh`).
- **Testing & Quality:** PHPUnit `12.x`, Laravel Pint (`PSR-12`).
- **Dev Tooling (tùy chọn):** CodeGraph CLI/MCP (không phải runtime dependency — ứng dụng chạy và test bình thường khi chưa cài CodeGraph).

---

## 3. Architecture Overview

- **Laravel Fullstack — Modular Monolith:** Một repository, một ứng dụng Laravel, một cơ sở dữ liệu MySQL (không tách SPA/REST API riêng).
- **MVC + Service Layer:** Controller mỏng → Form Request validate → Policy kiểm quyền → Service xử lý nghiệp vụ & `DB::transaction()` → Eloquent Model → Blade View.
- Chi tiết kiến trúc và sơ đồ xem tại [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

---

## 4. Environment Requirements

- Windows 11 (PowerShell) hoặc macOS/Linux.
- PHP `8.4+` với các extensions: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `PDO`, `pdo_mysql`, `pdo_sqlite` *(cho PHPUnit SQLite in-memory)*, `session`, `tokenizer`, `xml`, `zip`, `intl`, `bcmath`.
- Composer `2.x`, Node.js `24+` / `26 LTS`, MySQL `8.0+`, Git `2.45+`.
- **Lưu ý Windows PowerShell:** Sử dụng `npm.cmd` thay cho `npm` nếu PowerShell chặn `npm.ps1` (không hạ thấp ExecutionPolicy toàn hệ thống).

---

## 5. Installation Guide

```powershell
# 1. Clone repository và chuyển nhánh develop
git clone https://github.com/minhphuong2701/department_management.git
cd department_management
git checkout develop

# 2. Cài đặt dependencies theo đúng lockfile
composer install
npm.cmd ci   # hoặc: npm ci (trên Git Bash / macOS / Linux)

# 3. Tạo file .env local và sinh APP_KEY
Copy-Item .env.example .env
php artisan key:generate
```

---

## 6. Database Setup

Hệ thống tách biệt rõ **3 môi trường dữ liệu**:

1. **Development Database (`workvia`):** MySQL local, tài khoản riêng `workvia_user` (chỉ cấp quyền trên `workvia.*`, không dùng `root`), điền thông tin vào `.env`.
2. **Testing Database nhanh (`sqlite :memory:`):** Cấu hình mặc định trong `phpunit.xml` cho `php artisan test`.
3. **MySQL Integration Testing Database (`workvia_testing`):** Database MySQL test cô lập với tài khoản riêng `workvia_test_user` (chỉ cấp quyền trên `workvia_testing.*`), cấu hình trong `.env.testing` (sao chép từ `.env.testing.example`).

Chi tiết câu lệnh SQL khởi tạo xem tại [docs/LOCAL_SETUP.md](docs/LOCAL_SETUP.md).

---

## 7. Migration & Seeder

```powershell
# Chạy migration trên database development workvia
php artisan migrate

# Seed 4 vai trò cố định (ADMIN, DIRECTOR, MANAGER, EMPLOYEE) — idempotent
php artisan db:seed --class=RoleSeeder
```

### Thiết lập DevelopmentUserSeeder an toàn (chỉ cho môi trường local)
`DevelopmentUserSeeder` chỉ chạy trong môi trường `local`/`testing`, **không** chứa mật khẩu mặc định công khai và **không** ghi đè tài khoản đã tồn tại. Để tạo tài khoản `admin` và `director` trên máy local, tự điền mật khẩu riêng của bạn vào `.env` local (file này đã được `.gitignore`):

```ini
DEV_ADMIN_PASSWORD=<mat_khau_rieng_may_local>
DEV_DIRECTOR_PASSWORD=<mat_khau_rieng_may_local>
```

Sau đó chạy:

```powershell
php artisan db:seed --class=DevelopmentUserSeeder
```

*(Tài khoản mẫu `MANAGER` và `EMPLOYEE` bắt buộc gắn hồ sơ `employees` theo `BR-01` nên sẽ được tích hợp cùng `OrganizationSeeder` của TV2.)*

---

## 8. Running Application

```powershell
# Terminal 1: Khởi chạy Laravel server (http://127.0.0.1:8000)
php artisan serve

# Terminal 2: Khởi chạy Vite dev server (hoặc npm.cmd run build để build tĩnh)
npm.cmd run dev
```

---

## 9. Automated Testing

Các automated test kế thừa `Tests\TestCase` đều đi qua lớp bảo vệ fail-fast `Tests\Support\TestingDatabaseGuard` (chạy trước `RefreshDatabase`, kiểm tra `APP_ENV`, từ chối `DB_URL` override và xác minh live `SELECT DATABASE()` / `CURRENT_USER()` khi dùng MySQL) nhằm ngăn chạy nhầm lệnh phá hủy lên `workvia`. *(Lưu ý: Guard chỉ bảo vệ các test kế thừa `Tests\TestCase`, không thay thế cẩn trọng khi chạy trực tiếp lệnh Artisan CLI ngoài phạm vi test.)*

```powershell
# Bộ test nhanh trên SQLite in-memory
php artisan test

# Bộ test tích hợp trên MySQL test riêng (yêu cầu đã cấu hình .env.testing & workvia_testing)
.\vendor\bin\phpunit.bat -c phpunit.mysql.xml
```

---

## 10. Git Workflow

- `main`: Nhánh ổn định cho demo & bàn giao (không push trực tiếp).
- `develop`: Nhánh tích hợp chung (chỉ merge qua Pull Request có review).
- `feature/<task-id>-<mo-ta>` / `fix/<task-id>-<mo-ta>`: Tạo từ `develop`.
- Chi tiết quy ước commit và xử lý conflict xem tại [docs/GIT_WORKFLOW.md](docs/GIT_WORKFLOW.md).

---

## 11. Documentation

- [AGENTS.md](AGENTS.md) — Quy tắc làm việc cho AI Coding Agents & CodeGraph Policy.
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — Kiến trúc tổng thể, request lifecycle và timezone UTC.
- [docs/CODING_CONVENTIONS.md](docs/CODING_CONVENTIONS.md) — PSR-12, Laravel conventions & Security checklist.
- [docs/DATABASE_MIGRATION_PLAN.md](docs/DATABASE_MIGRATION_PLAN.md) — Lược đồ 17 bảng, thứ tự migration và constraints.
- [docs/MODULE_OWNERSHIP.md](docs/MODULE_OWNERSHIP.md) — Phân công 6 thành viên & danh sách file dùng chung.
- [docs/LOCAL_SETUP.md](docs/LOCAL_SETUP.md) — Hướng dẫn chi tiết Windows PowerShell.
- [docs/CODEGRAPH.md](docs/CODEGRAPH.md) — Hướng dẫn công cụ CodeGraph (tùy chọn).
- **Tài liệu đặc tả (`srs/`):** Bộ tài liệu SRS/SDD/Diagram gốc được chia sẻ nội bộ nhóm và **không đưa lên repository public** (đã được loại trừ trong `.gitignore`).

---

## 12. Team Module Ownership (6 thành viên)

| Thành viên | Module phụ trách (Backend + Frontend) | Bảng sở hữu |
| :---: | :--- | :--- |
| **TV1** | Auth & System Foundation, Shared UI/Export, Audit Logs | `roles`, `users`, `audit_logs` |
| **TV2** | Organization & Dashboard (Departments, Positions, Employees) | `departments`, `positions`, `employees` |
| **TV3** | Department Tasks, Reports & Director Approval | `department_tasks`, `department_task_reports`, `task_histories` |
| **TV4** | Individual Tasks, Submissions, Review & Attachments | `tasks`, `task_submissions`, `task_attachments` |
| **TV5** | Meetings, Participants/RSVP & Announcements | `meetings`, `meeting_participants`, `announcements` |
| **TV6** | Personal Notifications & Deadline Reminder Scheduler | `notifications`, `deadline_reminders` |

---

## 13. Current Implementation Status

- **Trạng thái tổng thể `W1-1`:** **`IN PROGRESS`**
- **Đã hoàn thành giai đoạn nền tảng (`W1-1.1` đến `W1-1.6`):** Khởi tạo Laravel 13, cấu trúc thư mục & route modular cho 6 thành viên, cấu hình MySQL + UTC timezone, Database Foundation của TV1 (`roles`, `users`, `audit_logs`, `RoleCode`, `Role`/`User`/`AuditLog` models, `UserFactory`, `RoleSeeder`, `DevelopmentUserSeeder`, `DatabaseSeeder`), `TestingDatabaseGuard`, automated tests (SQLite & MySQL integration) và bộ tài liệu phát triển.
- **Các phần còn lại của `W1-1` & giai đoạn tiếp theo (chưa triển khai):** Authentication (Login/Logout/Password), Authorization (Middleware/Policy), Common Blade Layout & Shared Components (Tabler + Bootstrap 5), `AuditLogService`, tích hợp đủ 4 tài khoản mẫu cùng TV2 (`employees`), và toàn bộ module nghiệp vụ TV2–TV6.
