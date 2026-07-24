<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\MapServiceInterface;
use App\Models\MapMarker;
use App\Models\Tenant;
use App\Services\MapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MapServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    private function createMarker(Tenant $tenant, array $overrides = []): MapMarker
    {
        return MapMarker::create(array_merge([
            'tenant_id' => $tenant->id,
            'name' => 'Marker',
            'category' => 'fasilitas',
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'is_active' => true,
        ], $overrides));
    }

    private function service(): MapService
    {
        return app(MapService::class);
    }

    private function markersCacheKey(Tenant $tenant, ?string $category): string
    {
        $suffix = $category ?? 'all';

        return "tenant:{$tenant->id}:markers:{$suffix}";
    }

    // --- getMarkers --------------------------------------------------------

    public function test_get_markers_returns_only_active_markers_for_tenant(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant([
            'name' => 'Desa B',
            'slug' => 'desa-b',
            'domain' => 'desa-b.smartvillage.id',
        ]);

        $activeA = $this->createMarker($tenantA, ['name' => 'Active A']);
        $this->createMarker($tenantA, ['name' => 'Inactive A', 'is_active' => false]);
        $this->createMarker($tenantB, ['name' => 'Active B']);

        $markers = $this->service()->getMarkers($tenantA);

        $this->assertCount(1, $markers);
        $this->assertSame($activeA->id, $markers->first()->id);
        $this->assertTrue($markers->every(fn (MapMarker $m) => $m->tenant_id === $tenantA->id));
        $this->assertTrue($markers->every(fn (MapMarker $m) => $m->is_active === true));
    }

    public function test_get_markers_filters_by_category(): void
    {
        $tenant = $this->createTenant();

        $sekolah = $this->createMarker($tenant, ['name' => 'SD 1', 'category' => 'sekolah']);
        $this->createMarker($tenant, ['name' => 'Wisata 1', 'category' => 'wisata']);
        $this->createMarker($tenant, ['name' => 'Inactive', 'category' => 'sekolah', 'is_active' => false]);

        $markers = $this->service()->getMarkers($tenant, 'sekolah');

        $this->assertCount(1, $markers);
        $this->assertSame($sekolah->id, $markers->first()->id);
        $this->assertTrue($markers->every(fn (MapMarker $m) => $m->category === 'sekolah'));
    }

    public function test_get_markers_returns_empty_collection_for_unknown_category(): void
    {
        $tenant = $this->createTenant();
        $this->createMarker($tenant, ['category' => 'sekolah']);

        $markers = $this->service()->getMarkers($tenant, 'unsupported_category');

        $this->assertTrue($markers->isEmpty());
    }

    public function test_get_markers_supports_all_documented_categories(): void
    {
        $tenant = $this->createTenant();

        foreach (MapService::SUPPORTED_CATEGORIES as $category) {
            $this->assertEqualsCanonicalizing(
                ['rt_rw', 'sekolah', 'fasilitas', 'wisata', 'umkm', 'laporan'],
                MapService::SUPPORTED_CATEGORIES
            );
            // Should not throw / should not return an early empty collection
            // for any supported category.
            $result = $this->service()->getMarkers($tenant, $category);
            $this->assertTrue($result->isEmpty());
        }
    }

    public function test_get_markers_caches_result_on_second_call(): void
    {
        $tenant = $this->createTenant();
        $this->createMarker($tenant, ['name' => 'Cached']);

        // Prime the cache with the live result
        $first = $this->service()->getMarkers($tenant);
        $this->assertCount(1, $first);

        $cacheKey = $this->markersCacheKey($tenant, null);
        $this->assertNotNull(Cache::get($cacheKey));

        // Insert another marker by-passing the observer / service so the
        // cached value is now stale; if the service used the cache the
        // second call should still return only 1 marker.
        \DB::table('map_markers')->insert([
            'tenant_id' => $tenant->id,
            'name' => 'Bypassed',
            'category' => 'fasilitas',
            'latitude' => 0.0,
            'longitude' => 0.0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $second = $this->service()->getMarkers($tenant);
        $this->assertCount(1, $second, 'Second call should hit the cache and not re-query the database.');
    }

    public function test_create_marker_invalidates_cache(): void
    {
        $tenant = $this->createTenant();
        $this->createMarker($tenant, ['name' => 'Existing']);

        // Warm cache
        $this->service()->getMarkers($tenant);
        $this->assertNotNull(Cache::get($this->markersCacheKey($tenant, null)));

        // Create a new marker via the service — cache should be invalidated
        $this->service()->createMarker($tenant, [
            'name' => 'Brand New',
            'category' => 'wisata',
            'latitude' => -6.1,
            'longitude' => 106.8,
            'is_active' => true,
        ]);

        $this->assertNull(
            Cache::get($this->markersCacheKey($tenant, null)),
            'Cache should be invalidated after createMarker.'
        );

        $afterCreate = $this->service()->getMarkers($tenant);
        $this->assertCount(2, $afterCreate);
    }

    public function test_update_marker_invalidates_cache(): void
    {
        $tenant = $this->createTenant();
        $marker = $this->createMarker($tenant, ['name' => 'Original']);

        $this->service()->getMarkers($tenant);
        $this->assertNotNull(Cache::get($this->markersCacheKey($tenant, null)));

        $this->service()->updateMarker($marker, ['name' => 'Renamed']);

        $this->assertNull(Cache::get($this->markersCacheKey($tenant, null)));
        $this->assertSame('Renamed', $marker->fresh()->name);
    }

    public function test_delete_marker_invalidates_cache(): void
    {
        $tenant = $this->createTenant();
        $marker = $this->createMarker($tenant, ['name' => 'To Delete']);

        $this->service()->getMarkers($tenant);
        $this->assertNotNull(Cache::get($this->markersCacheKey($tenant, null)));

        $this->service()->deleteMarker($marker);

        $this->assertNull(Cache::get($this->markersCacheKey($tenant, null)));
        $this->assertCount(0, $this->service()->getMarkers($tenant));
    }

    public function test_observer_invalidates_cache_when_marker_saved_outside_service(): void
    {
        $tenant = $this->createTenant();
        $this->createMarker($tenant);

        $this->service()->getMarkers($tenant);
        $this->assertNotNull(Cache::get($this->markersCacheKey($tenant, null)));

        // Create a marker via the model directly (no service) — the observer
        // attached to MapMarker should still invalidate the cache.
        MapMarker::create([
            'tenant_id' => $tenant->id,
            'name' => 'Direct',
            'category' => 'fasilitas',
            'latitude' => 0.0,
            'longitude' => 0.0,
            'is_active' => true,
        ]);

        $this->assertNull(
            Cache::get($this->markersCacheKey($tenant, null)),
            'Observer should invalidate cache for marker writes that bypass the service.'
        );
    }

    // --- getCategories ----------------------------------------------------

    public function test_get_categories_returns_full_supported_list(): void
    {
        $this->assertEqualsCanonicalizing(
            ['rt_rw', 'sekolah', 'fasilitas', 'wisata', 'umkm', 'laporan'],
            $this->service()->getCategories()
        );
    }

    // --- getBounds --------------------------------------------------------

    public function test_get_bounds_returns_min_max_lat_lng(): void
    {
        $tenant = $this->createTenant();

        $this->createMarker($tenant, [
            'name' => 'Northwest',
            'latitude' => -5.000000,
            'longitude' => 105.000000,
        ]);
        $this->createMarker($tenant, [
            'name' => 'Southeast',
            'latitude' => -7.500000,
            'longitude' => 110.000000,
        ]);
        $this->createMarker($tenant, [
            'name' => 'Inactive should be ignored',
            'latitude' => 80.000000,
            'longitude' => 170.000000,
            'is_active' => false,
        ]);

        $bounds = $this->service()->getBounds($tenant);

        $this->assertNotNull($bounds);
        $this->assertEqualsWithDelta(-7.5, $bounds['min_lat'], 0.0001);
        $this->assertEqualsWithDelta(-5.0, $bounds['max_lat'], 0.0001);
        $this->assertEqualsWithDelta(105.0, $bounds['min_lng'], 0.0001);
        $this->assertEqualsWithDelta(110.0, $bounds['max_lng'], 0.0001);
    }

    public function test_get_bounds_returns_null_when_no_active_markers(): void
    {
        $tenant = $this->createTenant();

        // Inactive marker only
        $this->createMarker($tenant, ['is_active' => false]);

        $this->assertNull($this->service()->getBounds($tenant));
    }

    public function test_get_bounds_returns_null_when_tenant_has_no_markers(): void
    {
        $tenant = $this->createTenant();

        $this->assertNull($this->service()->getBounds($tenant));
    }

    public function test_get_bounds_only_uses_current_tenant_markers(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant([
            'name' => 'Desa B',
            'slug' => 'desa-b',
            'domain' => 'desa-b.smartvillage.id',
        ]);

        $this->createMarker($tenantA, [
            'latitude' => -6.000000,
            'longitude' => 106.000000,
        ]);
        $this->createMarker($tenantB, [
            'latitude' => 50.000000,
            'longitude' => 50.000000,
        ]);

        $bounds = $this->service()->getBounds($tenantA);

        $this->assertNotNull($bounds);
        $this->assertEqualsWithDelta(-6.0, $bounds['min_lat'], 0.0001);
        $this->assertEqualsWithDelta(-6.0, $bounds['max_lat'], 0.0001);
        $this->assertEqualsWithDelta(106.0, $bounds['min_lng'], 0.0001);
        $this->assertEqualsWithDelta(106.0, $bounds['max_lng'], 0.0001);
    }

    // --- container binding -------------------------------------------------

    public function test_interface_binding_resolves_to_map_service(): void
    {
        $resolved = app(MapServiceInterface::class);

        $this->assertInstanceOf(MapService::class, $resolved);
    }
}
