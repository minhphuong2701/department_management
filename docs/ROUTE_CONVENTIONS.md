# Workvia — Quy ước Định tuyến (Route Conventions)

> Tài liệu quy ước chính thức dành cho cả 6 thành viên (`TV1`–`TV6`) nhằm bảo đảm toàn bộ Named Route, URI, HTTP Method, Middleware và điều hướng Sidebar/Header khớp nhau khi tích hợp vào `develop`.
> **Căn cứ:** SRS 2.1, SDD 2.1, ERD 2.1 và source code thực tế trên `feature/W1-1-authentication`.

---

## 1. Mục đích

- Thống nhất cách đặt tên route, đường dẫn URI và HTTP method giữa 6 phân hệ.
- Giúp `sidebar.blade.php`, `header.blade.php`, `breadcrumbs.blade.php` và liên kết từ Notification hoạt động tự động ngay khi module của thành viên được merge.
- Tránh xung đột Git khi nhiều người cùng sửa `routes/web.php` và tránh bỏ sót kiểm tra bảo mật `auth` + `account.active`.

---

## 2. Quy tắc đặt tên Named Route

- Dùng chữ thường, phân tách từ bằng dấu gạch ngang (`kebab-case`), phân tách nhóm bằng dấu chấm (`.`):
  - Dạng chuẩn: `<resource>.<action>` (ví dụ: `departments.index`, `department-tasks.accept`).
  - Nhóm quản trị hệ thống của TV1 dùng tiền tố `admin.`: `admin.accounts.index`, `admin.audit-logs.index`.
- **Tên route là hợp đồng tích hợp:** Không tự ý đổi tên các route đã khai báo trong Sidebar/Header nếu chưa thống nhất với TV1 và nhóm.

---

## 3. Quy tắc đặt URI

- Dùng danh từ số nhiều, chữ thường, `kebab-case`: `/departments`, `/department-tasks`, `/audit-logs`.
- Tham số Route Model Binding đặt tên `camelCase` khớp tên biến trong Controller: `/department-tasks/{departmentTask}`.
- Route tĩnh (`/create`, `/reports`) **bắt buộc** khai báo **trước** route có tham số (`/{id}`) để tránh Laravel khớp nhầm.

---

## 4. Quy tắc HTTP Method

| Thao tác | HTTP Method | Ví dụ URI | Named Route |
|---|---|---|---|
| Danh sách | `GET` | `/departments` | `departments.index` |
| Form tạo mới | `GET` | `/departments/create` | `departments.create` |
| Lưu bản ghi mới | `POST` | `/departments` | `departments.store` |
| Xem chi tiết | `GET` | `/departments/{department}` | `departments.show` |
| Form chỉnh sửa | `GET` | `/departments/{department}/edit` | `departments.edit` |
| Cập nhật | `PATCH` | `/departments/{department}` | `departments.update` |
| Hành động nghiệp vụ | `POST` / `PATCH` | `/department-tasks/{departmentTask}/accept` | `department-tasks.accept` |
| Xóa (chỉ khi SRS cho phép) | `DELETE` | `/departments/{department}` | `departments.destroy` |

> **Lưu ý `BR-09`:** Không mặc định tạo xóa vật lý (`DELETE`) cho dữ liệu đã phát sinh lịch sử nghiệp vụ; dùng thao tác vô hiệu hóa (`PATCH .../deactivate` hoặc `POST .../cancel`) theo đúng SRS 2.1. Tuyệt đối **không dùng `GET`** cho thao tác làm thay đổi dữ liệu hoặc đăng xuất (`POST /logout`).

---

## 5. Quy tắc Middleware

### Convention hiện tại (đã triển khai ở Prompt 07–08)
Mọi route nghiệp vụ sau đăng nhập của `TV2`–`TV6` **bắt buộc** dùng:

```php
Route::middleware(['auth', 'account.active'])
    ->group(function (): void {
        // Business routes
    });
```

