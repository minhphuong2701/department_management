@php
    use Illuminate\Support\Facades\Route;

    $currentUser = auth()->user();
    $displayName = $currentUser?->username;
    $roleLabel = $currentUser?->role?->code?->label() ?? $currentUser?->role?->name;
    $initials = $displayName ? mb_strtoupper(mb_substr($displayName, 0, 2)) : '?';
@endphp

<header class="navbar navbar-expand-md d-print-none workvia-header">
    <div class="container-xl workvia-container">
        <div class="d-flex align-items-center gap-2">
            <span class="text-secondary small d-none d-md-inline">
                @yield('title', 'Tổng quan')
            </span>
        </div>

        <div class="navbar-nav flex-row align-items-center gap-2 ms-auto">
            {{-- Khu vực thông báo cá nhân dành cho TV6 tích hợp sau (không truy vấn DB tại đây) --}}
            @auth
                <div class="nav-item">
                    @if (Route::has('notifications.index'))
                        <a href="{{ route('notifications.index') }}"
                           class="workvia-icon-btn text-decoration-none"
                           aria-label="Thông báo cá nhân">
                            <i class="ti ti-bell fs-3" aria-hidden="true"></i>
                        </a>
                    @else
                        <span class="workvia-icon-btn"
                              aria-label="Thông báo cá nhân (chưa khả dụng)"
                              title="Thông báo cá nhân sẽ được tích hợp bởi TV6">
                            <i class="ti ti-bell fs-3" aria-hidden="true"></i>
                        </span>
                    @endif
                </div>

                <span class="workvia-header-divider d-none d-sm-inline-block" aria-hidden="true"></span>

                <div class="nav-item dropdown">
                    <a href="#user-account-menu"
                       class="nav-link d-flex lh-1 text-reset p-0 align-items-center gap-2"
                       data-bs-toggle="dropdown"
                       aria-expanded="false"
                       aria-label="Mở menu tài khoản">
                        <span class="workvia-avatar">{{ $initials }}</span>
                        <div class="d-none d-md-block workvia-user-meta">
                            <div class="fw-semibold text-body small">{{ $displayName }}</div>
                            @if ($roleLabel)
                                <div class="text-secondary" style="font-size: 0.78rem;">{{ $roleLabel }}</div>
                            @endif
                        </div>
                        <i class="ti ti-chevron-down text-secondary d-none d-md-inline" aria-hidden="true"></i>
                    </a>

                    <div id="user-account-menu" class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                        @if (Route::has('profile.show'))
                            <a href="{{ route('profile.show') }}" class="dropdown-item">
                                <i class="ti ti-user me-2" aria-hidden="true"></i>
                                Hồ sơ cá nhân
                            </a>
                        @endif

                        @if (Route::has('password.edit'))
                            <a href="{{ route('password.edit') }}" class="dropdown-item">
                                <i class="ti ti-key me-2" aria-hidden="true"></i>
                                Đổi mật khẩu
                            </a>
                        @endif

                        @if (Route::has('logout'))
                            @if (Route::has('profile.show') || Route::has('password.edit'))
                                <div class="dropdown-divider"></div>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="ti ti-logout me-2" aria-hidden="true"></i>
                                    Đăng xuất
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @else
                <div class="nav-item d-flex align-items-center gap-2">
                    <span class="text-secondary small d-none d-sm-inline">Chưa đăng nhập</span>
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                            <i class="ti ti-login me-1" aria-hidden="true"></i>
                            Đăng nhập
                        </a>
                    @endif
                </div>
            @endauth
        </div>
    </div>
</header>
