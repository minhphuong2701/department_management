<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Services\Auth\AuthenticationService;

trait InteractsWithAuthenticatedUsers
{
    /**
     * Authenticate the given user in tests with their current server-side session_version
     * so routes protected by `account.active` behave accurately without mutating user state
     * or bypassing EnsureAccountState / Authorization.
     */
    protected function actingAsActiveUser(User $user, ?string $guard = null): static
    {
        return $this
            ->actingAs($user, $guard)
            ->withSession([
                AuthenticationService::SESSION_VERSION_KEY => (int) $user->session_version,
            ]);
    }
}
