<?php

namespace App\Services\Auth;

use App\Exceptions\Auth\InvalidSessionVersionException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordService
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
    ) {}

    /**
     * Change the authenticated user's password atomically, revalidating session_version
     * inside the row-locked transaction before committing, clearing must_change_password,
     * incrementing session_version, and keeping only the current session valid (FR-06, NFR-01).
     *
     * @throws InvalidSessionVersionException
     * @throws ValidationException
     */
    public function changePassword(
        Request $request,
        User $authenticatedUser,
        string $currentPassword,
        string $newPassword,
    ): User {
        $rawSessionVersion = $request->session()->get(AuthenticationService::SESSION_VERSION_KEY);
        $hasValidSessionVersionType = is_int($rawSessionVersion)
            || (is_string($rawSessionVersion) && ctype_digit($rawSessionVersion));

        try {
            /** @var User $updatedUser */
            $updatedUser = DB::transaction(function () use (
                $authenticatedUser,
                $currentPassword,
                $newPassword,
                $rawSessionVersion,
                $hasValidSessionVersionType,
            ): User {
                $lockedUser = User::query()
                    ->with('role')
                    ->lockForUpdate()
                    ->find($authenticatedUser->getKey());

                if (
                    ! ($lockedUser instanceof User)
                    || ! $lockedUser->is_active
                    || ! $this->authenticationService->hasValidRole($lockedUser)
                ) {
                    throw new InvalidSessionVersionException(
                        'Tài khoản của bạn đã bị khóa hoặc không còn hợp lệ. Vui lòng đăng nhập lại.'
                    );
                }

                // Revalidate server-side session_version on the locked row to block revoked sessions
                // that passed EnsureAccountState right before an admin revoked or changed session_version.
                if (
                    ! $hasValidSessionVersionType
                    || (int) $rawSessionVersion !== (int) $lockedUser->session_version
                ) {
                    throw new InvalidSessionVersionException;
                }

                // Re-verify inside the row lock to prevent concurrent requests with the same old password
                // from overwriting a newer password or double-incrementing session_version.
                if (! Hash::check($currentPassword, $lockedUser->password)) {
                    throw ValidationException::withMessages([
                        'current_password' => 'Mật khẩu hiện tại không chính xác.',
                    ]);
                }

                if (Hash::check($newPassword, $lockedUser->password)) {
                    throw ValidationException::withMessages([
                        'password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
                    ]);
                }

                // User model casts 'password' => 'hashed', so passing plaintext hashes it exactly once.
                $lockedUser->forceFill([
                    'password' => $newPassword,
                    'must_change_password' => false,
                    'session_version' => ((int) $lockedUser->session_version) + 1,
                ])->save();

                // AuditLogService integration point for W3-1 (never log plaintext or hashed passwords).
                return $lockedUser;
            });
        } catch (InvalidSessionVersionException $exception) {
            // Revoke the invalid session safely AFTER the database transaction has rolled back.
            $this->authenticationService->logout($request);

            throw $exception;
        }

        // Only update the active session after the database transaction commits.
        Auth::setUser($updatedUser);
        $request->session()->regenerate();
        $request->session()->put(
            AuthenticationService::SESSION_VERSION_KEY,
            (int) $updatedUser->session_version,
        );

        return $updatedUser;
    }
}
