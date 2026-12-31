# Workvia — Hướng dẫn sử dụng Giao diện dùng chung (UI Guidelines)

> Tài liệu hướng dẫn dành cho cả 6 thành viên (`TV1`–`TV6`) sử dụng thống nhất Main Layout, Guest Layout, Tabler UI và bộ Blade Component dùng chung của dự án **Workvia**.

---

## 1. Tổng quan công nghệ & Design Tokens (đồng bộ Workvia Prototype)

- **Template Engine:** Laravel Blade (Server-side Rendering — không dùng React/Vue/Inertia/Livewire/Tailwind CSS).
- **UI Framework:** **Tabler Core `1.8.6`** (đã tích hợp sẵn Bootstrap 5 CSS & JS — **không** nạp thêm Bootstrap CDN hay npm riêng).
- **Icon & Font:** **Tabler Icons Webfont `3.62.0`** (`<i class="ti ti-..."></i>`), phông **Inter** (`resources/fonts/Inter.woff2`), logo **Workvia** (`public/images/workvia-logo.svg`).
- **Asset Bundler:** **Vite `7.x`** với `laravel-vite-plugin` và `Axios` (chỉ gắn `X-CSRF-TOKEN` cho request cùng origin).
- **Design Tokens chính (`resources/css/variables.css`):**
  - Màu chính: `--wv-primary: #146be5`, `--wv-primary-hover: #0757c9`, `--wv-accent: #0e64d7`, `--wv-tint: #eaf3ff`
  - Bề mặt & chữ: `--wv-background: #f5f7fb`, `--wv-surface: #ffffff`, `--wv-wash: #f8fafd`, `--wv-text: #19283c`, `--wv-muted: #66768c`, `--wv-border: #e0e6ef`
  - Trạng thái: `--wv-success: #07996f`, `--wv-warning: #c26d00`, `--wv-danger: #da3c49`, `--wv-info: #7952cc`
  - Bố cục: `--wv-sidebar-width: 244px` (`265px` ≥1550px, `222px` ≤1260px), `--wv-header-height: 66px`, `--wv-radius-lg: 11px`, `--wv-radius-md: 7px`
  - **Sidebar nền sáng (`#ffffff`)**: Active dùng nền `--wv-tint` + chữ `--wv-accent`; mục chưa có route dùng trạng thái disabled dễ đọc (`--wv-disabled: #7a8a9e`).
  - **Bảng dữ liệu (`.workvia-table`):** Thêm class `workvia-table` vào `<table class="table table-vcenter card-table workvia-table">` để đồng bộ header in hoa trên nền `--wv-wash`.

---

## 2. Cấu trúc thư mục giao diện

```text
resources/
├── css/
│   ├── app.css                 # Entry CSS: Tabler Core + Tabler Icons + variables + layouts/*.css
│   ├── variables.css           # Design tokens --wv-* & @font-face Inter
│   ├── layouts/
│   │   ├── common.css          # Quy chuẩn brand, focus-visible, spacing, .workvia-table
│   │   ├── sidebar.css         # Styling sidebar dọc
│   │   └── header.css          # Styling header trên cùng
│   └── pages/                  # CSS riêng theo từng module (tạo khi cần, đăng ký trong vite.config.js)
├── fonts/
│   ├── Inter.woff2             # Font Inter tự host
│   └── OFL.txt                 # Giấy phép SIL Open Font License 1.1
├── js/
│   ├── app.js                  # Entry JS: Axios + @tabler/core ESM + layouts/sidebar.js
│   ├── bootstrap.js            # Cấu hình Axios & X-CSRF-TOKEN same-origin (hỗ trợ baseURL)
│   ├── layouts/
│   │   └── sidebar.js          # Đóng sidebar mobile bằng phím Escape (dùng Tabler Collapse ESM)
│   └── pages/                  # JS riêng theo từng module (tạo khi cần, đăng ký trong vite.config.js)
└── views/
    ├── layouts/
    │   ├── app.blade.php       # Main Layout (Sidebar + Header + Breadcrumbs + Content + Footer)
    │   └── guest.blade.php     # Guest Layout (Đăng nhập / Đổi mật khẩu bắt buộc)
    ├── partials/
    │   ├── sidebar.blade.php
    │   ├── header.blade.php
    │   ├── breadcrumbs.blade.php
    │   └── footer.blade.php
    └── components/
        ├── ui/                 # button, alert, badge, card, modal, empty-state, page-header
        └── forms/              # input, select, textarea, checkbox
```