- **`auth`**: Xác nhận đã có phiên đăng nhập hợp lệ (chưa đăng nhập → chuyển về `route('login')`).
- **`account.active`** (`App\Http\Middleware\EnsureAccountState`):
  1. Kiểm tra tài khoản còn tồn tại và `is_active = true`.
  2. Kiểm tra vai trò thuộc `RoleCode` hợp lệ.
  3. So khớp `session('auth.session_version')` với `users.session_version` (thu hồi phiên cũ tức thì khi khóa tài khoản hoặc đổi/reset mật khẩu).
  4. Chặn truy cập nghiệp vụ nếu `must_change_password = true` (đẩy về `route('password.edit')`).
- **Policy**: Kiểm tra quyền trên từng đối tượng cụ thể (`Gate::authorize(...)`).
- **`role:...`** (`App\Http\Middleware\EnsureUserHasRole`, đã triển khai ở **Prompt 09**): Kiểm tra vai trò của người dùng theo `RoleCode` (hỗ trợ nhiều vai trò theo quan hệ OR, ví dụ `role:ADMIN`, `role:DIRECTOR,MANAGER`; fail-closed trả HTTP 403 nếu thiếu quyền hoặc cấu hình sai). Xem chi tiết tại `docs/AUTHORIZATION_GUIDELINES.md`.

---

## 6. Bảng Route theo từng Module (Đối chiếu thực tế)

**Chú thích trạng thái:**
- `IMPLEMENTED_LOCAL`: Đã triển khai trên nhánh hiện tại (`feature/W1-1-authentication`).
- `IMPLEMENTED_REMOTE`: Đã có trên nhánh remote của đồng đội, **chưa merge vào `develop`**.
- `PLANNED`: Chưa triển khai, đã chốt tên theo SRS 2.1 / SDD 2.1 / Sidebar.

