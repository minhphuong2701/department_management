# Workvia — Hướng dẫn Phân quyền (Authorization Guidelines)

> Tài liệu quy ước chính thức dành cho cả 6 thành viên (`TV1`–`TV6`) về cơ chế kiểm soát quyền truy cập (RBAC + Resource Policy) của dự án **Workvia**.
> **Căn cứ:** SRS 2.1 (`FR-08`, `BR-01`, `BR-02`, `NFR-02`), SDD 2.1 (mục 3, 6, 7, 9), ERD 2.1 (`roles`, `users`).

---

## 1. Mục tiêu Authorization

- Đảm bảo **mọi yêu cầu truy cập dữ liệu và thao tác nghiệp vụ** đều được kiểm tra quyền ở phía máy chủ (`NFR-02`).
- Ngăn chặn truy cập trái vai trò, truy cập chéo phòng ban (IDOR) và leo thang đặc quyền.
- Thống nhất cách viết Route Middleware, Policy, Blade `@can` và Feature Test giữa 6 thành viên.

---

## 2. Phân biệt Authentication và Authorization

- **Authentication (Xác thực — "Bạn là ai?"):** Do `auth` + `account.active` (`EnsureAccountState`) đảm nhiệm — kiểm tra phiên đăng nhập, tài khoản đang hoạt động (`is_active`), `RoleCode` hợp lệ, `session_version` khớp DB và `must_change_password`.
- **Authorization (Phân quyền — "Bạn được làm gì?"):** Do `role` (`EnsureUserHasRole`) + **Laravel Policy** + **Query Scope** đảm nhiệm.

---

## 3. Kiến trúc phân quyền của Workvia (5 lớp)

1. **`auth`**: Chặn Guest → redirect `route('login')`.
2. **`account.active`** (`EnsureAccountState`): Chặn tài khoản khóa, phiên hết hạn (`session_version`), hoặc chưa đổi mật khẩu tạm.
3. **`role:...`** (`EnsureUserHasRole`): Chặn người dùng không thuộc nhóm vai trò được phép vào module → trả HTTP **403**.
4. **Laravel Policy** (`Gate::authorize(...)`): Kiểm tra quyền trên từng bản ghi cụ thể (chủ sở hữu, đúng phòng ban, đúng trạng thái nghiệp vụ) → trả HTTP **403**.
5. **Query Scope**: Lọc danh sách/tìm kiếm/báo cáo/xuất Excel chỉ trả về dữ liệu trong phạm vi được phép.

> **Nguyên tắc `BR-02`:** `ADMIN` là vai trò quản trị hệ thống, **KHÔNG** có `Gate::before()` bypass toàn cục và **KHÔNG** thay thế `DIRECTOR`/`MANAGER` phê duyệt hoặc nghiệm thu nghiệp vụ.

---

## 4. Bốn vai trò cố định (`App\Enums\RoleCode`)

| Enum Case | Backed Value | Nhãn hiển thị | Trách nhiệm chính (SRS 2.1) |
|---|---|---|---|
| `RoleCode::ADMIN` | `ADMIN` | Quản trị viên | Cấp & quản lý tài khoản, phòng ban, chức vụ, nhân viên, bổ nhiệm trưởng phòng, xem thống kê tổng hợp & nhật ký kỹ thuật |
| `RoleCode::DIRECTOR` | `DIRECTOR` | Giám đốc | Giao nhiệm vụ phòng ban, theo dõi toàn doanh nghiệp, xác nhận báo cáo cuối / yêu cầu bổ sung, tổ chức họp toàn DN/liên phòng |
| `RoleCode::MANAGER` | `MANAGER` | Trưởng phòng | Bắt buộc tiếp nhận nhiệm vụ phòng, tạo/phân công/nghiệm thu công việc con, nộp báo cáo lên Giám đốc, tổ chức họp trong phòng |
| `RoleCode::EMPLOYEE` | `EMPLOYEE` | Nhân viên | Xem hồ sơ bản thân, thực hiện & nộp kết quả công việc được giao, phản hồi lời mời họp, xem thông báo cá nhân |

> Tuyệt đối **không hardcode `role_id` (`1, 2, 3, 4`)** và **không đọc vai trò từ input của client**.

---

## 5. Ma trận phân quyền chính thức theo SRS 2.1