---

## 3. Cách sử dụng Main Layout (`layouts.app`)

Mọi màn hình nghiệp vụ sau khi đăng nhập đều kế thừa `layouts.app`:

```blade
@extends('layouts.app')

@section('title', 'Quản lý phòng ban')

@section('content')
    <x-ui.page-header title="Quản lý phòng ban" description="Danh sách phòng ban trong doanh nghiệp." />
    {{-- Nội dung trang --}}
@endsection
```

- Flash messages (`session('success')`, `session('error')`, `session('warning')`, `session('info')`) được hiển thị tự động ngay phía trên `@yield('content')`.

---

## 4. Cách sử dụng Guest Layout (`layouts.guest`)

Dùng cho màn hình đăng nhập và đổi mật khẩu bắt buộc (không có sidebar, căn giữa màn hình):

```blade
@extends('layouts.guest')

@section('title', 'Đăng nhập')

@section('content')
    <x-ui.card title="Đăng nhập hệ thống">
        {{-- Biểu mẫu đăng nhập --}}
    </x-ui.card>
@endsection
```

---

## 5. Cách khai báo Page Title

Khai báo bằng `@section('title', 'Tên chức năng')`. Tiêu đề thẻ `<title>` tự động ghép thành `Tên chức năng - Workvia` (lấy từ `config('app.name')`).

---

## 6. Cách khai báo Breadcrumb

Có 2 cách (nếu không khai báo, vùng breadcrumb tự động ẩn và không gây lỗi):

- **Cách 1 (Khuyến nghị — truyền mảng `$breadcrumbs` từ Controller hoặc `@php`):**
  ```php
  $breadcrumbs = [
      ['label' => 'Tổng quan', 'url' => route('dashboard.index')],
      ['label' => 'Phòng ban', 'url' => route('departments.index')],
      ['label' => 'Tạo mới'], // Mục cuối tự động là active
  ];
  ```
- **Cách 2 (Tùy chỉnh HTML bằng `@section('breadcrumbs')`):**
  ```blade
  @section('breadcrumbs')
      <ol class="breadcrumb breadcrumb-arrows mb-0">
          <li class="breadcrumb-item"><a href="{{ url('/') }}">Tổng quan</a></li>
          <li class="breadcrumb-item active" aria-current="page">Chi tiết</li>
      </ol>
  @endsection
  ```

---

## 7. Cách sử dụng từng Blade Component