| Module | TV | Method | URI | Named Route | Controller Action | Middleware | Vai trò | Trạng thái | Ghi chú |
|---|---|---|---|---|---|---|---|---|---|
| Root | TV1 | `GET` | `/` | — | Closure (`routes/web.php`) | `web` | Guest / All | `IMPLEMENTED_LOCAL` | Redirect guest → `login`, auth → `dashboard.index`/`home`/`password.edit` |
| Auth | TV1 | `GET` | `/login` | `login` | `LoginController@show` | `web`, `guest` | Guest | `IMPLEMENTED_LOCAL` | `FR-01` |
| Auth | TV1 | `POST` | `/login` | `login.store` | `LoginController@login` | `web`, `guest` | Guest | `IMPLEMENTED_LOCAL` | `FR-05`, Rate limit 5/60s |
| Auth | TV1 | `POST` | `/logout` | `logout` | `LoginController@logout` | `web`, `auth` | All Auth | `IMPLEMENTED_LOCAL` | `FR-05`, chỉ chấp nhận `POST` |
| Auth | TV1 | `GET` | `/home` | `home` | `LoginController@home` | `web`, `auth`, `account.active` | All Auth | `IMPLEMENTED_LOCAL` | Trang fallback khi `dashboard.index` chưa tồn tại |
| Auth | TV1 | `GET` | `/password` | `password.edit` | `PasswordController@edit` | `web`, `auth`, `account.active` | All Auth | `IMPLEMENTED_LOCAL` | `FR-06` (bắt buộc & chủ động) |
| Auth | TV1 | `PATCH` | `/password` | `password.update` | `PasswordController@update` | `web`, `auth`, `account.active` | All Auth | `IMPLEMENTED_LOCAL` | `FR-06`, tăng `session_version` |
| Auth | TV1 | `GET` | `/password/change-required` | `password.notice` | `LoginController@passwordNotice` | `web`, `auth`, `account.active` | All Auth | `IMPLEMENTED_LOCAL` | Redirect tương thích → `password.edit` |
| Admin | TV1 | `GET` | `/admin/accounts` | `admin.accounts.index` | *(Chưa triển khai)* | `auth`, `account.active` | `ADMIN` | `PLANNED` | `FR-04`, `FR-07`, `FR-09` (`W2-1`) |
| Admin | TV1 | `GET` | `/admin/audit-logs` | `admin.audit-logs.index` | *(Chưa triển khai)* | `auth`, `account.active` | `ADMIN` | `PLANNED` | `NFR-09` (`W3-1`) |
| Dashboard | TV2 | `GET` | `/dashboard` | `dashboard.index` | *(Chưa triển khai)* | `auth`, `account.active` | All Auth | `PLANNED` | `FR-02`; khi có, Sidebar & Login tự ưu tiên thay `home` |
| Organization | TV2 | `GET` | `/departments` | `departments.index` | *(Chưa triển khai)* | `auth`, `account.active` | Theo Policy | `PLANNED` | `FR-10`, `FR-13` |
| Organization | TV2 | `GET` | `/employees` | `employees.index` | *(Chưa triển khai)* | `auth`, `account.active` | Theo Policy | `PLANNED` | `FR-14`–`FR-18` |
| Organization | TV2 | `GET` | `/positions` | `positions.index` | *(Chưa triển khai)* | `auth`, `account.active` | `ADMIN`, `DIRECTOR` | `PLANNED` | `FR-11` |
| Reports | TV2 | `GET` | `/reports` | `reports.index` | *(Chưa triển khai)* | `auth`, `account.active` | All Auth (theo scope) | `PLANNED` | `FR-42`–`FR-45`, `FR-58`–`FR-60` |
| Dept Tasks | TV3 | `GET` | `/department-tasks` | `department-tasks.index` | `DepartmentTaskController@index` | `auth` *(cần thêm `account.active`)* | `DIRECTOR`, `MANAGER` | `IMPLEMENTED_REMOTE` | Có trên `origin/W2-3` (`FR-19`–`FR-21`) |
| Dept Tasks | TV3 | `GET`/`POST` | `/department-tasks/create`, `/department-tasks`, `/{departmentTask}`, `/{departmentTask}/accept` | `department-tasks.{create,store,show,accept}` | `DepartmentTaskController` | `auth` *(cần thêm `account.active`)* | `DIRECTOR` / `MANAGER` | `IMPLEMENTED_REMOTE` | `origin/W2-3` đang dùng `POST .../accept` (SDD 2.1 trang 10) |
| Dept Reports | TV3 | `GET` | `/department-tasks/reports` | `department-tasks.reports.index` | *(Chưa triển khai)* | `auth`, `account.active` | `DIRECTOR`, `MANAGER` | `PLANNED` | `FR-22`, `FR-23` |
| Tasks | TV4 | `GET` | `/tasks` | `tasks.index` | *(Chưa triển khai)* | `auth`, `account.active` | `DIRECTOR`, `MANAGER`, `EMPLOYEE` | `PLANNED` | `FR-24`–`FR-31` |
| Meetings | TV5 | `GET` | `/meetings` | `meetings.index` | *(Chưa triển khai)* | `auth`, `account.active` | All Auth | `PLANNED` | `FR-46`–`FR-51` |
| Announcements | TV5 | `GET` | `/announcements` | `announcements.index` | *(Chưa triển khai)* | `auth`, `account.active` | All Auth (đăng: Admin/Dir/Mgr) | `PLANNED` | `FR-39` |
| Notifications | TV6 | `GET` | `/notifications` | `notifications.index` | `NotificationController@index` | `auth` *(cần thêm `account.active`)* | All Auth (chính chủ) | `IMPLEMENTED_REMOTE` | Có trên `origin/feature/W1-6-notifications-foundation` (`FR-41`) |

---

## 7. Quy tắc liên kết Sidebar & Fallback Tổng quan

- `resources/views/partials/sidebar.blade.php` dùng `Route::has($item['route'])`:
  - Route đã tồn tại → render `<a href="{{ route(...) }}">`.
  - Route chưa tồn tại → render `<span class="nav-link disabled" aria-disabled="true" title="Chức năng đang được phát triển">` (tuyệt đối không dùng `href="#"`).
- Riêng mục **Tổng quan** ưu tiên `dashboard.index`, nếu chưa có thì tự fallback sang `home`.

---

## 8. Quy tắc sử dụng Blade `route()`

