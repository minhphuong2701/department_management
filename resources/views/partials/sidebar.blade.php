{{-- Thanh điều hướng chính hiển thị theo vai trò người dùng; chỉ bật liên kết khi route đã tồn tại. --}}
@php
    use App\Enums\RoleCode;
    use Illuminate\Support\Facades\Route;

    $currentUser = auth()->user();
    $activeRole = $currentUser?->role?->code;

    // Isolated local-only role preview support (never fakes Auth::user() or bypasses backend authorization).
    if ($currentUser === null && app()->environment('local') && isset($previewRole) && $previewRole instanceof RoleCode) {
        $activeRole = $previewRole;
    }

    $allRoles = [RoleCode::ADMIN, RoleCode::DIRECTOR, RoleCode::MANAGER, RoleCode::EMPLOYEE];
    $dashboardRoute = Route::has('dashboard.index')
        ? 'dashboard.index'
        : (Route::has('home') ? 'home' : 'dashboard.index');

    $menuGroups = [
        [
            'heading' => 'Không gian làm việc',
            'items' => [
                [
                    'label' => 'Tổng quan',
                    'icon' => 'ti-layout-dashboard',
                    'route' => $dashboardRoute,
                    'active' => ['dashboard.*', 'home'],
                    'roles' => $allRoles,
                ],
                [
                    'label' => 'Nhiệm vụ phòng ban',
                    'icon' => 'ti-clipboard-list',
                    'route' => 'department-tasks.index',
                    'active' => ['department-tasks.*'],
                    'exclude_active' => ['department-tasks.reports.*'],
                    'roles' => [RoleCode::DIRECTOR, RoleCode::MANAGER],
                ],
                [
                    'label' => $activeRole === RoleCode::EMPLOYEE ? 'Việc của tôi' : 'Công việc cá nhân',
                    'icon' => 'ti-checklist',
                    'route' => 'tasks.index',
                    'active' => ['tasks.*'],
                    'roles' => [RoleCode::DIRECTOR, RoleCode::MANAGER, RoleCode::EMPLOYEE],
                ],
                [
                    'label' => 'Báo cáo nhiệm vụ',
                    'icon' => 'ti-file-analytics',
                    'route' => 'department-tasks.reports.index',
                    'active' => ['department-tasks.reports.*'],
                    'roles' => [RoleCode::DIRECTOR, RoleCode::MANAGER],
                ],
                [
                    'label' => 'Lịch họp',
                    'icon' => 'ti-calendar-event',
                    'route' => 'meetings.index',
                    'active' => ['meetings.*'],
                    'roles' => $allRoles,
                ],
                [
                    'label' => 'Thông báo chung',
                    'icon' => 'ti-speakerphone',
                    'route' => 'announcements.index',
                    'active' => ['announcements.*'],
                    'roles' => $allRoles,
                ],
            ],
        ],
        [
            'heading' => 'Tổ chức',
            'items' => [
                [
                    'label' => 'Phòng ban',
                    'icon' => 'ti-building',
                    'route' => 'departments.index',
                    'active' => ['departments.*'],
                    'roles' => $allRoles,
                ],
                [
                    'label' => 'Nhân viên',
                    'icon' => 'ti-users',
                    'route' => 'employees.index',
                    'active' => ['employees.*'],
                    'roles' => $allRoles,
                ],
                [
                    'label' => 'Chức vụ',
                    'icon' => 'ti-briefcase',
                    'route' => 'positions.index',
                    'active' => ['positions.*'],
                    'roles' => [RoleCode::ADMIN, RoleCode::DIRECTOR],
                ],
                [
                    'label' => 'Báo cáo & thống kê',
                    'icon' => 'ti-chart-bar',
                    'route' => 'reports.index',
                    'active' => ['reports.*'],
                    'roles' => $allRoles,
                ],
            ],
        ],
        [
            'heading' => 'Quản trị',
            'items' => [
                [
                    'label' => 'Quản lý tài khoản',
                    'icon' => 'ti-user-cog',
                    'route' => 'admin.accounts.index',
                    'active' => ['admin.accounts.*'],
                    'roles' => [RoleCode::ADMIN],
                ],
                [
                    'label' => 'Nhật ký hoạt động',
                    'icon' => 'ti-history',
                    'route' => 'admin.audit-logs.index',
                    'active' => ['admin.audit-logs.*'],
                    'roles' => [RoleCode::ADMIN],
                ],
            ],
        ],
    ];
@endphp

<aside class="navbar navbar-vertical navbar-expand-lg workvia-sidebar">
    <div class="container-fluid">
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#sidebar-menu"
                aria-controls="sidebar-menu"
                aria-expanded="false"
                aria-label="Đóng mở menu điều hướng">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="navbar-brand workvia-brand">
            <a href="{{ Route::has($dashboardRoute) ? route($dashboardRoute) : url('/') }}"
               class="d-inline-flex align-items-center gap-2 text-decoration-none text-reset">
                <img src="{{ asset('images/workvia-logo.svg') }}" alt="" width="34" height="34">
                <span>{{ config('app.name', 'Workvia') }}</span>
            </a>
        </div>

        <nav class="collapse navbar-collapse" id="sidebar-menu" aria-label="Điều hướng chính">
            <ul class="navbar-nav pb-3">
                @foreach ($menuGroups as $group)
                    @php
                        $visibleItems = array_values(array_filter(
                            $group['items'],
                            static fn (array $item): bool => $activeRole instanceof RoleCode && in_array($activeRole, $item['roles'], true)
                        ));
                    @endphp

                    @if (count($visibleItems) > 0)
                        <li class="workvia-nav-section">{{ $group['heading'] }}</li>

                        @foreach ($visibleItems as $item)
                            @php
                                $routeExists = Route::has($item['route']);
                                $excludedActive = $item['exclude_active'] ?? [];
                                $isActive = $routeExists
                                    && request()->routeIs(...$item['active'])
                                    && ($excludedActive === [] || ! request()->routeIs(...$excludedActive));
                            @endphp

                            <li class="nav-item">
                                @if ($routeExists)
                                    <a class="nav-link {{ $isActive ? 'active' : '' }}"
                                       href="{{ route($item['route']) }}"
                                       @if ($isActive) aria-current="page" @endif>
                                        <span class="nav-link-icon">
                                            <i class="ti {{ $item['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span class="nav-link-title">{{ $item['label'] }}</span>
                                    </a>
                                @else
                                    <span class="nav-link disabled" aria-disabled="true" title="Chức năng đang được phát triển">
                                        <span class="nav-link-icon">
                                            <i class="ti {{ $item['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span class="nav-link-title">{{ $item['label'] }}</span>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    @endif
                @endforeach

                @if (! ($activeRole instanceof RoleCode))
                    <li class="nav-item px-3 py-3 text-secondary small">
                        Vui lòng đăng nhập để hiển thị menu theo vai trò.
                    </li>
                @endif
            </ul>
        </nav>
    </div>
</aside>