| Component | Ví dụ sử dụng | Props chính |
| :--- | :--- | :--- |
| `<x-ui.page-header>` | `<x-ui.page-header title="Phòng ban" pretitle="Tổ chức" description="..."><x-slot:actions>...</x-slot:actions></x-ui.page-header>` | `title`, `pretitle`, `description`, slot `actions` |
| `<x-ui.button>` | `<x-ui.button type="submit" variant="primary" icon="ti-device-floppy">Lưu</x-ui.button>` | `type` (mặc định `button`), `variant`, `size` (`sm`/`lg`), `icon`, `disabled` |
| `<x-ui.alert>` | `<x-ui.alert type="success" title="Thành công" :dismissible="true">Đã lưu.</x-ui.alert>` | `type` (`success`/`danger`/`warning`/`info`), `title`, `dismissible` |
| `<x-ui.badge>` | `<x-ui.badge variant="warning">Chờ duyệt</x-ui.badge>` | `variant`, `soft` (mặc định `true`) |
| `<x-ui.card>` | `<x-ui.card title="Danh sách" subtitle="..."><x-slot:actions>...</x-slot:actions>...<x-slot:footer>...</x-slot:footer></x-ui.card>` | `title`, `subtitle`, `bodyClass`, slots `header`/`actions`/`footer` |
| `<x-ui.modal>` | `<x-ui.modal id="confirm-lock" title="Xác nhận">...<x-slot:footer>...</x-slot:footer></x-ui.modal>` | `id` (bắt buộc), `title`, `size` (`sm`/`lg`/`xl`), `staticBackdrop`, slot `footer` |
| `<x-ui.empty-state>` | `<x-ui.empty-state icon="ti-inbox" title="Chưa có dữ liệu" description="..." />` | `icon`, `title`, `description`, slot `action` |
| `<x-forms.input>` | `<x-forms.input name="code" label="Mã phòng" :required="true" placeholder="PB-IT" />` | `name`, `id`, `type`, `label`, `value`, `placeholder`, `help`, `required`, `disabled`, `readonly` |
| `<x-forms.select>` | `<x-forms.select name="department_id" label="Phòng ban" placeholder="-- Chọn --" :options="$departments" />` | `name`, `id`, `label`, `options`, `selected`, `placeholder`, `help`, `required`, `disabled` |
| `<x-forms.textarea>` | `<x-forms.textarea name="description" label="Mô tả" :rows="4" />` | `name`, `id`, `label`, `value`, `placeholder`, `rows`, `help`, `required`, `disabled`, `readonly` |
| `<x-forms.checkbox>` | `<x-forms.checkbox name="is_active" label="Đang hoạt động" :checked="true" />` | `name`, `id`, `label`, `value`, `checked`, `help`, `required`, `disabled` |

> **Bảo mật Form:** `<x-forms.input type="password">` **tự động không điền lại** giá trị từ `old()`. Mọi dữ liệu hiển thị đều được escape mặc định bằng `{{ }}`.

---

## 8. Cách hiển thị Validation Error

Toàn bộ `<x-forms.*>` tự động kiểm tra `@error($name)`, gắn class `is-invalid`, thuộc tính `aria-invalid="true"` và hiển thị thông báo lỗi tiếng Việt từ Form Request ngay dưới trường nhập liệu. Không cần tự viết lại khối `@error` thủ công.

---

## 9. Tổ chức CSS và JavaScript riêng theo từng Module (Vite + `@push`)

### 9.1. Khi nào dùng CSS/JS chung vs. CSS/JS riêng?
- **Ưu tiên CSS chung (mặc định):** Sử dụng class sẵn có của Tabler/Bootstrap 5, các design token `--wv-*` (`resources/css/variables.css`) và `.workvia-table`. Chỉ viết CSS riêng khi màn hình có bố cục đặc thù mà utility class của Tabler không đáp ứng gọn gàng.
- **Khi nào tạo CSS riêng (`resources/css/pages/<module>.css`):** Khi module có trên ~20 dòng style đặc thù (ví dụ sơ đồ tổ chức, lịch họp, timeline tiến độ).
- **Khi nào tạo JS riêng (`resources/js/pages/<module>.js`):** Khi màn hình cần tương tác động (lọc AJAX với `window.axios`, xác nhận hành động phức tạp, cập nhật bộ đếm thông báo). Không viết logic nghiệp vụ dài trong thẻ `<script>` inline.

### 9.2. Quy trình tích hợp file riêng vào Vite (phương án entry point đơn giản nhất)
Hiện tại `vite.config.js` chỉ đăng ký 2 entry point mặc định là `resources/css/app.css` và `resources/js/app.js`. Để tránh lỗi thiếu manifest trên production (`ViteManifestNotFoundException` / `Unable to locate file in Vite manifest`), khi tạo file riêng cho module bạn thực hiện đủ 3 bước:

