<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_auth_01_and_02_guest_can_view_login_form_with_required_fields_and_csrf(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Đăng nhập nội bộ');
        $response->assertSee('name="username"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('autocomplete="username"', false);
        $response->assertSee('autocomplete="current-password"', false);
        $response->assertSee('data-password-toggle="password"', false);
        $response->assertDontSee('Đăng ký tài khoản');
    }

    public function test_auth_03_active_user_can_login_with_valid_username_and_password(): void
    {
        $user = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'director_login_ok',
            'password' => 'ValidPass#2026',
        ]);

        $response = $this->post(route('login.store'), [
            'username' => '  director_login_ok  ',
            'password' => 'ValidPass#2026',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('director_login_ok');
        $homeResponse->assertSee('Giám đốc');
        $homeResponse->assertSee('Nhiệm vụ phòng ban');
    }

    public function test_auth_04_05_06_09_invalid_credentials_unknown_user_and_locked_account_share_generic_error(): void
    {
        $activeUser = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_wrong_pass',
            'password' => 'CorrectPass#2026',
        ]);

        $lockedUser = User::factory()->employee()->inactive()->mustChangePassword(false)->create([
            'username' => 'emp_locked',
            'password' => 'CorrectPass#2026',
        ]);

        // AUTH-04: wrong password
        $wrongPassResponse = $this->from(route('login'))->post(route('login.store'), [
            'username' => $activeUser->username,
            'password' => 'WrongPass#999',
        ]);
        $wrongPassResponse->assertRedirect(route('login'));
        $wrongPassResponse->assertSessionHasErrors('username');
        $this->assertGuest();
        $wrongPassMessage = session('errors')->first('username');

        // AUTH-05: non-existent username
        $unknownResponse = $this->from(route('login'))->post(route('login.store'), [
            'username' => 'nonexistent_user_xyz',
            'password' => 'WrongPass#999',
        ]);
        $unknownResponse->assertRedirect(route('login'));
        $unknownResponse->assertSessionHasErrors('username');
        $this->assertGuest();
        $unknownMessage = session('errors')->first('username');

        // AUTH-06: locked account with valid password
        $lockedResponse = $this->from(route('login'))->post(route('login.store'), [
            'username' => $lockedUser->username,
            'password' => 'CorrectPass#2026',
        ]);
        $lockedResponse->assertRedirect(route('login'));
        $lockedResponse->assertSessionHasErrors('username');
        $this->assertGuest();
        $lockedMessage = session('errors')->first('username');

        // AUTH-09: generic error does not reveal account existence or lock state
        $this->assertSame($wrongPassMessage, $unknownMessage);
        $this->assertSame($wrongPassMessage, $lockedMessage);
    }

    public function test_auth_07_and_08_validation_requires_username_and_password(): void
    {
        $emptyUsername = $this->from(route('login'))->post(route('login.store'), [
            'username' => '   ',
            'password' => 'SomePass#2026',
        ]);
        $emptyUsername->assertRedirect(route('login'));
        $emptyUsername->assertSessionHasErrors(['username' => 'Vui lòng nhập tên đăng nhập.']);
        $this->assertGuest();

        $emptyPassword = $this->from(route('login'))->post(route('login.store'), [
            'username' => 'some_user',
            'password' => '',
        ]);
        $emptyPassword->assertRedirect(route('login'));
        $emptyPassword->assertSessionHasErrors(['password' => 'Vui lòng nhập mật khẩu.']);
        $this->assertGuest();
    }

    public function test_auth_10_and_11_login_regenerates_session_id_and_stores_session_version(): void
    {
        $user = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_session_check',
            'password' => 'ValidPass#2026',
            'session_version' => 4,
        ]);

        $this->get(route('login'));
        $sessionIdBefore = session()->getId();

        $response = $this->post(route('login.store'), [
            'username' => 'admin_session_check',
            'password' => 'ValidPass#2026',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertNotSame($sessionIdBefore, session()->getId());
        $this->assertSame(4, session()->get(AuthenticationService::SESSION_VERSION_KEY));
        $this->assertAuthenticatedAs($user);
    }

    public function test_auth_12_and_13_logout_invalidates_session_and_blocks_protected_access(): void
    {
        $user = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_logout_test',
            'password' => 'ValidPass#2026',
        ]);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect(route('home'));

        $sessionIdWhileLoggedIn = session()->getId();

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($sessionIdWhileLoggedIn, session()->getId());
        $this->assertNull(session()->get(AuthenticationService::SESSION_VERSION_KEY));

        // AUTH-13: protected route is no longer accessible after logout
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_auth_14_and_15_no_get_logout_and_no_public_registration_routes(): void
    {
        $this->get('/logout')->assertMethodNotAllowed();
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'username' => 'new_user',
            'password' => 'Secret#2026',
        ])->assertNotFound();
    }

    public function test_auth_16_and_17_guest_redirected_to_login_and_authenticated_user_redirected_away_from_login(): void
    {
        // AUTH-16: guest accessing protected routes
        $this->get(route('password.notice'))->assertRedirect(route('login'));
        $this->get(route('home'))->assertRedirect(route('login'));

        // AUTH-17: authenticated user visiting login page
        $user = User::factory()->manager()->mustChangePassword(false)->create([
            'username' => 'mgr_guest_guard',
            'password' => 'ValidPass#2026',
        ]);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect(route('home'));

        $this->get(route('login'))->assertRedirect(route('home'));
    }

    public function test_auth_18_and_19_rate_limiting_throttles_failed_attempts_and_resets_on_success(): void
    {
        $user = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_throttle_test',
            'password' => 'ValidPass#2026',
        ]);

        $throttleKey = 'emp_throttle_test|127.0.0.1';
        RateLimiter::clear($throttleKey);

        // 4 failed attempts -> still allowed to succeed on attempt 5
        for ($i = 0; $i < 4; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'username' => $user->username,
                'password' => 'WrongPass#'.$i,
            ])->assertSessionHasErrors('username');
        }

        // AUTH-19: valid login clears rate limiter
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect(route('home'));
        $this->assertSame(0, RateLimiter::attempts($throttleKey));

        $this->post(route('logout'))->assertRedirect(route('login'));

        // AUTH-18: 5 failed attempts trigger throttle on the 6th attempt without locking is_active
        for ($i = 0; $i < AuthenticationService::MAX_ATTEMPTS; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'username' => $user->username,
                'password' => 'WrongAgain#'.$i,
            ])->assertSessionHasErrors('username');
        }

        $throttled = $this->from(route('login'))->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ]);
        $throttled->assertRedirect(route('login'));
        $throttled->assertSessionHasErrors('username');
        $this->assertStringContainsString('quá nhiều lần', session('errors')->first('username'));
        $this->assertGuest();

        // Account is_active must remain true (rate limit is separate from Admin lock)
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_auth_20_temporary_password_user_is_restricted_from_protected_pages_but_can_logout(): void
    {
        $user = User::factory()->employee()->mustChangePassword(true)->create([
            'username' => 'emp_temp_pass',
            'password' => 'TempPass#2026',
        ]);

        $loginResponse = $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'TempPass#2026',
        ]);

        $loginResponse->assertRedirect(route('password.edit'));
        $this->assertAuthenticatedAs($user);

        // Direct URL access to protected landing page is blocked and redirected to password.edit
        $this->get(route('home'))->assertRedirect(route('password.edit'));

        // Legacy password.notice route cleanly redirects to password.edit without loops
        $this->get(route('password.notice'))->assertRedirect(route('password.edit'));

        $editResponse = $this->get(route('password.edit'));
        $editResponse->assertOk();
        $editResponse->assertSee('Đổi mật khẩu lần đầu');
        $editResponse->assertSee($user->username);

        // User can still log out
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_auth_21_account_locked_after_login_cannot_continue_using_existing_session(): void
    {
        $user = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_mid_lock',
            'password' => 'ValidPass#2026',
        ]);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertOk();

        // Admin locks the account while session is active
        $user->forceFill(['is_active' => false])->save();

        $nextResponse = $this->get(route('home'));
        $nextResponse->assertRedirect(route('login'));
        $nextResponse->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_auth_22_invalid_session_version_forces_logout(): void
    {
        $user = User::factory()->manager()->mustChangePassword(false)->create([
            'username' => 'mgr_version_bump',
            'password' => 'ValidPass#2026',
            'session_version' => 1,
        ]);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertOk();

        // Admin resets password / revokes sessions by incrementing session_version
        $user->forceFill(['session_version' => 2])->save();

        $nextResponse = $this->get(route('home'));
        $nextResponse->assertRedirect(route('login'));
        $nextResponse->assertSessionHas('error');
        $this->assertGuest();
    }

    #[DataProvider('roleLoginProvider')]
    public function test_auth_23_all_four_roles_can_authenticate_with_valid_factory_data(
        RoleCode $roleCode,
        string $expectedRoleLabel,
        string $expectedMenuLabel,
    ): void {
        $user = User::factory()->forRole($roleCode)->mustChangePassword(false)->create([
            'username' => 'role_'.strtolower($roleCode->value),
            'password' => 'RolePass#2026',
        ]);

        $response = $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'RolePass#2026',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSee($user->username);
        $home->assertSee($expectedRoleLabel);
        $home->assertSee($expectedMenuLabel);
    }

    /**
     * @return array<string, array{0: RoleCode, 1: string, 2: string}>
     */
    public static function roleLoginProvider(): array
    {
        return [
            'admin' => [RoleCode::ADMIN, 'Quản trị viên', 'Quản lý tài khoản'],
            'director' => [RoleCode::DIRECTOR, 'Giám đốc', 'Nhiệm vụ phòng ban'],
            'manager' => [RoleCode::MANAGER, 'Trưởng phòng', 'Nhiệm vụ phòng ban'],
            'employee' => [RoleCode::EMPLOYEE, 'Nhân viên', 'Việc của tôi'],
        ];
    }

    public function test_auth_24_failed_login_preserves_username_and_never_flashes_or_renders_password(): void
    {
        $secretPassword = 'NeverEchoThisPassword#987';

        $response = $this->from(route('login'))->followingRedirects()->post(route('login.store'), [
            'username' => 'kept_username',
            'password' => $secretPassword,
        ]);

        $response->assertOk();
        $response->assertSee('value="kept_username"', false);
        $response->assertDontSee($secretPassword);
        $this->assertNull(session()->getOldInput('password'));
    }

    public function test_auth_25_no_redirect_loop_when_dashboard_or_password_edit_routes_are_absent(): void
    {
        // Guest on root -> /login (200)
        $this->followingRedirects()->get('/')->assertOk()->assertSee('Đăng nhập nội bộ');

        // Normal user on root -> /home (200)
        $normalUser = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_no_loop',
            'password' => 'ValidPass#2026',
        ]);
        $this->post(route('login.store'), [
            'username' => $normalUser->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect(route('home'));
        $this->followingRedirects()->get('/')->assertOk()->assertSee('admin_no_loop');
        $this->post(route('logout'));

        // Temp-password user on root, /login, & /password/change-required -> /password (200)
        $tempUser = User::factory()->employee()->mustChangePassword(true)->create([
            'username' => 'emp_no_loop',
            'password' => 'TempPass#2026',
        ]);
        $this->post(route('login.store'), [
            'username' => $tempUser->username,
            'password' => 'TempPass#2026',
        ])->assertRedirect(route('password.edit'));
        $this->followingRedirects()->get('/')->assertOk()->assertSee('Đổi mật khẩu lần đầu');
        $this->followingRedirects()->get(route('login'))->assertOk()->assertSee('Đổi mật khẩu lần đầu');
        $this->followingRedirects()->get(route('password.notice'))->assertOk()->assertSee('Đổi mật khẩu lần đầu');
    }

    public function test_auth_26_invalid_role_is_rejected_safely_on_login_without_leaking_session(): void
    {
        $invalidRoleId = DB::table('roles')->insertGetId([
            'code' => 'LEGACY_UNKNOWN',
            'name' => 'Vai trò không hợp lệ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->mustChangePassword(false)->create([
            'role_id' => $invalidRoleId,
            'username' => 'user_invalid_role',
            'password' => 'ValidPass#2026',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertNull(session()->get(AuthenticationService::SESSION_VERSION_KEY));
    }

    public function test_auth_27_missing_session_version_is_rejected_by_ensure_account_state(): void
    {
        $user = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_missing_sv',
            'password' => 'ValidPass#2026',
        ]);

        // Simulate an authenticated session that lacks auth.session_version
        $response = $this->actingAs($user)->get(route('home'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_auth_28_login_redirects_to_intended_internal_url(): void
    {
        Route::middleware(['web', 'auth', 'account.active'])
            ->get('/_test/protected-intended', static fn () => response('intended-ok'))
            ->name('test.intended');

        $user = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'director_intended',
            'password' => 'ValidPass#2026',
        ]);

        $this->get('/_test/protected-intended')->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect('/_test/protected-intended');

        $this->get('/_test/protected-intended')->assertOk()->assertSee('intended-ok');
    }

    public function test_auth_29_authenticated_route_with_account_active_works_without_employee_profile(): void
    {
        $this->assertTrue(Schema::hasTable('employees'));

        Route::middleware(['web', 'auth', 'account.active'])
            ->get('/_test/module-compat', static fn () => response('module-ok'));

        $employee = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_no_employee_profile',
            'password' => 'ValidPass#2026',
        ]);

        $this->assertNull($employee->employee);

        $this->post(route('login.store'), [
            'username' => $employee->username,
            'password' => 'ValidPass#2026',
        ])->assertRedirect(route('home'));

        $this->get('/_test/module-compat')->assertOk()->assertSee('module-ok');
    }
}
