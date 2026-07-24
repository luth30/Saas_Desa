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

class AdminDesaLoginController extends Controller
{
    public function __construct(
        private readonly AuthServiceInterface $authService,
    ) {
    }

    public function showLoginForm(): View
    {
        return view('auth.admin-desa-login');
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

        $isAdminForThisTenant = $user->role === AuthService::ROLE_ADMIN_DESA
            && $user->tenant_id === $tenant->id;

        if (! $isAdminForThisTenant) {
            Auth::logout();

            $this->logFailedLogin($request, $credentials['email'], $tenant?->id, 'wrong_tenant_or_role');

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun ini tidak memiliki akses admin desa untuk situs ini.']);
        }

        $request->session()->regenerate();

        return redirect()->intended('/admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    private function logFailedLogin(Request $request, string $email, ?int $tenantId, string $reason): void
    {
        SystemLogger::record(
            level: 'warning',
            action: 'auth.login.failed',
            message: "Login admin desa gagal untuk email: {$email}",
            context: [
                'email' => $email,
                'reason' => $reason,
                'guard' => 'admin_desa',
                'user_agent' => (string) $request->userAgent(),
            ],
            tenantId: $tenantId,
            ipAddress: (string) $request->ip(),
        );
    }
}
