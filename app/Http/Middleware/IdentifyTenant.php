<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use App\Models\Tenant;
use Carbon\Carbon;

class IdentifyTenant
{
    /**
     * Cache TTL in seconds (1 hour).
     */
    private const CACHE_TTL = 3600;

    /**
     * Cache key prefix for tenant domain resolution.
     */
    private const CACHE_PREFIX = 'tenant:domain:';

    public function handle(Request $request, Closure $next)
    {
        // Bypass tenant resolution for super admin routes
        if ($this->isSuperAdminRoute($request)) {
            return $next($request);
        }

        // Bypass tenant resolution for Livewire's internal endpoints.
        // These handle component updates, file uploads, etc. and must
        // not be intercepted by tenant resolution.
        if ($this->isLivewireRoute($request)) {
            return $next($request);
        }

        // Bypass tenant resolution for the signed file endpoint. Signed
        // URLs are generated against the platform's `app.url` and grant
        // access via the URL signature, not the tenant context.
        if ($this->isSignedFileRoute($request)) {
            return $next($request);
        }

        $host = $request->getHost();

        // If the host is the platform's own domain (APP_URL host) and the
        // request is for the root path, redirect to the Super Admin Console.
        if ($this->isPlatformHost($host) && $request->path() === '/') {
            return redirect('/super-admin/login');
        }

        // For any other path on the platform host that isn't a known route,
        // just pass through (let Laravel's 404 handler deal with it).
        if ($this->isPlatformHost($host)) {
            return $next($request);
        }

        $tenant = $this->resolveTenant($host);

        if (! $tenant) {
            abort(404, 'Desa tidak ditemukan');
        }

        if (! $tenant->is_active) {
            abort(503, 'Website desa sedang dalam pemeliharaan. Silakan coba beberapa saat lagi.');
        }

        if ($this->isSubscriptionExpired($tenant)) {
            abort(503, 'Langganan desa telah berakhir. Silakan hubungi administrator platform.');
        }

        // Bind tenant to the application container
        app()->instance('currentTenant', $tenant);

        // Share tenant with all views
        View::share('currentTenant', $tenant);

        return $next($request);
    }

    /**
     * Check if the request is targeting a super admin route.
     */
    private function isSuperAdminRoute(Request $request): bool
    {
        return str_starts_with($request->path(), 'super-admin');
    }

    /**
     * Check if the request is targeting Livewire's static asset endpoints.
     * We only skip tenant resolution for JS assets and source maps, NOT for
     * the update/upload endpoints which need tenant context for component
     * operations.
     */
    private function isLivewireRoute(Request $request): bool
    {
        $path = $request->path();

        // Allow Livewire update and upload endpoints to pass through to
        // normal tenant resolution so that component actions (button clicks,
        // form submissions) have access to currentTenant().
        if ($path === 'livewire/update' || $path === 'livewire/upload-file') {
            return false;
        }

        return str_starts_with($path, 'livewire');
    }

    /**
     * Check if the request is targeting the signed file endpoint.
     * Signed URLs are tenant-agnostic — they grant access based on the
     * cryptographic signature carried by the URL, not the host header.
     */
    private function isSignedFileRoute(Request $request): bool
    {
        return str_starts_with($request->path(), 'files/');
    }

    /**
     * Check if the host matches the platform's own domain (APP_URL).
     * When users visit the platform domain directly (e.g. localhost),
     * they should be redirected to the Super Admin Console rather than
     * getting a "Desa tidak ditemukan" error.
     */
    private function isPlatformHost(string $host): bool
    {
        $appHost = parse_url(config('app.url', 'http://localhost'), PHP_URL_HOST);

        return strtolower($host) === strtolower($appHost ?? 'localhost');
    }

    /**
     * Resolve tenant from cache or database.
     */
    private function resolveTenant(string $host): ?Tenant
    {
        $cacheKey = self::CACHE_PREFIX . strtolower($host);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($host) {
            return Tenant::whereRaw('LOWER(domain) = ?', [strtolower($host)])->first();
        });
    }

    /**
     * Check if the tenant's subscription has expired.
     */
    private function isSubscriptionExpired(Tenant $tenant): bool
    {
        if (is_null($tenant->subscription_expires_at)) {
            return false;
        }

        return $tenant->subscription_expires_at->isPast();
    }
}
