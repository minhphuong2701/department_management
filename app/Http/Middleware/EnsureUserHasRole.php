<?php

namespace App\Http\Middleware;

use App\Enums\RoleCode;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Restrict access to authenticated users whose server-side RoleCode matches
     * one of the explicitly configured roles (OR semantics, fail-closed, BR-02, FR-08, NFR-02).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! ($user instanceof User) || $roles === []) {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        $allowedRoles = [];

        foreach ($roles as $roleParameter) {
            $parsedRole = RoleCode::tryFrom(trim($roleParameter));

            // Fail closed if any role parameter on the route is misconfigured.
            if (! ($parsedRole instanceof RoleCode)) {
                abort(403, 'Bạn không có quyền truy cập chức năng này.');
            }

            $allowedRoles[] = $parsedRole;
        }

        $user->loadMissing('role');

        if (! $user->hasAnyRole(...$allowedRoles)) {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        return $next($request);
    }
}
