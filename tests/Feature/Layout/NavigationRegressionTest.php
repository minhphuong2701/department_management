<?php

namespace Tests\Feature\Layout;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NavigationRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function loginUser(User $user, string $password): void
    {
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => $password,
        ]);
    }

    public function test_nav_01_03_05_09_overview_logo_and_breadcrumb_fall_back_to_home_and_active_state_is_accurate(): void
    {
        $user = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_nav_fallback',
            'password' => 'ValidPass#2026',
        ]);

        $this->loginUser($user, 'ValidPass#2026');

        // NAV-01, NAV-03, NAV-09: home page shows Tổng quan linking to home and active
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeHtml = $homeResponse->getContent();

        $this->assertStringContainsString('href="'.route('home').'"', $homeHtml);
        $this->assertSame(1, substr_count($homeHtml, 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/class="nav-link active"[^>]*href="'.preg_quote(route('home'), '/').'"[^>]*aria-current="page"/s',
            $homeHtml
        );

        // NAV-05 & NAV-09: on password.edit, Tổng quan is NOT active and breadcrumb links to home
        $pwdResponse = $this->get(route('password.edit'));
        $pwdResponse->assertOk();
        $pwdHtml = $pwdResponse->getContent();

        $this->assertStringContainsString('<a href="'.route('home').'">Tổng quan</a>', $pwdHtml);
        $this->assertDoesNotMatchRegularExpression(
            '/class="nav-link active"[^>]*href="'.preg_quote(route('home'), '/').'"/s',
            $pwdHtml
        );
    }

    public function test_nav_02_04_overview_prioritizes_dashboard_index_when_registered(): void
    {
        Route::middleware(['web', 'auth', 'account.active'])
            ->get('/_test/dashboard', static fn () => view('layouts.app'))
            ->name('dashboard.index');
        app('router')->getRoutes()->refreshNameLookups();

        $user = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'dir_nav_dash',
            'password' => 'ValidPass#2026',
        ]);

        $this->loginUser($user, 'ValidPass#2026');

        $dashResponse = $this->get(route('dashboard.index'));
        $dashResponse->assertOk();
        $dashHtml = $dashResponse->getContent();

        $this->assertSame(1, substr_count($dashHtml, 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/class="nav-link active"[^>]*href="'.preg_quote(route('dashboard.index'), '/').'"[^>]*aria-current="page"/s',
            $dashHtml
        );

        // Breadcrumb on password.edit also prioritizes dashboard.index
        $pwdResponse = $this->get(route('password.edit'));
        $pwdResponse->assertOk();
        $pwdResponse->assertSee('href="'.route('dashboard.index').'"', false);
    }

    public function test_nav_06_07_08_missing_routes_are_safely_disabled_and_role_restricted(): void
    {
        $employee = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_nav_disabled',
            'password' => 'ValidPass#2026',
        ]);

        $this->loginUser($employee, 'ValidPass#2026');

        $response = $this->get(route('home'));
        $response->assertOk();
        $html = $response->getContent();

        // NAV-06 & NAV-07
        $this->assertStringNotContainsString('href="#"', $html);
        $this->assertStringContainsString('nav-link disabled', $html);
        $this->assertStringContainsString('aria-disabled="true"', $html);
        $this->assertStringContainsString('title="Chức năng đang được phát triển"', $html);

        // NAV-08: employee must not see admin or department-task menus
        $this->assertStringNotContainsString('Quản lý tài khoản', $html);
        $this->assertStringNotContainsString('Nhật ký hoạt động', $html);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $html);
        $this->assertStringNotContainsString('Báo cáo nhiệm vụ', $html);
        $this->assertStringContainsString('Việc của tôi', $html);
    }

    public function test_nav_10_11_12_forced_password_user_cannot_bypass_via_navigation_or_hit_redirect_loop(): void
    {
        $forcedUser = User::factory()->manager()->mustChangePassword(true)->create([
            'username' => 'mgr_nav_forced',
            'password' => 'TempPass#2026',
        ]);

        $this->loginUser($forcedUser, 'TempPass#2026');

        // NAV-11: forced change password uses guest layout without business sidebar
        $editResponse = $this->get(route('password.edit'));
        $editResponse->assertOk();
        $editResponse->assertDontSee('id="sidebar-menu"', false);
        $editResponse->assertSee('href="'.route('password.edit').'"', false);

        // NAV-10 & NAV-12: accessing home or root redirects cleanly to password.edit with no loop
        $this->get(route('home'))->assertRedirect(route('password.edit'));
        $this->followingRedirects()->get('/')->assertOk()->assertSee('Đổi mật khẩu lần đầu');
    }

    public function test_nav_13_14_sidebar_renders_all_modules_cleanly_without_duplicate_active_states(): void
    {
        Route::middleware(['web', 'auth', 'account.active'])->group(function (): void {
            Route::get('/_test/all/dashboard', static fn () => view('layouts.app'))->name('dashboard.index');
            Route::get('/_test/all/department-tasks', static fn () => view('layouts.app'))->name('department-tasks.index');
            Route::get('/_test/all/department-tasks/reports', static fn () => view('layouts.app'))->name('department-tasks.reports.index');
            Route::get('/_test/all/tasks', static fn () => view('layouts.app'))->name('tasks.index');
            Route::get('/_test/all/meetings', static fn () => view('layouts.app'))->name('meetings.index');
            Route::get('/_test/all/announcements', static fn () => view('layouts.app'))->name('announcements.index');
            Route::get('/_test/all/departments', static fn () => view('layouts.app'))->name('departments.index');
            Route::get('/_test/all/employees', static fn () => view('layouts.app'))->name('employees.index');
            Route::get('/_test/all/positions', static fn () => view('layouts.app'))->name('positions.index');
            Route::get('/_test/all/reports', static fn () => view('layouts.app'))->name('reports.index');
            Route::get('/_test/all/admin/accounts', static fn () => view('layouts.app'))->name('admin.accounts.index');
            Route::get('/_test/all/admin/audit-logs', static fn () => view('layouts.app'))->name('admin.audit-logs.index');
            Route::get('/_test/all/notifications', static fn () => view('layouts.app'))->name('notifications.index');
        });
        app('router')->getRoutes()->refreshNameLookups();

        $director = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'dir_all_routes',
            'password' => 'ValidPass#2026',
        ]);

        $this->loginUser($director, 'ValidPass#2026');

        // NAV-13 & NAV-14: on department-tasks.reports.index, ONLY Báo cáo nhiệm vụ is active
        $reportResponse = $this->get(route('department-tasks.reports.index'));
        $reportResponse->assertOk();
        $html = $reportResponse->getContent();

        $this->assertStringNotContainsString('nav-link disabled', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/class="nav-link active"[^>]*href="'.preg_quote(route('department-tasks.reports.index'), '/').'"[^>]*aria-current="page"/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/class="nav-link active"[^>]*href="'.preg_quote(route('department-tasks.index'), '/').'"/s',
            $html
        );
    }
}
