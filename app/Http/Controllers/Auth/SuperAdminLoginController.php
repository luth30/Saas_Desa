<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\Services\AuthServiceInterface;
use App\Http\Controllers\Controller;
use App\Services\SystemLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuperAdminLoginController extends Controller
{
    public function __construct(
        private readonly AuthServiceInterface $authService,
    ) {
    }

    public function showLoginForm(): View
    {
        return view('auth.super-admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->authService->authenticate($credentials);

        if (! $user) {
            $this->logFailedLogin($request, $credentials['email'], 'invalid_credentials');

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        if (! $this->authService->isSuperAdmin($user)) {
            Auth::logout();

            $this->logFailedLogin($request, $credentials['email'], 'not_super_admin');

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun ini tidak memiliki akses Super Admin.']);
        }

        $request->session()->regenerate();

        return redirect()->intended('/super-admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/super-admin/login');
    }

    private function logFailedLogin(Request $request, string $email, string $reason): void
    {
        SystemLogger::record(
            level: 'warning',
            action: 'auth.login.failed',
            message: "Login super admin gagal untuk email: {$email}",
            context: [
                'email' => $email,
                'reason' => $reason,
                'guard' => 'super_admin',
                'user_agent' => (string) $request->userAgent(),
            ],
            ipAddress: (string) $request->ip(),
        );
    }
}
