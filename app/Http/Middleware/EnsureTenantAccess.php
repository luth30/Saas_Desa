<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantAccess
{
    /**
     * Handle an incoming request. Requires both `auth` and `identify.tenant`
     * to have run beforehand.
     *
     * Rules:
     * - Super admin: pass through (Requirement 3.1)
     * - Admin desa or warga: tenant_id must match currentTenant()->id, otherwise
     *   abort with HTTP 403 (Requirement 3.2)
     * - Anything else (no authenticated user, missing tenant context): abort 403
     *
     * The 403 response intentionally omits resource details (Requirement 3.8).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest('/login');
        }

        if ($user->role === AuthService::ROLE_SUPER_ADMIN) {
            return $next($request);
        }

        if (! app()->bound('currentTenant')) {
            abort(403);
        }

        $tenant = app('currentTenant');

        if ((int) $user->tenant_id !== (int) $tenant->id) {
            abort(403);
        }

        return $next($request);
    }
}