**Ký hiệu:** `ALLOW` (được phép), `DENY` (từ chối), `OWN` (dữ liệu của chính mình), `DEPARTMENT` (phạm vi phòng ban của mình), `ASSIGNED` (được giao/được mời), `CONDITIONAL` (phụ thuộc trạng thái/điều kiện nghiệp vụ), `NEEDS_CONFIRMATION` (cần nhóm/giảng viên chốt thêm).

| Module | Action | ADMIN | DIRECTOR | MANAGER | EMPLOYEE | Phạm vi dữ liệu | FR / BR | TV | Trạng thái |
|---|---|---|---|---|---|---|---|---|---|
| Dashboard | Xem tổng quan | ALLOW | ALLOW | ALLOW | ALLOW | Theo vai trò | FR-02 | TV2 | `PLANNED` |
| Đổi mật khẩu | Đổi mật khẩu cá nhân | OWN | OWN | OWN | OWN | Chính chủ | FR-06 | TV1 | `IMPLEMENTED` |
| Quản lý tài khoản | Xem, tạo, reset, khóa/mở | ALLOW | DENY | DENY | DENY | Toàn hệ thống | FR-04,07,09 | TV1 | `PLANNED` |
| Nhật ký hoạt động | Xem nhật ký kỹ thuật | ALLOW | DENY | DENY | DENY | Toàn hệ thống | NFR-09 | TV1 | `PLANNED` |
| Phòng ban | Tạo, sửa, vô hiệu hóa, bổ nhiệm TP | ALLOW | DENY | DENY | DENY | Toàn hệ thống | FR-10,12; BR-03 | TV2 | `PLANNED` |
| Phòng ban | Xem cơ cấu tổ chức | ALLOW | ALLOW | DEPARTMENT | DEPARTMENT | Theo phạm vi | FR-13 | TV2 | `PLANNED` |
| Chức vụ | Tạo, cập nhật danh mục | ALLOW | DENY | DENY | DENY | Toàn hệ thống | FR-11 | TV2 | `PLANNED` |
| Chức vụ | Xem danh mục | ALLOW | ALLOW | DENY *(xem trên hồ sơ NV được phép)* | DENY *(xem trên hồ sơ NV được phép)* | Toàn hệ thống | FR-11 | TV2 | `PLANNED` |
| Nhân viên | Tạo, sửa tổ chức, điều chuyển, nghỉ việc | ALLOW | DENY | DENY | DENY | Toàn hệ thống | FR-14,15,17,18 | TV2 | `PLANNED` |
| Nhân viên | Tra cứu danh sách / hồ sơ | ALLOW | ALLOW | DEPARTMENT | OWN / Danh bạ | Theo phạm vi | FR-15,16 | TV2 | `PLANNED` |
| Nhiệm vụ phòng ban | Giao nhiệm vụ mới | DENY | ALLOW | DENY | DENY | Toàn DN | FR-19; BR-02 | TV3 | `IMPLEMENTED_REMOTE` |
| Nhiệm vụ phòng ban | Xem danh sách / chi tiết | DENY | ALLOW | DEPARTMENT | DENY *(xem qua việc con)* | Toàn DN / Phòng | FR-21; BR-02 | TV3 | `IMPLEMENTED_REMOTE` |
| Tiếp nhận nhiệm vụ | Xác nhận tiếp nhận (bắt buộc, không từ chối) | DENY | DENY | CONDITIONAL (`DEPARTMENT`) | DENY | Phòng mình | FR-20; BR-10 | TV3 | `IMPLEMENTED_REMOTE` |
| Công việc con | Tạo, sửa, đổi người, hủy | DENY | DENY | CONDITIONAL (`DEPARTMENT`) | DENY | Phòng mình (`IN_PROGRESS`) | FR-24,25,31; BR-05,06 | TV4 | `PLANNED` |
| Công việc con | Xem danh sách / chi tiết | DENY | ALLOW | DEPARTMENT | ASSIGNED | Theo phạm vi | FR-26 | TV4 | `PLANNED` |
| Nộp kết quả công việc | Bắt đầu, cập nhật tiến độ, nộp / nộp lại | DENY | DENY | DENY | CONDITIONAL (`ASSIGNED`) | Việc được giao | FR-27,28,30; BR-05 | TV4 | `PLANNED` |
| Nghiệm thu công việc | Phê duyệt / Yêu cầu sửa | DENY | DENY | CONDITIONAL (`DEPARTMENT`) | DENY | Phòng mình (`SUBMITTED`) | FR-29; BR-05 | TV4 | `PLANNED` |
| Báo cáo nhiệm vụ | Nộp báo cáo / bổ sung báo cáo | DENY | DENY | CONDITIONAL (`DEPARTMENT`) | DENY | Phòng mình | FR-22; BR-06 | TV3 | `PLANNED` |
| Phê duyệt báo cáo | Xác nhận hoàn thành / Yêu cầu bổ sung | DENY | CONDITIONAL | DENY | DENY | Toàn DN (`PENDING_DIRECTOR`) | FR-23; BR-06 | TV3 | `PLANNED` |
| Lịch họp | Tạo, sửa, hủy, hoàn thành | DENY | ALLOW (DN/liên phòng) | DEPARTMENT (trong phòng) | DENY | Theo người tổ chức | FR-46,50,51; BR-11 | TV5 | `PLANNED` |
| Lịch họp | Xem & phản hồi lời mời (RSVP) | ASSIGNED | OWN / ASSIGNED | OWN / ASSIGNED | ASSIGNED | Được mời / tổ chức | FR-48,49; BR-11,12 | TV5 | `PLANNED` |
| Thông báo chung | Đăng thông báo | ALLOW (DN) | ALLOW (DN) | DEPARTMENT | DENY | Theo phạm vi | FR-39 | TV5 | `PLANNED` |
| Thông báo chung | Xem thông báo | ALLOW | ALLOW | DEPARTMENT / DN | DEPARTMENT / DN | Theo phạm vi | FR-39 | TV5 | `PLANNED` |
| Thông báo cá nhân | Xem & đánh dấu đã đọc | OWN | OWN | OWN | OWN | Chính chủ | FR-40,41; BR-13 | TV6 | `IMPLEMENTED_REMOTE` |
| Thống kê & Báo cáo | Xem số liệu | ALLOW (Tổng hợp) | ALLOW (Toàn DN) | DEPARTMENT | OWN | Theo phạm vi | FR-42–45 | TV2 | `PLANNED` |
| Xuất Excel | Xuất `.xlsx` theo bộ lọc | ALLOW (Quản trị) | ALLOW (Toàn DN) | DEPARTMENT | OWN | Khớp màn hình | FR-58–60; BR-15 | TV1/TV2 | `PLANNED` |

