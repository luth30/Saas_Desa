<?php

namespace App\Observers;

use App\Contracts\Services\MapServiceInterface;
use App\Models\MapMarker;
use App\Models\Tenant;

class MapMarkerObserver
{
    /**
     * Invalidate cached marker collections whenever a marker is saved
     * (created or updated). The save event is fired for both create and
     * update operations, so a single hook is sufficient.
     */
    public function saved(MapMarker $marker): void
    {
        $this->invalidateFor($marker);
    }

    /**
     * Invalidate cached marker collections when a marker is deleted.
     */
    public function deleted(MapMarker $marker): void
    {
        $this->invalidateFor($marker);
    }

    private function invalidateFor(MapMarker $marker): void
    {
        // Resolve the tenant without honouring the global tenant scope so
        // that observer callbacks fired during cross-tenant operations
        // (e.g. seeders, super admin actions) still locate the parent
        // tenant.
        $tenant = Tenant::query()->find($marker->tenant_id);

        if (! $tenant instanceof Tenant) {
            return;
        }

        app(MapServiceInterface::class)->invalidateCache($tenant);
    }
}
