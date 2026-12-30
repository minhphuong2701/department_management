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
     * Giới hạn quyền truy cập theo vai trò (RoleCode) lưu trên server.
     *
     * Áp dụng ngữ nghĩa OR giữa các vai trò được khai báo và fail-closed (403)
     * nếu cấu hình route không hợp lệ hoặc người dùng không đủ quyền (BR-02, FR-08, NFR-02).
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

            // Từ chối ngay (fail-closed) nếu tham số vai trò trên route bị khai báo sai.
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
