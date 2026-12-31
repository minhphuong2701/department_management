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
     * Display the internal login form (FR-01).
     */
    public function show(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request (FR-05).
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
     * Log the user out and invalidate the current session (FR-05).
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->authenticationService->logout($request);

        return redirect()
            ->route('login')
            ->with('success', 'Bạn đã đăng xuất khỏi hệ thống.');
    }

    /**
     * Minimal authenticated landing page while TV2's dashboard.index is not yet merged.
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
     * Backward-compatible redirect from /password/change-required to password.edit (FR-06).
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
