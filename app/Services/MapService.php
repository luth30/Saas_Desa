<?php

namespace App\Services;

use App\Contracts\Services\MapServiceInterface;
use App\Models\MapMarker;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MapService implements MapServiceInterface
{
    /**
     * Catalog of marker categories supported by the platform.
     *
     * @var array<int, string>
     */
    public const SUPPORTED_CATEGORIES = [
        'rt_rw',
        'sekolah',
        'fasilitas',
        'wisata',
        'umkm',
        'laporan',
    ];

    /**
     * Cache TTL in seconds for tenant marker collections (10 minutes).
     */
    public const CACHE_TTL_SECONDS = 600;

    /**
     * {@inheritDoc}
     *
     * Caches the marker collection under "tenant:{id}:markers:{category|all}"
     * for 10 minutes per Requirement 26.4. When the requested category is
     * not in SUPPORTED_CATEGORIES, returns an empty collection per
     * Requirement 5.3 without touching the database or cache.
     */
    public function getMarkers(Tenant $tenant, ?string $category = null): Collection
    {
        if ($category !== null && ! in_array($category, self::SUPPORTED_CATEGORIES, true)) {
            return collect();
        }

        return Cache::remember(
            $this->markersCacheKey($tenant, $category),
            self::CACHE_TTL_SECONDS,
            function () use ($tenant, $category): Collection {
                $query = MapMarker::withoutTenantScope()
                    ->where('tenant_id', $tenant->id)
                    ->where('is_active', true);

                if ($category !== null) {
                    $query->where('category', $category);
                }

                return $query
                    ->orderBy('id')
                    ->get();
            }
        );
    }

    /**
     * {@inheritDoc}
     */
    public function createMarker(Tenant $tenant, array $data): MapMarker
    {
        $marker = new MapMarker($data);
        $marker->tenant_id = $tenant->id;
        $marker->save();

        $this->invalidateCache($tenant);

        return $marker->fresh();
    }

    /**
     * {@inheritDoc}
     */
    public function updateMarker(MapMarker $marker, array $data): MapMarker
    {
        $marker->fill($data);
        $marker->save();

        $tenant = $marker->tenant;
        if ($tenant instanceof Tenant) {
            $this->invalidateCache($tenant);
        }

        return $marker->fresh();
    }

    /**
     * {@inheritDoc}
     */
    public function deleteMarker(MapMarker $marker): void
    {
        $tenant = $marker->tenant;

        $marker->delete();

        if ($tenant instanceof Tenant) {
            $this->invalidateCache($tenant);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getCategories(): array
    {
        return self::SUPPORTED_CATEGORIES;
    }

    /**
     * {@inheritDoc}
     *
     * Computes geographic bounds across ALL active markers for the tenant
     * (no category filter) per Requirement 5.5. Returns null when no
     * active markers exist for the tenant per Requirement 5.6.
     */
    public function getBounds(Tenant $tenant): ?array
    {
        $aggregate = MapMarker::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->selectRaw('MIN(latitude) AS min_lat, MAX(latitude) AS max_lat, MIN(longitude) AS min_lng, MAX(longitude) AS max_lng')
            ->first();

        if ($aggregate === null || $aggregate->min_lat === null) {
            return null;
        }

        return [
            'min_lat' => (float) $aggregate->min_lat,
            'max_lat' => (float) $aggregate->max_lat,
            'min_lng' => (float) $aggregate->min_lng,
            'max_lng' => (float) $aggregate->max_lng,
        ];
    }

    /**
     * Invalidate every cached marker collection for the given tenant — both
     * the "all" entry and each category-specific entry.
     */
    public function invalidateCache(Tenant $tenant): void
    {
        Cache::forget($this->markersCacheKey($tenant, null));

        foreach (self::SUPPORTED_CATEGORIES as $category) {
            Cache::forget($this->markersCacheKey($tenant, $category));
        }
    }

    /**
     * Build the cache key for a tenant + (optional) category.
     */
    private function markersCacheKey(Tenant $tenant, ?string $category): string
    {
        $suffix = $category ?? 'all';

        return "tenant:{$tenant->id}:markers:{$suffix}";
    }
}
