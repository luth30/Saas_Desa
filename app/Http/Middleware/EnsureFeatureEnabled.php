<?php

namespace App\Http\Middleware;

use App\Contracts\Services\FeatureFlagServiceInterface;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;

class EnsureFeatureEnabled
{
    public function __construct(
        private readonly FeatureFlagServiceInterface $featureFlag,
    ) {
    }

    /**
     * Verify that the named feature is enabled for the currently bound
     * tenant. Returns 403 with the standardized plan message otherwise.
     */
    public function handle(Request $request, Closure $next, string $feature)
    {
        $tenant = $this->resolveTenant();

        if ($tenant instanceof Tenant && ! $this->featureFlag->isEnabled($tenant, $feature)) {
            abort(403, 'Fitur ini tidak tersedia pada paket langganan desa Anda');
        }

        return $next($request);
    }

    /**
     * Resolve the current tenant from the application container, returning
     * null when no tenant context is bound (e.g. on Super Admin routes).
     */
    private function resolveTenant(): ?Tenant
    {
        if (! app()->bound('currentTenant')) {
            return null;
        }

        $tenant = app('currentTenant');

        return $tenant instanceof Tenant ? $tenant : null;
    }
}
