<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    private ?RouteCollectionInterface $originalRoutes = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->originalRoutes = app('router')->getRoutes();

        Route::middleware(['web', 'auth', 'account.active', 'role:ADMIN'])
            ->get('/_test/rbac/admin-only', static fn () => response('admin-ok'));

        Route::middleware(['web', 'auth', 'account.active', 'role:DIRECTOR'])
            ->get('/_test/rbac/director-only', static fn () => response('director-ok'));

        Route::middleware(['web', 'auth', 'account.active', 'role:MANAGER'])
            ->get('/_test/rbac/manager-only', static fn () => response('manager-ok'));

        Route::middleware(['web', 'auth', 'account.active', 'role:EMPLOYEE'])
            ->get('/_test/rbac/employee-only', static fn () => response('employee-ok'));

        Route::middleware(['web', 'auth', 'account.active', 'role:DIRECTOR,MANAGER'])
            ->get('/_test/rbac/director-or-manager', static fn () => response('dir-mgr-ok'));

        Route::middleware(['web', 'auth', 'account.active', 'role:INVALID_ROLE'])
            ->get('/_test/rbac/misconfigured', static fn () => response('never-ok'));

        Route::middleware(['web', 'auth', 'account.active', 'role:ADMIN,INVALID_ROLE'])
            ->get('/_test/rbac/mixed-invalid-role', static fn () => response('never-ok'));

        Route::middleware(['web', 'auth', 'account.active', 'role'])
            ->get('/_test/rbac/empty-role', static fn () => response('never-ok'));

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

    public function test_rbac_01_guest_is_redirected_to_login_on_role_protected_route(): void
    {
        $this->get('/_test/rbac/admin-only')->assertRedirect(route('login'));
        $this->get('/_test/rbac/director-or-manager')->assertRedirect(route('login'));
    }

    public function test_rbac_02_to_09_single_role_enforcement_and_no_admin_bypass(): void
    {
        $admin = User::factory()->admin()->mustChangePassword(false)->create();
        $director = User::factory()->director()->mustChangePassword(false)->create();
        $manager = User::factory()->manager()->mustChangePassword(false)->create();
        $employee = User::factory()->employee()->mustChangePassword(false)->create();

        // RBAC-02, 03, 04, 05: ADMIN-only route
        $this->actingAsActiveUser($admin)->get('/_test/rbac/admin-only')->assertOk()->assertSee('admin-ok');
        $this->actingAsActiveUser($director)->get('/_test/rbac/admin-only')->assertForbidden();
        $this->actingAsActiveUser($manager)->get('/_test/rbac/admin-only')->assertForbidden();
        $this->actingAsActiveUser($employee)->get('/_test/rbac/admin-only')->assertForbidden();

        // RBAC-06, 07, 08: each role accesses its own route
        $this->actingAsActiveUser($director)->get('/_test/rbac/director-only')->assertOk()->assertSee('director-ok');
        $this->actingAsActiveUser($manager)->get('/_test/rbac/manager-only')->assertOk()->assertSee('manager-ok');
        $this->actingAsActiveUser($employee)->get('/_test/rbac/employee-only')->assertOk()->assertSee('employee-ok');

        // RBAC-09: ADMIN does NOT automatically bypass DIRECTOR-only business route (BR-02)
        $this->actingAsActiveUser($admin)->get('/_test/rbac/director-only')->assertForbidden();
    }

    public function test_rbac_10_11_multi_role_or_semantics_and_403_for_disallowed_roles(): void
    {
        $admin = User::factory()->admin()->mustChangePassword(false)->create();
        $director = User::factory()->director()->mustChangePassword(false)->create();
        $manager = User::factory()->manager()->mustChangePassword(false)->create();
        $employee = User::factory()->employee()->mustChangePassword(false)->create();

        $this->actingAsActiveUser($director)->get('/_test/rbac/director-or-manager')->assertOk();
        $this->actingAsActiveUser($manager)->get('/_test/rbac/director-or-manager')->assertOk();
        $this->actingAsActiveUser($admin)->get('/_test/rbac/director-or-manager')->assertForbidden();
        $this->actingAsActiveUser($employee)->get('/_test/rbac/director-or-manager')->assertForbidden();
    }

    public function test_rbac_12_13_misconfigured_or_empty_role_parameters_fail_closed_with_403(): void
    {
        $admin = User::factory()->admin()->mustChangePassword(false)->create();

        $this->actingAsActiveUser($admin)->get('/_test/rbac/misconfigured')->assertForbidden();
        $this->actingAsActiveUser($admin)->get('/_test/rbac/mixed-invalid-role')->assertForbidden();
        $this->actingAsActiveUser($admin)->get('/_test/rbac/empty-role')->assertForbidden();
    }

    public function test_rbac_14_to_21_integration_with_account_state_and_live_role_changes(): void
    {
        // RBAC-14: locked user is revoked and redirected to login
        $locked = User::factory()->admin()->inactive()->mustChangePassword(false)->create();
        $this->actingAsActiveUser($locked)->get('/_test/rbac/admin-only')->assertRedirect(route('login'));
        $this->assertGuest();

        // RBAC-15: mismatched session_version is revoked
        $revoked = User::factory()->admin()->mustChangePassword(false)->create(['session_version' => 2]);
        $this->actingAs($revoked)
            ->withSession(['auth.session_version' => 1])
            ->get('/_test/rbac/admin-only')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // RBAC-16: missing session_version is rejected
        $missingSv = User::factory()->admin()->mustChangePassword(false)->create();
        $this->actingAs($missingSv)->get('/_test/rbac/admin-only')->assertRedirect(route('login'));
        $this->assertGuest();

        // RBAC-17, 18, 19: must_change_password user cannot bypass via matching role route,
        // can still visit password.edit and logout
        $forced = User::factory()->admin()->mustChangePassword(true)->create();
        $this->actingAsActiveUser($forced)->get('/_test/rbac/admin-only')->assertRedirect(route('password.edit'));
        $this->actingAsActiveUser($forced)->get(route('password.edit'))->assertOk();
        $this->actingAsActiveUser($forced)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // RBAC-20: role updated in DB takes effect on the very next request
        $demoted = User::factory()->admin()->mustChangePassword(false)->create();
        $this->actingAsActiveUser($demoted)->get('/_test/rbac/admin-only')->assertOk();

        $employeeRole = Role::query()->firstOrCreate(
            ['code' => RoleCode::EMPLOYEE->value],
            ['name' => RoleCode::EMPLOYEE->label()],
        );
        $demoted->forceFill(['role_id' => $employeeRole->id])->save();

        $this->actingAsActiveUser($demoted)->get('/_test/rbac/admin-only')->assertForbidden();

        // RBAC-21: user with corrupted/invalid role in DB is rejected safely without 500
        $invalidRoleId = DB::table('roles')->insertGetId([
            'code' => 'CORRUPT_ROLE',
            'name' => 'Corrupt',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $corruptUser = User::factory()->mustChangePassword(false)->create(['role_id' => $invalidRoleId]);
        $this->actingAsActiveUser($corruptUser)->get('/_test/rbac/admin-only')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
