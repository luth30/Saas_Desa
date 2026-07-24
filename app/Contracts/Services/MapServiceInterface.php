<?php

namespace App\Contracts\Services;

use App\Models\MapMarker;
use App\Models\Tenant;
use Illuminate\Support\Collection;

interface MapServiceInterface
{
    /**
     * Return active markers for the given tenant, optionally filtered by
     * category. Results are cached per tenant+category for 10 minutes.
     *
     * IF the supplied category is not in the supported list, an empty
     * collection is returned with no error per Requirement 5.3.
     *
     * @return Collection<int, MapMarker>
     */
    public function getMarkers(Tenant $tenant, ?string $category = null): Collection;

    /**
     * Persist a new marker for the tenant and invalidate the marker cache.
     */
    public function createMarker(Tenant $tenant, array $data): MapMarker;

    /**
     * Update a marker and invalidate the marker cache for its tenant.
     */
    public function updateMarker(MapMarker $marker, array $data): MapMarker;

    /**
     * Delete a marker and invalidate the marker cache for its tenant.
     */
    public function deleteMarker(MapMarker $marker): void;

    /**
     * Return the catalog of supported marker categories.
     *
     * @return array<int, string>
     */
    public function getCategories(): array;

    /**
     * Compute the geographic bounds of active markers for the tenant.
     *
     * Returns an associative array with `min_lat`, `max_lat`, `min_lng`,
     * `max_lng` keys, or null when the tenant has no active markers per
     * Requirement 5.6.
     *
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}|null
     */
    public function getBounds(Tenant $tenant): ?array;

    /**
     * Invalidate every cached marker collection for the given tenant.
     * Used by the MapMarker observer so model events writes outside this
     * service still purge the cache per Requirement 26.7.
     */
    public function invalidateCache(Tenant $tenant): void;
}
