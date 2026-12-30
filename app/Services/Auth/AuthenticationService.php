<?php

namespace App\Services\Auth;

use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class AuthenticationService
{
    public const SESSION_VERSION_KEY = 'auth.session_version';

    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    /**
     * Authenticate an active user by username and password with rate limiting (FR-05, NFR-01).
     *
     * @throws ValidationException
     */
    public function attemptLogin(Request $request, string $username, string $password, string $throttleKey): User
    {
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.",
            ]);
        }

        $authenticated = Auth::attempt([
            'username' => $username,
            'password' => $password,
            'is_active' => true,
        ]);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'username' => 'Thông tin đăng nhập không chính xác hoặc tài khoản đã bị khóa.',
            ]);
        }

        $user = Auth::user();

        if (! ($user instanceof User) || ! $this->hasValidRole($user)) {
            $this->logout($request);

            throw ValidationException::withMessages([
                'username' => 'Tài khoản chưa được cấu hình vai trò hợp lệ. Vui lòng liên hệ quản trị viên.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_VERSION_KEY, (int) $user->session_version);

        return $user;
    }

    /**
     * Safely verify that the user has an assigned role whose raw code maps to RoleCode
     * without triggering a ValueError from backed enum casting on corrupted data.
     */
    public function hasValidRole(User $user): bool
    {
        $role = $user->loadMissing('role')->role;

        if ($role === null) {
            return false;
        }

        $rawCode = $role->getRawOriginal('code');

        return is_string($rawCode) && RoleCode::tryFrom($rawCode) !== null;
    }

    /**
     * Terminate the current authenticated session safely (FR-05).
     */
    public function logout(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Determine the safe internal post-login destination without creating redirect loops.
     */
    public function resolvePostLoginUrl(User $user): string
    {
        if ($user->must_change_password) {
            if (Route::has('password.edit')) {
                return route('password.edit');
            }

            return route('password.notice');
        }

        if (Route::has('dashboard.index')) {
            return route('dashboard.index');
        }

        return route('home');
    }

    /**
     * Resolve a strictly validated internal intended URL after login, preventing open redirects,
     * redirect loops, and bypassing must_change_password.
     */
    public function resolveSafeIntendedUrl(Request $request, User $user): string
    {
        $fallback = $this->resolvePostLoginUrl($user);
        $intended = $request->session()->pull('url.intended');

        if ($user->must_change_password || ! is_string($intended) || trim($intended) === '') {
            return $fallback;
        }

        $intended = trim($intended);

        // Reject protocol-relative URLs (e.g. //evil.example) or control characters.
        if (str_starts_with($intended, '//') || preg_match('/[\r\n]/', $intended) === 1) {
            return $fallback;
        }

        $parsed = parse_url($intended);
        if (! is_array($parsed)) {
            return $fallback;
        }

        // Reject any external scheme or host.
        if (isset($parsed['scheme']) || isset($parsed['host'])) {
            $expectedHost = strtolower($request->getHost());
            $actualHost = strtolower((string) ($parsed['host'] ?? ''));
            $expectedPort = $request->getPort();
            $actualPort = $parsed['port'] ?? ($parsed['scheme'] === 'https' ? 443 : 80);

            if (
                ! in_array(strtolower((string) ($parsed['scheme'] ?? '')), ['http', 'https'], true)
                || $actualHost !== $expectedHost
                || (int) $actualPort !== (int) $expectedPort
            ) {
                return $fallback;
            }
        }

        $path = '/'.ltrim((string) ($parsed['path'] ?? '/'), '/');
        $disallowedPaths = ['/login', '/logout', '/password', '/password/change-required'];

        if (in_array(rtrim($path, '/') ?: '/', $disallowedPaths, true)) {
            return $fallback;
        }

        return $intended;
    }
}