```blade
{{-- ĐÚNG: luôn dùng named route --}}
<a href="{{ route('department-tasks.index') }}" class="btn btn-primary">Danh sách</a>

{{-- ĐÚNG: khi liên kết tới module khác có thể chưa merge --}}
@if (Route::has('notifications.index'))
    <a href="{{ route('notifications.index') }}">Thông báo</a>
@endif

{{-- ĐÚNG: form thay đổi dữ liệu luôn có @csrf và @method khi cần --}}
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    @method('PATCH')
</form>
```

---

## 9. Quy tắc xác định Menu Active

- Dùng `request()->routeIs(...)` theo named route, không so sánh URL chuỗi cứng.
- Nếu có route con cùng tiền tố (ví dụ `department-tasks.reports.*` nằm dưới `department-tasks.*`), khai báo `'exclude_active'` để bảo đảm mỗi trang chỉ có **tối đa 1 mục** `aria-current="page"`.

---

## 10. Quy tắc tạo Route File theo Module

Mỗi thành viên chỉ sửa file route thuộc sở hữu của mình (đã được `routes/web.php` tự động `require`):
- TV1: `routes/auth.php`, `routes/admin.php`
- TV2: `routes/organization.php`, `routes/dashboard.php`
- TV3: `routes/department-tasks.php`
- TV4: `routes/tasks.php`
- TV5: `routes/meetings.php` *(và `announcements` trong cùng file hoặc phối hợp trước khi thêm file vào `routes/web.php`)*
- TV6: `routes/notifications.php`

---

## 11. Quy tắc xử lý Redirect

- Không hardcode URL ngoài; dùng `redirect()->route(...)` hoặc `AuthenticationService::resolveSafeIntendedUrl()`.
- Không để intended URL chuyển hướng sang domain ngoài hoặc vượt qua điều kiện `must_change_password = true`.

---

## 12. Quy tắc phân quyền phía Server

- Ẩn/hiện menu trên Sidebar **chỉ là UX**, không phải bảo mật (`NFR-02`).
- Mọi Controller action thay đổi hoặc xem dữ liệu nghiệp vụ phải kiểm tra quyền bằng Policy (`Gate::authorize(...)`) và query scope theo vai trò/phòng ban.

---

## 13. Hướng dẫn kiểm tra Route

```powershell
# Xem danh sách route của ứng dụng (bỏ qua vendor):
php artisan route:list --except-vendor

# Lọc theo tên hoặc đường dẫn:
php artisan route:list --name=password
```

---

## 14. Checklist trước khi tạo Pull Request

- [ ] Toàn bộ route nghiệp vụ nằm trong `Route::middleware(['auth', 'account.active'])`.
- [ ] Named route khớp bảng mục 6 (và khớp `sidebar.blade.php` nếu có menu tương ứng).
- [ ] Không trùng tên route, không đặt route `/{id}` trước route tĩnh (`/create`, `/reports`).
- [ ] Form thay đổi trạng thái dùng `POST`/`PATCH`/`DELETE` kèm `@csrf` (không dùng `GET`).
- [ ] Đã chạy `php artisan route:list --except-vendor` và `php artisan test` PASS.

---

## 15. Các điểm chưa thống nhất cần nhóm xác nhận

1. **Middleware trên nhánh TV3 (`origin/W2-3`) & TV6 (`origin/feature/W1-6-notifications-foundation`):** Hiện mới dùng `middleware('auth')`; cần thống nhất bổ sung `'account.active'` khi tích hợp vào `develop`.
2. **HTTP Method cho `department-tasks.accept`:** SDD 2.1 trang 10 và `origin/W2-3` đang dùng `POST /department-tasks/{departmentTask}/accept` (giữ thống nhất `POST` như SDD 2.1, không bắt buộc đổi sang `PATCH` nếu cả nhóm đồng thuận).
3. **File route của `announcements` (TV5):** Hiện `routes/web.php` có `routes/meetings.php` (chưa có `routes/announcements.php`); TV5 có thể đặt route `announcements.*` trong `routes/meetings.php` hoặc thống nhất với TV1 để thêm `routes/announcements.php`.
