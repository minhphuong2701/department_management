# Workvia — Hướng dẫn sử dụng CodeGraph

> **CodeGraph** (`@colbymchenry/codegraph`) là công cụ lập chỉ mục và phân tích đồ thị mã nguồn (symbol, import, caller/callee, impact analysis) chạy hoàn toàn local qua SQLite. Công cụ này chỉ phục vụ phát triển và hỗ trợ AI Coding Agent; **ứng dụng Workvia vẫn chạy và kiểm thử bình thường trên máy thành viên chưa cài CodeGraph**.

---

## 1. Mục đích sử dụng trong Workvia

- Tìm nhanh class, method, route, migration, config và nơi tham chiếu trước khi sửa code.
- Thực hiện **impact analysis** trước khi đổi tên class/method, thay đổi cột DB (`users`, `employees`, `departments`...) hoặc sửa component dùng chung.
- Giảm nguy cơ sửa nhầm module của thành viên khác và tránh tạo trùng logic giữa 5 thành viên.

---

## 2. Cài đặt trên Windows (PowerShell)

Kiểm tra xem máy đã có CodeGraph chưa:

```powershell
Get-Command codegraph -ErrorAction SilentlyContinue
codegraph --version
```

Nếu chưa cài, cài toàn cục bằng `npm.cmd` (không thêm vào `package.json` hay `composer.json` của dự án):

```powershell
npm.cmd install -g @colbymchenry/codegraph
codegraph --version
```

*(Phiên bản đã xác minh trên môi trường TV1: **`1.6.7`**.)*

---

## 3. Cấu hình MCP Server cho Antigravity IDE

CodeGraph hỗ trợ cài đặt MCP Server chính thức cho Antigravity IDE:

```powershell
codegraph install --help
```

- Chỉ chọn target **Antigravity IDE** khi cài đặt; không ghi đè hoặc xóa các MCP Server khác đã có.
- Trên Antigravity IDE, tool MCP chính được cung cấp là **`codegraph_explore`** (nhận tham số `query` và `projectPath`).
- Khi đã chạy `codegraph init` trong thư mục dự án, MCP server sẽ nhận diện index `.codegraph/` ngay lập tức (nếu chưa nhận diện, tải lại cửa sổ Antigravity IDE).

---

## 4. Khởi tạo, kiểm tra & cập nhật Index

Chạy tại thư mục gốc `D:\Project\department_management`:

```powershell
# Khởi tạo index lần đầu
codegraph init

# Kiểm tra trạng thái & thống kê index
codegraph status

# Cập nhật index theo thay đổi mới nhất (nhanh)
codegraph sync

# Xây dựng lại toàn bộ index (chỉ dùng khi đổi cấu trúc lớn / đổi nhánh lớn / nghi ngờ index lệch)
codegraph index

# Xem danh sách file đang được index
codegraph files
```

- CodeGraph mặc định tôn trọng `.gitignore`, nên tự động loại trừ `vendor/`, `node_modules/`, `storage/logs/`, `public/build/`, `.git/`, `.env`, `srs/`.

---

## 5. Ví dụ truy vấn đã xác minh (CLI & MCP)

```powershell
# Tìm kiếm symbol (class, method, file, migration)
codegraph query "User"
codegraph query "Controller"

# Phân tích phạm vi ảnh hưởng trước khi sửa một class/symbol
codegraph impact "User"

# Tìm nơi gọi / import một symbol
codegraph callers "User"

# Tìm các symbol được gọi từ một class/method
codegraph callees "DatabaseSeeder"

# Khám phá ngữ cảnh tổng hợp (tương đương MCP codegraph_explore)
codegraph explore "User model UserFactory DatabaseSeeder"

# Tìm test bị ảnh hưởng bởi file vừa sửa
codegraph affected app/Models/User.php
```

---

## 6. Giới hạn khi phân tích Laravel

Laravel sử dụng nhiều cơ chế phân giải động tại runtime mà phân tích tĩnh có thể không thấy đủ cạnh (edge):

- **Service Container / Dependency Injection**, **Facades** (`DB::`, `Auth::`, `Route::`).
- **Eloquent dynamic properties & relationships**, static factory calls (`User::factory()->create(...)` — ví dụ thực tế `codegraph callees DatabaseSeeder` trả về `0` dù `codegraph callers User` vẫn bắt được `use App\Models\User;`).
- **Route Model Binding**, **Middleware aliases**, **Blade directives & `<x-...>` components**, **Event Listeners**.

**Nguyên tắc bắt buộc:**
- Luôn đối chiếu kết quả CodeGraph với source code thực tế, `php artisan route:list` và `php artisan test`.
- **Không bao giờ xóa code** chỉ vì CodeGraph không tìm thấy caller/reference.
- Không dùng CodeGraph để đọc tài liệu PDF hoặc Draw.io (`srs/`).

---

## 7. Xử lý khi CodeGraph không khả dụng & Quy tắc Git Ignore

- **Fallback:** Nếu CodeGraph CLI hoặc MCP chưa cài hoặc tạm lỗi, chuyển sang tìm kiếm/đọc source code trực tiếp và ghi nhận giới hạn trong báo cáo.
- **Git Ignore:** Thư mục local `.codegraph/` (chứa SQLite index và WAL cache máy cá nhân) **đã được thêm vào `.gitignore` (`/.codegraph/`)** — tuyệt đối không commit `.codegraph/` hay file cấu hình MCP cá nhân.
