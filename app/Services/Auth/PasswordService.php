<?php

namespace App\Services\Auth;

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
     * Change the authenticated user's password atomically, clear must_change_password,
     * increment session_version to revoke older sessions, and keep the current session valid (FR-06, NFR-01).
     *
     * @throws ValidationException
     */
    public function changePassword(
        Request $request,
        User $authenticatedUser,
        string $currentPassword,
        string $newPassword,
    ): User {
        /** @var User $updatedUser */
        $updatedUser = DB::transaction(function () use ($authenticatedUser, $currentPassword, $newPassword): User {
            $lockedUser = User::query()
                ->with('role')
                ->lockForUpdate()
                ->find($authenticatedUser->getKey());

            if (
                ! ($lockedUser instanceof User)
                || ! $lockedUser->is_active
                || ! $this->authenticationService->hasValidRole($lockedUser)
            ) {
                throw ValidationException::withMessages([
                    'current_password' => 'Tài khoản không còn hợp lệ để thực hiện đổi mật khẩu.',
                ]);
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