---

## 6–9. Cách sử dụng `auth`, `account.active` và `role` Middleware

```php
// 1. Route chỉ dành cho 1 vai trò (UPPERCASE khớp RoleCode backed values)
Route::middleware(['auth', 'account.active', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        // ...
    });

// 2. Route cho nhiều vai trò theo quan hệ OR
Route::middleware(['auth', 'account.active', 'role:DIRECTOR,MANAGER'])
    ->prefix('department-tasks')
    ->name('department-tasks.')
    ->group(function (): void {
        // ...
    });
```

- **Fail-closed:** `role` không truyền tham số hoặc truyền tên vai trò sai chính tả (ví dụ `role:admin` chữ thường, `role:SUPERADMIN`) sẽ bị từ chối bằng HTTP **403**.
- **Thứ tự bắt buộc:** luôn đặt `auth` → `account.active` → `role:...` để Guest được redirect về `/login`, tài khoản khóa/chưa đổi mật khẩu tạm được xử lý trước khi kiểm tra vai trò.

---

## 10–15. Laravel Policy, Phạm vi dữ liệu, Controller & Form Request

- **Khi nào dùng Policy:** Bất kỳ thao tác nào phụ thuộc vào **phòng ban**, **chủ sở hữu bản ghi** hoặc **trạng thái nghiệp vụ** (ví dụ `DepartmentTaskPolicy::accept`, `TaskPolicy::submit`, `NotificationPolicy::markAsRead`).
- **Tự động khám phá Policy (Laravel 13):** Đặt `App\Policies\<Model>Policy` tương ứng với `App\Models\<Model>` (ví dụ `DepartmentTaskPolicy` cho `DepartmentTask`) — Laravel tự động nhận diện mà không cần đăng ký thủ công.
- **Kiểm tra trong Controller (ví dụ minh họa):**
  ```php
  public function show(DepartmentTask $departmentTask): View
  {
      Gate::authorize('view', $departmentTask);
      // ...
  }
  ```
