<?php

namespace Tests\Feature\Layout;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\RouteCollectionInterface;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NavigationRegressionTest extends TestCase
{
    use RefreshDatabase;

    private ?RouteCollectionInterface $originalRoutes = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->originalRoutes = app('router')->getRoutes();
    }

    protected function tearDown(): void
    {
        if ($this->originalRoutes !== null) {
            app('router')->setRoutes($this->originalRoutes);
        }

        parent::tearDown();
    }

    private function loginUser(User $user, string $password): void
    {
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => $password,
        ]);
    }

    /**
     * Build a fresh RouteCollection excluding specific named routes so navigation tests
     * never depend on whether teammate modules have been merged yet.
     *
     * @param  list<string>  $excludedNames
     */
    private function isolateRoutesWithout(array $excludedNames): void
    {
        $isolated = new RouteCollection;

        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if (! in_array($route->getName(), $excludedNames, true)) {
                $isolated->add($route);
            }
        }

        $isolated->refreshNameLookups();
        $isolated->refreshActionLookups();
        app('router')->setRoutes($isolated);
    }

    /**
     * Register test-only named routes cleanly without colliding with routes merged later by TV2-TV6.
     *
     * @param  array<string, string>  $namedUris
     */
    private function registerIsolatedTestRoutes(array $namedUris): void
    {
        $this->isolateRoutesWithout(array_keys($namedUris));

        Route::middleware(['web', 'auth', 'account.active'])->group(function () use ($namedUris): void {
            foreach ($namedUris as $name => $uri) {
                Route::get($uri, static fn () => view('layouts.app'))->name($name);
            }
        });

        app('router')->getRoutes()->refreshNameLookups();
        app('router')->getRoutes()->refreshActionLookups();
    }

    public function test_nav_01_03_05_09_19_overview_logo_and_breadcrumb_fall_back_to_home_when_dashboard_absent(): void
    {
        $this->isolateRoutesWithout(['dashboard.index']);

        $user = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_nav_fallback',
            'password' => 'ValidPass#2026',
            'session_version' => 2,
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

        // NAV-19: fallback does not alter authenticated identity or account state
        $this->assertAuthenticatedAs($user);
        $this->assertSame(2, $user->fresh()->session_version);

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
        $this->registerIsolatedTestRoutes([
            'dashboard.index' => '/_test/dashboard',
        ]);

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

    public function test_nav_06_07_08_18_only_missing_route_menu_is_disabled_and_unauthorized_menus_stay_hidden(): void
    {
        // Register all employee-visible module routes EXCEPT tasks.index to test NAV-06, 07, 18 deterministically
        $this->registerIsolatedTestRoutes([
            'dashboard.index' => '/_test/emp/dashboard',
            'meetings.index' => '/_test/emp/meetings',
            'announcements.index' => '/_test/emp/announcements',
            'departments.index' => '/_test/emp/departments',
            'employees.index' => '/_test/emp/employees',
            'reports.index' => '/_test/emp/reports',
        ]);
        $this->isolateRoutesWithout(['tasks.index']);

        $employee = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_nav_disabled',
            'password' => 'ValidPass#2026',
        ]);

        $this->loginUser($employee, 'ValidPass#2026');

        $response = $this->get(route('dashboard.index'));
        $response->assertOk();
        $html = $response->getContent();

        // NAV-06, NAV-07, NAV-18: ONLY the missing route (Việc của tôi) is disabled; no href="#"
        $this->assertStringNotContainsString('href="#"', $html);
        $this->assertSame(1, substr_count($html, 'nav-link disabled'));
        $this->assertMatchesRegularExpression(
            '/class="nav-link disabled"[^>]*aria-disabled="true"[^>]*title="Chức năng đang được phát triển".*?Việc của tôi/s',
            $html
        );

        // Registered employee menus are clickable links
        $this->assertStringContainsString('href="'.route('meetings.index').'"', $html);
        $this->assertStringContainsString('href="'.route('departments.index').'"', $html);

        // NAV-08: employee must not see admin or department-task menus
        $this->assertStringNotContainsString('Quản lý tài khoản', $html);
        $this->assertStringNotContainsString('Nhật ký hoạt động', $html);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $html);
        $this->assertStringNotContainsString('Báo cáo nhiệm vụ', $html);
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

    public function test_nav_13_14_15_16_17_all_routes_registered_render_zero_disabled_and_single_active_state(): void
    {
        $this->registerIsolatedTestRoutes([
            'dashboard.index' => '/_test/all/dashboard',
            'department-tasks.index' => '/_test/all/department-tasks',
            'department-tasks.reports.index' => '/_test/all/department-tasks/reports',
            'tasks.index' => '/_test/all/tasks',
            'meetings.index' => '/_test/all/meetings',
            'announcements.index' => '/_test/all/announcements',
            'departments.index' => '/_test/all/departments',
            'employees.index' => '/_test/all/employees',
            'positions.index' => '/_test/all/positions',
            'reports.index' => '/_test/all/reports',
            'admin.accounts.index' => '/_test/all/admin/accounts',
            'admin.audit-logs.index' => '/_test/all/admin/audit-logs',
            'notifications.index' => '/_test/all/notifications',
        ]);

        $director = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'dir_all_routes',
            'password' => 'ValidPass#2026',
        ]);

        $this->loginUser($director, 'ValidPass#2026');

        // NAV-13, NAV-14, NAV-17: zero disabled menus and ONLY Báo cáo nhiệm vụ is active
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
