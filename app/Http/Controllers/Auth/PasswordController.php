<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\Auth\InvalidSessionVersionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Services\Auth\PasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function __construct(
        private readonly PasswordService $passwordService,
        private readonly AuthenticationService $authenticationService,
    ) {}

    /**
     * Hiển thị biểu mẫu đổi mật khẩu bắt buộc (mật khẩu tạm) hoặc tự nguyện (FR-06).
     */
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isForced = (bool) $user->must_change_password;

        return view('auth.change-password', [
            'user' => $user,
            'isForced' => $isForced,
            'cancelUrl' => $isForced ? null : $this->authenticationService->resolvePostLoginUrl($user),
        ]);
    }

    /**
     * Cập nhật mật khẩu người dùng đang đăng nhập và thu hồi các phiên cũ (FR-06, NFR-01).
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $wasForced = (bool) $user->must_change_password;

        try {
            $updatedUser = $this->passwordService->changePassword(
                request: $request,
                authenticatedUser: $user,
                currentPassword: (string) $request->validated('current_password'),
                newPassword: (string) $request->validated('password'),
            );
        } catch (InvalidSessionVersionException $exception) {
            return redirect()
                ->route('login')
                ->with('error', $exception->getMessage());
        }

        if ($wasForced) {
            return redirect()
                ->to($this->authenticationService->resolvePostLoginUrl($updatedUser))
                ->with('success', 'Đổi mật khẩu thành công. Bạn đã có thể sử dụng hệ thống.');
        }

        return redirect()
            ->route('password.edit')
            ->with('success', 'Đổi mật khẩu thành công. Các phiên đăng nhập cũ đã được thu hồi.');
    }
}