1. **Tạo file đúng thư mục module của mình** (không sửa file module của thành viên khác):
   - Ví dụ TV3 tạo `resources/css/pages/department-tasks.css` và `resources/js/pages/department-tasks.js`.
2. **Đăng ký đường dẫn đó vào mảng `input` trong `vite.config.js`** (phối hợp ngắn với TV1 để tránh merge conflict trên `vite.config.js`):
   ```js
   // vite.config.js (ví dụ minh họa — CHỈ thêm file sau khi file đã tồn tại thực tế)
   input: [
       "resources/css/app.css",
       "resources/js/app.js",
       "resources/css/pages/department-tasks.css",
       "resources/js/pages/department-tasks.js",
   ],
   ```
3. **Nạp tài nguyên theo trang bằng `@push('styles')` và `@push('scripts')`** trong view Blade tương ứng (chỉ dùng `@vite(...)` cho file đã đăng ký ở bước 2):
   ```blade
   @extends('layouts.app')

   @section('title', 'Nhiệm vụ phòng ban')

   @push('styles')
       @vite('resources/css/pages/department-tasks.css')
   @endpush

   @section('content')
       <x-ui.page-header title="Nhiệm vụ phòng ban" />
       {{-- Nội dung trang --}}
   @endsection

   @push('scripts')
       @vite('resources/js/pages/department-tasks.js')
   @endpush
   ```
4. **Kiểm tra build trước khi commit:**
   ```powershell
   npm.cmd run build
   ```
   Xác nhận lệnh build thành công (exit code `0`) và file vừa thêm xuất hiện trong `public/build/manifest.json` (không commit thư mục `public/build/`).

> **Lưu ý tránh xung đột Git (6 thành viên cùng code):**
> - Không sửa `resources/css/app.css` hoặc `resources/js/app.js` để nhét code riêng của một màn hình.
> - Nếu chỉ cần 5–10 dòng CSS/JS rất nhỏ cho một trang duy nhất và chưa muốn chạm vào `vite.config.js`, bạn có thể tạm dùng `<style>` / `<script>` gọn trong `@push('styles')` / `@push('scripts')` và tách ra file riêng khi logic lớn hơn.

---

## 10. Cập nhật source sau khi Common Layout được merge vào `develop`

Sau khi PR Common Layout được merge vào `develop`, các thành viên TV2–TV6 đồng bộ branch của mình như sau:

```powershell
git fetch origin
git checkout develop
git pull --ff-only origin develop
git checkout <your-feature-branch>
git merge develop
npm.cmd ci
npm.cmd run build
php artisan view:clear
php artisan test
```

---

## 11. Cách sử dụng Tabler Icons

Sử dụng class `ti ti-<ten-icon>` kèm `aria-hidden="true"` khi đứng cạnh nhãn chữ:

```html
<i class="ti ti-building" aria-hidden="true"></i>
<i class="ti ti-clipboard-list" aria-hidden="true"></i>
```

Tra cứu tên icon tại https://tabler.io/icons (không dùng emoji làm icon giao diện).

---

## 12. Quy ước Named Route

Đặt tên theo dạng `<resource>.<action>` (`kebab-case`) khớp với `sidebar.blade.php`:
- TV1: `login`, `logout`, `password.edit`, `profile.show`, `admin.accounts.index`, `admin.audit-logs.index`
- TV2: `dashboard.index`, `departments.index`, `positions.index`, `employees.index`, `reports.index`
- TV3: `department-tasks.index`, `department-tasks.create`, `department-tasks.store`, `department-tasks.show`, `department-tasks.accept`, `department-tasks.reports.index`
- TV4: `tasks.index`
- TV5: `meetings.index`, `announcements.index`
- TV6: `notifications.index`

---

## 13. Quy ước thêm Menu mới vào Sidebar

