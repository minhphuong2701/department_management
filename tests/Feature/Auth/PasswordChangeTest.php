<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Exceptions\Auth\InvalidSessionVersionException;
use App\Http\Middleware\EnsureAccountState;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Services\Auth\PasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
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

    public function test_pwd_01_02_guest_cannot_access_or_submit_password_change(): void
    {
        $this->get(route('password.edit'))->assertRedirect(route('login'));

        $this->patch(route('password.update'), [
            'current_password' => 'OldPass#2026',
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])->assertRedirect(route('login'));
    }

    public function test_pwd_03_34_35_authenticated_user_can_view_form_with_csrf_and_patch_without_mutating_db(): void
    {
        $user = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_pwd_view',
            'password' => 'CurrentPass#2026',
            'session_version' => 1,
        ]);
        $originalHash = $user->password;

        $this->loginUser($user, 'CurrentPass#2026');

        $response = $this->get(route('password.edit'));

        $response->assertOk();
        $response->assertSee('Đổi mật khẩu');
        $response->assertSee('id="sidebar-menu"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('name="_method" value="PATCH"', false);
        $response->assertSee('autocomplete="current-password"', false);
        $response->assertSee('autocomplete="new-password"', false);
        $response->assertSee('Hủy');

        // PWD-35: GET request does not mutate DB
        $fresh = $user->fresh();
        $this->assertSame($originalHash, $fresh->password);
        $this->assertSame(1, $fresh->session_version);
    }

    public function test_pwd_04_05_locked_account_and_invalid_session_version_cannot_change_password(): void
    {
        $lockedUser = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_pwd_locked',
            'password' => 'CurrentPass#2026',
        ]);
        $this->loginUser($lockedUser, 'CurrentPass#2026');
        $lockedUser->forceFill(['is_active' => false])->save();

        $this->patch(route('password.update'), [
            'current_password' => 'CurrentPass#2026',
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('CurrentPass#2026', $lockedUser->fresh()->password));
        $this->assertGuest();

        $revokedUser = User::factory()->manager()->mustChangePassword(false)->create([
            'username' => 'mgr_pwd_revoked',
            'password' => 'CurrentPass#2026',
            'session_version' => 1,
        ]);
        $this->loginUser($revokedUser, 'CurrentPass#2026');
        $revokedUser->forceFill(['session_version' => 2])->save();

        $this->patch(route('password.update'), [
            'current_password' => 'CurrentPass#2026',
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('CurrentPass#2026', $revokedUser->fresh()->password));
        $this->assertGuest();
    }

    #[DataProvider('allRolesProvider')]
    public function test_pwd_06_all_four_roles_can_change_their_own_password(RoleCode $roleCode): void
    {
        $user = User::factory()->forRole($roleCode)->mustChangePassword(false)->create([
            'username' => 'pwd_role_'.strtolower($roleCode->value),
            'password' => 'OldPass#2026',
            'session_version' => 1,
        ]);

        $this->loginUser($user, 'OldPass#2026');

        $response = $this->patch(route('password.update'), [
            'current_password' => 'OldPass#2026',
            'password' => 'UpdatedPass#2026',
            'password_confirmation' => 'UpdatedPass#2026',
        ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('UpdatedPass#2026', $fresh->password));
        $this->assertSame(2, $fresh->session_version);
    }

    /**
     * @return array<string, array{0: RoleCode}>
     */
    public static function allRolesProvider(): array
    {
        return [
            'admin' => [RoleCode::ADMIN],
            'director' => [RoleCode::DIRECTOR],
            'manager' => [RoleCode::MANAGER],
            'employee' => [RoleCode::EMPLOYEE],
        ];
    }

    public function test_pwd_07_to_14_and_38_validation_errors_preserve_db_and_never_flash_passwords(): void
    {
        $user = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_pwd_val',
            'password' => 'CurrentPass#2026',
            'session_version' => 3,
        ]);
        $originalHash = $user->password;

        $this->loginUser($user, 'CurrentPass#2026');

        // PWD-07, 09, 11: missing required fields
        $this->from(route('password.edit'))
            ->patch(route('password.update'), [])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors([
                'current_password' => 'Vui lòng nhập mật khẩu hiện tại.',
                'password' => 'Vui lòng nhập mật khẩu mới.',
                'password_confirmation' => 'Vui lòng nhập xác nhận mật khẩu mới.',
            ]);

        // PWD-08: wrong current password
        $this->from(route('password.edit'))
            ->patch(route('password.update'), [
                'current_password' => 'WrongCurrent#2026',
                'password' => 'NewStrong#2026',
                'password_confirmation' => 'NewStrong#2026',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);

        // PWD-10: too short (< 8 chars) and too long (> 72 bytes for bcrypt)
        $this->from(route('password.edit'))
            ->patch(route('password.update'), [
                'current_password' => 'CurrentPass#2026',
                'password' => 'short7!',
                'password_confirmation' => 'short7!',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');

        $tooLongPassword = str_repeat('a', 73);
        $this->from(route('password.edit'))
            ->patch(route('password.update'), [
                'current_password' => 'CurrentPass#2026',
                'password' => $tooLongPassword,
                'password_confirmation' => $tooLongPassword,
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');

        // PWD-12: confirmation mismatch
        $this->from(route('password.edit'))
            ->patch(route('password.update'), [
                'current_password' => 'CurrentPass#2026',
                'password' => 'NewStrong#2026',
                'password_confirmation' => 'Mismatch#2026',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors(['password' => 'Xác nhận mật khẩu mới không khớp.']);

        // PWD-13 & PWD-14: new password same as current password, and no password flashed/rendered
        $secretAttempt = 'CurrentPass#2026';
        $sameResponse = $this->from(route('password.edit'))
            ->followingRedirects()
            ->patch(route('password.update'), [
                'current_password' => $secretAttempt,
                'password' => $secretAttempt,
                'password_confirmation' => $secretAttempt,
            ]);

        $sameResponse->assertOk();
        $sameResponse->assertSee('Mật khẩu mới phải khác mật khẩu hiện tại.');
        $sameResponse->assertDontSee($secretAttempt);
        $this->assertNull(session()->getOldInput('current_password'));
        $this->assertNull(session()->getOldInput('password'));
        $this->assertNull(session()->getOldInput('password_confirmation'));

        // PWD-38: no partial DB mutation after failed attempts
        $fresh = $user->fresh();
        $this->assertSame($originalHash, $fresh->password);
        $this->assertSame(3, $fresh->session_version);
    }

    public function test_pwd_15_to_22_and_33_successful_change_updates_hash_regenerates_session_and_revokes_old_sessions(): void
    {
        $user = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'dir_pwd_success',
            'password' => 'OldPass#2026',
            'session_version' => 1,
        ]);
        $originalRoleId = $user->role_id;
        $originalUsername = $user->username;

        $this->loginUser($user, 'OldPass#2026');
        $sessionIdBeforeChange = session()->getId();

        // PWD-15, 16, 19, 20, 22, 33
        $response = $this->patch(route('password.update'), [
            'current_password' => 'OldPass#2026',
            'password' => 'BrandNewPass#2026',
            'password_confirmation' => 'BrandNewPass#2026',
        ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertNotSame('BrandNewPass#2026', $fresh->password);
        $this->assertTrue(Hash::check('BrandNewPass#2026', $fresh->password));
        $this->assertFalse(Hash::check('OldPass#2026', $fresh->password));
        $this->assertSame(2, $fresh->session_version);
        $this->assertSame($originalRoleId, $fresh->role_id);
        $this->assertSame($originalUsername, $fresh->username);
        $this->assertTrue($fresh->is_active);

        // Current session regenerated and stays valid
        $this->assertNotSame($sessionIdBeforeChange, session()->getId());
        $this->assertSame(2, session()->get(AuthenticationService::SESSION_VERSION_KEY));
        $this->get(route('home'))->assertOk();

        // PWD-21: simulate an older browser session still holding session_version = 1
        session()->put(AuthenticationService::SESSION_VERSION_KEY, 1);
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();

        // PWD-17: old password no longer works
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'OldPass#2026',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // PWD-18: new password works
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'BrandNewPass#2026',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($fresh);
    }

    public function test_pwd_23_to_30_force_change_password_workflow_blocks_until_changed_and_allows_logout(): void
    {
        Route::middleware(['web', 'auth', 'account.active'])
            ->get('/_test/business-module', static fn () => response('business-ok'))
            ->name('test.business');

        $user = User::factory()->employee()->mustChangePassword(true)->create([
            'username' => 'emp_force_pwd',
            'password' => 'TempPass#2026',
            'session_version' => 1,
        ]);

        // PWD-23: login redirects directly to password.edit
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'TempPass#2026',
        ])->assertRedirect(route('password.edit'));

        // Forced layout uses guest shell (no business sidebar, no Cancel button)
        $formPage = $this->get(route('password.edit'));
        $formPage->assertOk();
        $formPage->assertSee('Đổi mật khẩu lần đầu');
        $formPage->assertDontSee('id="sidebar-menu"', false);
        $formPage->assertSee('Đăng xuất');

        // PWD-24 & PWD-25: cannot access home or protected business route
        $this->get(route('home'))->assertRedirect(route('password.edit'));
        $this->get('/_test/business-module')->assertRedirect(route('password.edit'));

        // PWD-28: failed password change keeps must_change_password = true
        $this->from(route('password.edit'))
            ->patch(route('password.update'), [
                'current_password' => 'TempPass#2026',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->must_change_password);
        $this->assertSame(1, $user->fresh()->session_version);

        // PWD-26: user can still log out while forced
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Log back in and complete forced password change (PWD-27, 29, 30)
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'TempPass#2026',
        ])->assertRedirect(route('password.edit'));

        $this->patch(route('password.update'), [
            'current_password' => 'TempPass#2026',
            'password' => 'PermanentPass#2026',
            'password_confirmation' => 'PermanentPass#2026',
        ])->assertRedirect(route('home'))->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertFalse($fresh->must_change_password);
        $this->assertSame(2, $fresh->session_version);

        // PWD-29 & PWD-30: normal access works with no redirect loop
        $this->get(route('home'))->assertOk();
        $this->get('/_test/business-module')->assertOk()->assertSee('business-ok');
        $this->followingRedirects()->get('/')->assertOk();
    }

    public function test_pwd_31_32_client_cannot_tamper_with_other_users_or_privileged_fields(): void
    {
        $victim = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin_victim',
            'password' => 'VictimPass#2026',
            'session_version' => 5,
        ]);
        $victimOriginalHash = $victim->password;

        $attacker = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'emp_attacker',
            'password' => 'AttackerPass#2026',
            'session_version' => 1,
        ]);
        $attackerOriginalRoleId = $attacker->role_id;

        $this->loginUser($attacker, 'AttackerPass#2026');

        $this->patch(route('password.update'), [
            'user_id' => $victim->id,
            'role_id' => $victim->role_id,
            'is_active' => false,
            'session_version' => 999,
            'must_change_password' => true,
            'current_password' => 'AttackerPass#2026',
            'password' => 'NewAttackerPass#2026',
            'password_confirmation' => 'NewAttackerPass#2026',
        ])->assertRedirect(route('password.edit'));

        // Victim completely untouched
        $freshVictim = $victim->fresh();
        $this->assertSame($victimOriginalHash, $freshVictim->password);
        $this->assertSame(5, $freshVictim->session_version);

        // Attacker's privileged fields cannot be tampered
        $freshAttacker = $attacker->fresh();
        $this->assertSame($attackerOriginalRoleId, $freshAttacker->role_id);
        $this->assertTrue($freshAttacker->is_active);
        $this->assertFalse($freshAttacker->must_change_password);
        $this->assertSame(2, $freshAttacker->session_version);
    }

    public function test_pwd_36_37_intended_url_rejects_external_domain_and_cannot_bypass_forced_password_change(): void
    {
        // PWD-36: external untrusted intended URL falls back to safe internal home
        $normalUser = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'dir_external_intended',
            'password' => 'ValidPass#2026',
        ]);

        $this->withSession(['url.intended' => 'https://evil.example/phishing'])
            ->post(route('login.store'), [
                'username' => $normalUser->username,
                'password' => 'ValidPass#2026',
            ])
            ->assertRedirect(route('home'));

        $this->post(route('logout'));

        // Protocol-relative external URL also rejected
        $this->withSession(['url.intended' => '//evil.example/phishing'])
            ->post(route('login.store'), [
                'username' => $normalUser->username,
                'password' => 'ValidPass#2026',
            ])
            ->assertRedirect(route('home'));

        $this->post(route('logout'));

        // PWD-37: internal intended URL cannot bypass must_change_password = true
        $forcedUser = User::factory()->employee()->mustChangePassword(true)->create([
            'username' => 'emp_intended_bypass',
            'password' => 'TempPass#2026',
        ]);

        $this->withSession(['url.intended' => url('/home')])
            ->post(route('login.store'), [
                'username' => $forcedUser->username,
                'password' => 'TempPass#2026',
            ])
            ->assertRedirect(route('password.edit'));
    }

    public function test_pwd_39_42_43_mid_flight_session_version_change_is_rejected_inside_transaction(): void
    {
        $user = User::factory()->employee()->mustChangePassword(true)->create([
            'username' => 'emp_midflight_sv',
            'password' => 'TempPass#2026',
            'session_version' => 1,
        ]);
        $originalHash = $user->password;

        $this->loginUser($user, 'TempPass#2026');
        $this->assertSame(1, session()->get(AuthenticationService::SESSION_VERSION_KEY));

        // Simulate admin revoking sessions AFTER EnsureAccountState passed but BEFORE PasswordService locks the row
        $user->forceFill(['session_version' => 2])->save();

        $response = $this->withoutMiddleware(EnsureAccountState::class)
            ->patch(route('password.update'), [
                'current_password' => 'TempPass#2026',
                'password' => 'NewPass#2026',
                'password_confirmation' => 'NewPass#2026',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Phiên đăng nhập đã hết hiệu lực. Vui lòng đăng nhập lại.');
        $this->assertGuest();
        $this->assertNull(session()->get(AuthenticationService::SESSION_VERSION_KEY));

        // PWD-42 & PWD-43: DB untouched and revoked session is NOT synced to version 2
        $fresh = $user->fresh();
        $this->assertSame($originalHash, $fresh->password);
        $this->assertTrue($fresh->must_change_password);
        $this->assertSame(2, $fresh->session_version);
    }

    public function test_pwd_40_41_42_43_password_service_rejects_missing_or_invalid_session_version(): void
    {
        $passwordService = app(PasswordService::class);

        $user = User::factory()->director()->mustChangePassword(true)->create([
            'username' => 'dir_service_sv',
            'password' => 'TempPass#2026',
            'session_version' => 3,
        ]);
        $originalHash = $user->password;

        foreach ([null, 'invalid-version', 2] as $badSessionVersion) {
            $this->actingAs($user);
            $session = $this->app['session.store'];
            $session->start();
            if ($badSessionVersion === null) {
                $session->forget(AuthenticationService::SESSION_VERSION_KEY);
            } else {
                $session->put(AuthenticationService::SESSION_VERSION_KEY, $badSessionVersion);
            }

            $request = Request::create('/password', 'PATCH');
            $request->setLaravelSession($session);

            $thrown = false;
            try {
                $passwordService->changePassword($request, $user, 'TempPass#2026', 'ValidNew#2026');
            } catch (InvalidSessionVersionException) {
                $thrown = true;
            }

            $this->assertTrue($thrown, 'Expected InvalidSessionVersionException for invalid session_version');
            $this->assertGuest();
            $this->assertNull($session->get(AuthenticationService::SESSION_VERSION_KEY));

            $fresh = $user->fresh();
            $this->assertSame($originalHash, $fresh->password);
            $this->assertTrue($fresh->must_change_password);
            $this->assertSame(3, $fresh->session_version);
        }
    }

    public function test_pwd_44_45_valid_session_increments_once_and_wrong_current_password_keeps_session_active(): void
    {
        $user = User::factory()->manager()->mustChangePassword(false)->create([
            'username' => 'mgr_sv_exact',
            'password' => 'CurrentPass#2026',
            'session_version' => 3,
        ]);

        $this->loginUser($user, 'CurrentPass#2026');

        // PWD-45: wrong current password fails validation without logging the user out
        $this->from(route('password.edit'))
            ->patch(route('password.update'), [
                'current_password' => 'WrongPass#2026',
                'password' => 'BrandNew#2026',
                'password_confirmation' => 'BrandNew#2026',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(3, session()->get(AuthenticationService::SESSION_VERSION_KEY));
        $this->assertSame(3, $user->fresh()->session_version);

        // PWD-44: valid password change increments session_version by exactly 1
        $this->patch(route('password.update'), [
            'current_password' => 'CurrentPass#2026',
            'password' => 'BrandNew#2026',
            'password_confirmation' => 'BrandNew#2026',
        ])->assertRedirect(route('password.edit'))->assertSessionHas('success');

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertSame(4, $user->fresh()->session_version);
        $this->assertSame(4, session()->get(AuthenticationService::SESSION_VERSION_KEY));
    }
}
