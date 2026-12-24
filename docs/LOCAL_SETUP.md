# Workvia — Hướng dẫn cài đặt môi trường Local (Windows PowerShell)

> Dành cho thành viên mới thiết lập môi trường phát triển dự án **Workvia** trên Windows 11.

---

## 1. Yêu cầu phiên bản công cụ

| Công cụ | Phiên bản yêu cầu | Lệnh kiểm tra (PowerShell) |
| :--- | :--- | :--- |
| PHP | `8.4.x` (tối thiểu `8.3+`, khuyến nghị `8.4.29`) | `php -v` |
| Composer | `2.x` (`2.11+`) | `composer --version` |
| Node.js | `26.x Active LTS` (hoặc `24.x LTS`) | `node -v` |
| npm | `11.x` (dùng `npm.cmd` trên PowerShell) | `npm.cmd -v` |
| MySQL Server | `8.0.x` hoặc `8.4 LTS` (port `3306`) | `mysql --version` |
| Git | `2.45+` | `git --version` |

> **Lưu ý PowerShell:** Không hạ thấp `ExecutionPolicy` hệ thống nếu `npm -v` báo lỗi `PSSecurityException`; hãy dùng **`npm.cmd`** (`npm.cmd ci`, `npm.cmd run dev`, `npm.cmd run build`).

### PHP Extensions bắt buộc
Kiểm tra bằng `php -m`: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `PDO`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`, `intl`, `bcmath`.

---

## 2. Clone repository & chuyển nhánh `develop`

```powershell
git clone https://github.com/minhphuong2701/department_management.git
cd department_management
git checkout develop
git pull origin develop
```

---

## 3. Cài đặt Dependencies

```powershell
# Backend (dùng đúng phiên bản trong composer.lock)
composer install

# Frontend (dùng đúng phiên bản trong package-lock.json)
npm.cmd ci
```

> Không chạy `composer update` hoặc `npm audit fix --force` trừ khi cả nhóm thống nhất.

---

## 4. Tạo `.env` và sinh `APP_KEY`

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Mở file `.env` (file này đã được `.gitignore`) và điền thông tin kết nối MySQL local của bạn:

```ini
APP_TIMEZONE=UTC
APP_DISPLAY_TIMEZONE=Asia/Ho_Chi_Minh

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=workvia
DB_USERNAME=workvia_user
DB_PASSWORD=<mat_khau_local_cua_ban>
DB_TIMEZONE=+00:00
```

---

## 5. Tạo Database & User MySQL (Chạy trong MySQL Workbench hoặc MySQL CLI)

Khuyến nghị tạo tài khoản riêng `workvia_user` chỉ có quyền trên database `workvia` (không dùng tài khoản `root` trong `.env`):

```sql
CREATE DATABASE IF NOT EXISTS workvia
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'workvia_user'@'localhost' IDENTIFIED BY 'THAY_BANG_MAT_KHAU_MANH';
CREATE USER IF NOT EXISTS 'workvia_user'@'127.0.0.1' IDENTIFIED BY 'THAY_BANG_MAT_KHAU_MANH';

GRANT ALL PRIVILEGES ON workvia.* TO 'workvia_user'@'localhost';
GRANT ALL PRIVILEGES ON workvia.* TO 'workvia_user'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Kiểm tra kết nối từ Laravel (truy vấn chỉ đọc):

```powershell
php artisan tinker --execute="dump(DB::select('SELECT 1 AS ok'), DB::select('SELECT DATABASE() AS db'));"
```

> **Lưu ý migration & seeder (W1-1.6):** Nền tảng TV1 (`roles`, `users`, `audit_logs`) đã sẵn sàng. Sau khi xác minh kết nối `workvia`, có thể chạy `php artisan migrate` và `php artisan db:seed --class=RoleSeeder`. Để tạo tài khoản dev (`admin`, `director`), đặt `DEV_ADMIN_PASSWORD` và `DEV_DIRECTOR_PASSWORD` trong `.env` local (không commit) rồi chạy `php artisan db:seed --class=DevelopmentUserSeeder`. Để chạy PHPUnit (`sqlite :memory:`), cần bật `extension=pdo_sqlite` trong `php.ini`. Giữ `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`.

---

## 6. Chạy ứng dụng, Vite và Test

```powershell
# Terminal 1: Chạy Laravel server (http://127.0.0.1:8000)
php artisan serve

# Terminal 2: Chạy Vite dev server (hoặc build tĩnh)
npm.cmd run dev
# Hoặc kiểm tra build production:
npm.cmd run build

# Chạy bộ kiểm thử PHPUnit nhanh (SQLite in-memory, được bảo vệ bởi TestingDatabaseGuard)
php artisan test

# (Tùy chọn) Chạy PHPUnit tích hợp trên MySQL test riêng workvia_testing:
# 1. Tạo DB workvia_testing & user workvia_test_user (chỉ cấp quyền trên workvia_testing.*)
# 2. Copy-Item .env.testing.example .env.testing và điền DB_PASSWORD local
# 3. Chạy: .\vendor\bin\phpunit.bat -c phpunit.mysql.xml
```

---

## 7. Xử lý nhanh các lỗi môi trường thường gặp

- **`npm.ps1 cannot be loaded (PSSecurityException)`:** Dùng `npm.cmd` thay cho `npm`.
- **`CommandNotFoundException` cho `php` / `composer` / `mysql`:** Kiểm tra lại User PATH và khởi động lại VS Code / PowerShell.
- **`SQLSTATE[HY000] [1045] Access denied`:** Kiểm tra lại `DB_USERNAME`, `DB_PASSWORD`, host (`127.0.0.1` vs `localhost`) và đã chạy `FLUSH PRIVILEGES;` chưa.
- **Port `8000` bị chiếm:** Chạy trên cổng khác, ví dụ `php artisan serve --port=8001`.
- **CodeGraph (tùy chọn):** Xem [docs/CODEGRAPH.md](CODEGRAPH.md) nếu muốn dùng phân tích đồ thị mã nguồn; ứng dụng không phụ thuộc CodeGraph để chạy hay test.