1. Khai báo named route trong file `routes/<module>.php` của bạn trước.
2. Trao đổi với TV1 khi cần cập nhật `resources/views/partials/sidebar.blade.php` (vì đây là file dùng chung).
3. Luôn kiểm tra `Route::has()` và phân quyền theo `App\Enums\RoleCode`; **tuyệt đối không** dùng việc ẩn menu để thay thế kiểm tra Policy ở Backend.

---

## 14. Những file dùng chung cần phối hợp trước khi sửa

- `resources/views/layouts/app.blade.php`, `resources/views/layouts/guest.blade.php`
- `resources/views/partials/{sidebar,header,breadcrumbs,footer}.blade.php`
- `resources/views/components/ui/*`, `resources/views/components/forms/*`
- `resources/css/app.css`, `resources/js/app.js`, `vite.config.js`, `package.json`, `routes/web.php`

---

## 15. Ví dụ một trang CRUD sử dụng Layout & Component chung

```blade
@extends('layouts.app')

@section('title', 'Tạo phòng ban')

@section('content')
    <x-ui.page-header title="Tạo phòng ban" pretitle="Quản lý tổ chức">
        <x-slot:actions>
            <a href="{{ route('departments.index') }}" class="btn btn-outline-secondary">Quay lại</a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card title="Thông tin phòng ban">
        <form method="POST" action="{{ route('departments.store') }}">
            @csrf
            <x-forms.input name="code" label="Mã phòng ban" placeholder="PB-KT" :required="true" />
            <x-forms.input name="name" label="Tên phòng ban" placeholder="Phòng Kỹ thuật" :required="true" />
            <div class="d-flex justify-content-end gap-2">
                <x-ui.button type="submit" variant="primary" icon="ti-device-floppy">Lưu phòng ban</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
```

---

## 16. Hướng dẫn chuyển từ HTML Bootstrap độc lập sang Blade Layout

Nếu view của bạn trước đó tự viết khung `<!DOCTYPE html>` + CDN Bootstrap 5 (ví dụ `origin/W2-3` của TV3):
1. Xóa toàn bộ `<!DOCTYPE html>`, `<head>`, thẻ `<link href="...bootstrap...">`, `<body>`, `<div class="container py-4">`.
2. Thêm `@extends('layouts.app')`, `@section('title', '...')` và bọc nội dung trong `@section('content') ... @endsection`.
3. Xóa khối `@if (session('success'))` lặp lại vì `layouts.app` đã hiển thị tự động.
4. Giữ nguyên các class bảng/form Bootstrap 5 (Tabler Core 1.8.6 tương thích 100%) hoặc thay bằng `<x-ui.page-header>`, `<x-ui.card>`, `<x-ui.badge>`, `<x-forms.*>`.

---

## 17. Hướng dẫn cài đặt dependency bằng `npm ci`

```powershell
# Windows PowerShell (không cần đổi ExecutionPolicy):
npm.cmd ci

# Git Bash / macOS / Linux:
npm ci
```

---

## 18. Hướng dẫn chạy Vite

```powershell
# Chế độ phát triển (Hot Reload):
npm.cmd run dev

# Build tĩnh ra public/build/ (dùng khi kiểm thử hoặc không chạy Vite dev server):
npm.cmd run build
```

## 19. Kiểm tra giao diện bằng màn hình Preview (chỉ chạy ở `APP_ENV=local`)

Khởi chạy `php artisan serve` và mở:
- `http://127.0.0.1:8000/layout-preview` (hỗ trợ `?role=ADMIN|DIRECTOR|MANAGER|EMPLOYEE` để xem trước menu Sidebar 4 vai trò mà không giả lập Auth).
- `http://127.0.0.1:8000/guest-layout-preview` (xem trước Guest Layout).
- *(Nếu không chạy `npm.cmd run dev`, đảm bảo không tồn tại file `public/hot` để Laravel nạp bản build tĩnh từ `public/build/manifest.json`.)*
