<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\RouteCollectionInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    private ?RouteCollectionInterface $originalRoutes = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->originalRoutes = app('router')->getRoutes();

        // Test-only resource authorization Gate fixture (does NOT add production policies for TV2-TV6).
        Gate::define('test-dept-task.manage', static function (User $user, int $ownerUserId): bool {
            return $user->hasRole(RoleCode::MANAGER) && $user->getKey() === $ownerUserId;
        });

        Route::middleware(['web', 'auth', 'account.active', 'role:DIRECTOR,MANAGER'])
            ->get('/_test/authz/dept-task/{ownerId}', static function (Request $request, int $ownerId) {
                Gate::forUser($request->user())->authorize('test-dept-task.manage', $ownerId);

                return response('resource-allowed');
            });

        Route::middleware(['web', 'auth', 'account.active', 'role:ADMIN'])
            ->post('/_test/authz/admin-action', static fn () => response('admin-action-ok'));

        app('router')->getRoutes()->refreshNameLookups();
        app('router')->getRoutes()->refreshActionLookups();
    }

    protected function tearDown(): void
    {
        if ($this->originalRoutes !== null) {
            app('router')->setRoutes($this->originalRoutes);
        }

        parent::tearDown();
    }

    public function test_rbac_22_23_24_valid_role_still_requires_policy_authorization_and_admin_does_not_bypass(): void
    {
        $managerA = User::factory()->manager()->mustChangePassword(false)->create();
        $managerB = User::factory()->manager()->mustChangePassword(false)->create();
        $admin = User::factory()->admin()->mustChangePassword(false)->create();

        // RBAC-23: MANAGER with matching resource ownership succeeds
        $this->actingAsActiveUser($managerA)
            ->get('/_test/authz/dept-task/'.$managerA->id)
            ->assertOk()
            ->assertSee('resource-allowed');

        // RBAC-22: MANAGER with valid role but denied by Policy/Gate receives HTTP 403
        $this->actingAsActiveUser($managerB)
            ->get('/_test/authz/dept-task/'.$managerA->id)
            ->assertForbidden();

        // RBAC-24: ADMIN does NOT bypass business Policy/Gate (BR-02)
        $this->assertFalse(Gate::forUser($admin)->allows('test-dept-task.manage', $managerA->id));
        $this->actingAsActiveUser($admin)
            ->get('/_test/authz/dept-task/'.$managerA->id)
            ->assertForbidden();
    }

    public function test_rbac_25_26_client_role_tampering_and_direct_url_access_are_blocked(): void
    {
        $admin = User::factory()->admin()->mustChangePassword(false)->create();
        $employee = User::factory()->employee()->mustChangePassword(false)->create();

        // RBAC-25: passing role_id in request payload never elevates privileges
        $this->actingAsActiveUser($employee)
            ->post('/_test/authz/admin-action', ['role_id' => $admin->role_id])
            ->assertForbidden();

        // RBAC-26: menu hidden in sidebar does not replace backend check on direct URL
        $homeHtml = $this->actingAsActiveUser($employee)->get(route('home'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Quản lý tài khoản', $homeHtml);

        $this->actingAsActiveUser($employee)
            ->get('/_test/authz/dept-task/'.$employee->id)
            ->assertForbidden();
    }

    public function test_rbac_27_to_31_and_35_sidebar_menus_match_all_four_roles_guest_and_dashboard_fallback(): void
    {
        $isolated = new RouteCollection;
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if ($route->getName() !== 'dashboard.index') {
                $isolated->add($route);
            }
        }
        $isolated->refreshNameLookups();
        app('router')->setRoutes($isolated);

        // RBAC-27: ADMIN
        $admin = User::factory()->admin()->mustChangePassword(false)->create();
        $adminHtml = $this->actingAsActiveUser($admin)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Quản lý tài khoản', $adminHtml);
        $this->assertStringContainsString('Nhật ký hoạt động', $adminHtml);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $adminHtml);
        // RBAC-35: Dashboard fallback links Tổng quan to home
        $this->assertStringContainsString('href="'.route('home').'"', $adminHtml);

        // RBAC-28: DIRECTOR
        $director = User::factory()->director()->mustChangePassword(false)->create();
        $directorHtml = $this->actingAsActiveUser($director)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Nhiệm vụ phòng ban', $directorHtml);
        $this->assertStringContainsString('Báo cáo nhiệm vụ', $directorHtml);
        $this->assertStringNotContainsString('Quản lý tài khoản', $directorHtml);

        // RBAC-29: MANAGER
        $manager = User::factory()->manager()->mustChangePassword(false)->create();
        $managerHtml = $this->actingAsActiveUser($manager)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Nhiệm vụ phòng ban', $managerHtml);
        $this->assertStringContainsString('Báo cáo nhiệm vụ', $managerHtml);
        $this->assertStringNotContainsString('Quản lý tài khoản', $managerHtml);

        // RBAC-30: EMPLOYEE
        $employee = User::factory()->employee()->mustChangePassword(false)->create();
        $employeeHtml = $this->actingAsActiveUser($employee)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Việc của tôi', $employeeHtml);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $employeeHtml);
        $this->assertStringNotContainsString('Quản lý tài khoản', $employeeHtml);

        // RBAC-31: Guest
        auth()->logout();
        $guestHtml = view('layouts.app')->render();
        $this->assertStringNotContainsString('Quản lý tài khoản', $guestHtml);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $guestHtml);
    }

    public function test_rbac_32_33_34_403_error_page_and_json_response_hide_sensitive_details(): void
    {
        $employee = User::factory()->employee()->mustChangePassword(false)->create();

        // RBAC-32 & 33: HTML 403 returns status 403, clean Vietnamese message, no stack trace/SQL
        $htmlResponse = $this->actingAsActiveUser($employee)->get('/_test/authz/dept-task/999');
        $htmlResponse->assertForbidden();
        $htmlResponse->assertSee('403');
        $htmlResponse->assertSee('Bạn không có quyền truy cập');
        $htmlResponse->assertSee('Về trang tổng quan');
        $htmlResponse->assertDontSee('Stack trace');
        $htmlResponse->assertDontSee('SQLSTATE');

        // RBAC-34: JSON request returns HTTP 403 JSON (not HTML login page)
        $jsonResponse = $this->actingAsActiveUser($employee)->getJson('/_test/authz/dept-task/999');
        $jsonResponse->assertForbidden();
        $jsonResponse->assertJsonStructure(['message']);
    }

    public function test_rbac_36_to_40_shared_test_helper_preserves_account_state_and_isolation(): void
    {
        // RBAC-36: sets matching session_version
        $activeUser = User::factory()->director()->mustChangePassword(false)->create(['session_version' => 7]);
        $this->actingAsActiveUser($activeUser);
        $this->assertSame(7, session()->get(AuthenticationService::SESSION_VERSION_KEY));

        // RBAC-37: does NOT activate locked user
        $lockedUser = User::factory()->admin()->inactive()->mustChangePassword(false)->create();
        $this->actingAsActiveUser($lockedUser)->get(route('home'))->assertRedirect(route('login'));
        $this->assertFalse($lockedUser->fresh()->is_active);

        // RBAC-38: does NOT clear must_change_password
        $forcedUser = User::factory()->manager()->mustChangePassword(true)->create();
        $this->actingAsActiveUser($forcedUser)->get(route('home'))->assertRedirect(route('password.edit'));
        $this->assertTrue($forcedUser->fresh()->must_change_password);

        // RBAC-39: does NOT grant extra roles
        $employee = User::factory()->employee()->mustChangePassword(false)->create();
        $this->actingAsActiveUser($employee)->post('/_test/authz/admin-action')->assertForbidden();
        $this->assertTrue($employee->fresh()->hasRole(RoleCode::EMPLOYEE));

        // RBAC-40: switching to another user cleanly replaces session_version without leakage
        $otherUser = User::factory()->admin()->mustChangePassword(false)->create(['session_version' => 2]);
        $this->actingAsActiveUser($otherUser);
        $this->assertSame(2, session()->get(AuthenticationService::SESSION_VERSION_KEY));
        $this->assertAuthenticatedAs($otherUser);
    }
}