- **Kiểm tra trong Form Request:** Có thể kiểm tra quyền sơ bộ trong `authorize()` (như `$this->user()?->hasRole(RoleCode::DIRECTOR)`), nhưng **không thay thế** Policy đối tượng trong Controller/Service.

---

## 16–18. Blade `@can`, Sidebar & Trang lỗi HTTP 403

- **Blade `@can` / `@cannot` (chỉ để cải thiện UX, không thay thế kiểm tra backend):**
  ```blade
  @can('create', \App\Models\DepartmentTask::class)
      <a href="{{ route('department-tasks.create') }}" class="btn btn-primary">Giao nhiệm vụ</a>
  @endcan
  ```
- **Sidebar (`resources/views/partials/sidebar.blade.php`):** Ẩn menu không thuộc vai trò; menu thuộc vai trò nhưng chưa có route hiển thị disabled an toàn kèm tooltip.
- **HTTP 403:** Request web trả `resources/views/errors/403.blade.php` với HTTP status `403` (không lộ stack trace, SQL hay tên tài nguyên bí mật); request JSON (`Accept: application/json`) trả HTTP `403` JSON `{"message": "..."}`.

---

## 19–20. Shared Authentication Test Helper (`actingAsActiveUser`)

Vì mọi route nghiệp vụ đều dùng `account.active` (kiểm tra `auth.session_version`), khi viết Feature Test hãy sử dụng trait `Tests\Concerns\InteractsWithAuthenticatedUsers`:

```php
use App\Models\User;
use Tests\Concerns\InteractsWithAuthenticatedUsers;

class NotificationTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    public function test_user_can_view_own_notifications(): void
    {
        $user = User::factory()->employee()->mustChangePassword(false)->create();

        $this->actingAsActiveUser($user)
            ->get(route('notifications.index'))
            ->assertOk();
    }
}
```

- `actingAsActiveUser()` chỉ nạp `auth.session_version` khớp với `$user->session_version` vào session test; **không** tự mở khóa tài khoản, **không** tự tắt `must_change_password` và **không** bỏ qua `EnsureAccountState` hay Policy.

---

## 21–23. Checklist PR, Hướng dẫn TV2–TV6 & Các điểm cần xác nhận

### Checklist trước khi mở PR
- [ ] Route nghiệp vụ dùng `['auth', 'account.active']` và thêm `'role:...'` khi giới hạn theo nhóm vai trò.
- [ ] Mọi action đọc/ghi theo bản ghi đều có Policy (`Gate::authorize(...)`) và query scope.
- [ ] Không hardcode `role_id`, không có `Gate::before()` cho `ADMIN`.
- [ ] Feature Test dùng `actingAsActiveUser()` và có ít nhất 1 test kiểm tra **HTTP 403** cho vai trò/phòng ban trái quyền.

### Hướng dẫn tích hợp nhanh cho TV2–TV6
- **TV2:** Gắn `['auth', 'account.active']` cho `dashboard.index`, `reports.index`; gắn `role:ADMIN` cho thao tác CRUD phòng ban/chức vụ/nhân viên/bổ nhiệm trưởng phòng.
- **TV3 (`origin/W2-3`):** Cập nhật `routes/department-tasks.php` từ `['auth']` thành `['auth', 'account.active', 'role:DIRECTOR,MANAGER']` (giữ nguyên `DepartmentTaskPolicy`).
- **TV4:** Gắn `['auth', 'account.active', 'role:DIRECTOR,MANAGER,EMPLOYEE']` cho `tasks.*` và viết `TaskPolicy` kiểm tra phòng ban / người được giao.
- **TV5:** Gắn `['auth', 'account.active']` cho `meetings.*`, `announcements.*` và viết `MeetingPolicy` / `AnnouncementPolicy`.
- **TV6 (`origin/feature/W1-6-notifications-foundation`):** Cập nhật `routes/notifications.php` từ `'auth'` thành `['auth', 'account.active']` và cập nhật `NotificationFoundationTest` dùng `actingAsActiveUser()`.

### Quy ước đã tạm chốt cho danh mục Chức vụ
- `ADMIN` và `DIRECTOR` được xem danh mục chức vụ (`positions.index`); chỉ `ADMIN` quản lý thêm, sửa và vô hiệu hóa chức vụ; `MANAGER` và `EMPLOYEE` xem thông tin chức vụ trên hồ sơ nhân viên trong phạm vi được phép truy cập.
