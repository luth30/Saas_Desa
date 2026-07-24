<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage in routes:
     *   ->middleware('role:super_admin')
     *   ->middleware('role:admin_desa,super_admin')
     *
     * Behaviour:
     * - Unauthenticated requests are redirected to the login page
     *   (Requirement 3.7). Requests under `/super-admin/*` redirect to
     *   `/super-admin/login` so that the existence of the console is not
     *   leaked through different login URLs (Requirement 12.2).
     * - Authenticated users whose role is not in the allowed list receive
     *   the same redirect treatment for `/super-admin/*` routes
     *   (Requirement 12.2 — do not reveal the console exists). For all
     *   other routes a plain HTTP 403 response is returned without
     *   revealing resource details (Requirement 3.8).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $isSuperAdminPath = $this->isSuperAdminPath($request);

        if ($user === null) {
            return redirect()->guest($isSuperAdminPath ? '/super-admin/login' : '/login');
        }

        if (empty($roles)) {
            return $this->denyAccess($isSuperAdminPath);
        }

        if (! in_array($user->role, $roles, true)) {
            return $this->denyAccess($isSuperAdminPath);
        }

        return $next($request);
    }

    /**
     * Decide how to refuse an authenticated user. For super admin paths we
     * redirect to the super admin login screen rather than emitting a 403,
     * so that non-super_admin users cannot infer that the console exists.
     */
    private function denyAccess(bool $isSuperAdminPath): Response
    {
        if ($isSuperAdminPath) {
            return redirect('/super-admin/login');
        }

        abort(403);
    }

    private function isSuperAdminPath(Request $request): bool
    {
        return str_starts_with($request->path(), 'super-admin');
    }
}
