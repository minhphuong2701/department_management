<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountState
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
    ) {}

    /**
     * Kiểm tra trạng thái hoạt động của tài khoản, đối chiếu session_version và
     * chặn truy cập nếu người dùng chưa đổi mật khẩu tạm (FR-06, FR-09, NFR-01).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! ($user instanceof User)) {
            return $next($request);
        }

        $freshUser = User::query()->with('role')->find($user->getKey());

        if (! ($freshUser instanceof User) || ! $freshUser->is_active || ! $this->authenticationService->hasValidRole($freshUser)) {
            $this->authenticationService->logout($request);

            return redirect()
                ->route('login')
                ->with('error', 'Tài khoản của bạn đã bị khóa hoặc không còn hợp lệ. Vui lòng liên hệ quản trị viên.');
        }

        $sessionVersion = $request->session()->get(AuthenticationService::SESSION_VERSION_KEY);

        if ($sessionVersion === null || (int) $sessionVersion !== (int) $freshUser->session_version) {
            $this->authenticationService->logout($request);

            return redirect()
                ->route('login')
                ->with('error', 'Phiên đăng nhập đã hết hiệu lực. Vui lòng đăng nhập lại.');
        }

        Auth::setUser($freshUser);

        if ($freshUser->must_change_password && ! $request->routeIs('password.notice', 'password.edit', 'password.update', 'logout')) {
            $targetRoute = Route::has('password.edit') ? 'password.edit' : 'password.notice';

            return redirect()
                ->route($targetRoute)
                ->with('warning', 'Bạn bắt buộc phải đổi mật khẩu tạm trước khi truy cập các chức năng khác.');
        }

        return $next($request);
    }
}
