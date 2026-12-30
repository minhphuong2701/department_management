<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
    ) {}

    /**
     * Hiển thị giao diện đăng nhập nội bộ (FR-01).
     */
    public function show(): View
    {
        return view('auth.login');
    }

    /**
     * Xử lý yêu cầu đăng nhập bằng tên đăng nhập và mật khẩu (FR-05).
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $user = $this->authenticationService->attemptLogin(
            request: $request,
            username: (string) $request->validated('username'),
            password: (string) $request->validated('password'),
            throttleKey: $request->throttleKey(),
        );

        return redirect()->to(
            $this->authenticationService->resolveSafeIntendedUrl($request, $user)
        );
    }

    /**
     * Đăng xuất người dùng và hủy toàn bộ phiên làm việc hiện tại (FR-05).
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->authenticationService->logout($request);

        return redirect()
            ->route('login')
            ->with('success', 'Bạn đã đăng xuất khỏi hệ thống.');
    }

    /**
     * Hiển thị trang đích tạm thời sau đăng nhập khi module Dashboard của TV2 chưa tích hợp.
     */
    public function home(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('role');

        return view('auth.home', [
            'user' => $user,
        ]);
    }

    /**
     * Chuyển hướng tương thích từ /password/change-required sang trang đổi mật khẩu (FR-06).
     */
    public function passwordNotice(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        return redirect()->to($this->authenticationService->resolvePostLoginUrl($user));
    }
}
