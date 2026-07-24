<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\Services\AuthServiceInterface;
use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\SystemLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WargaLoginController extends Controller
{
    public function __construct(
        private readonly AuthServiceInterface $authService,
    ) {
    }

    public function showLoginForm(): View
    {
        return view('auth.warga-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $tenant = currentTenant();

        $user = $this->authService->authenticate($credentials);

        if (! $user) {
            $this->logFailedLogin($request, $credentials['email'], $tenant?->id, 'invalid_credentials');

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        $belongsToTenant = $user->tenant_id === $tenant->id
            && in_array($user->role, [AuthService::ROLE_WARGA, AuthService::ROLE_ADMIN_DESA], true);

        if (! $belongsToTenant) {
            Auth::logout();

            $this->logFailedLogin($request, $credentials['email'], $tenant?->id, 'wrong_tenant_or_role');

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun ini tidak terdaftar pada desa ini.']);
        }

        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function logFailedLogin(Request $request, string $email, ?int $tenantId, string $reason): void
    {
        SystemLogger::record(
            level: 'warning',
            action: 'auth.login.failed',
            message: "Login warga gagal untuk email: {$email}",
            context: [
                'email' => $email,
                'reason' => $reason,
                'guard' => 'warga',
                'user_agent' => (string) $request->userAgent(),
            ],
            tenantId: $tenantId,
            ipAddress: (string) $request->ip(),
        );
    }
}
