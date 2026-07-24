<?php

namespace Tests\Feature\Public;

use App\Models\MapMarker;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapPageTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Desa Peta Test',
            'slug' => 'desa-peta-test',
            'domain' => 'desa-peta.smartvillage.test',
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
            'is_active' => true,
            'subscription_plan' => 'starter',
        ]);
    }

    public function test_map_page_renders_successfully(): void
    {
        $response = $this->get('http://desa-peta.smartvillage.test/peta');

        $response->assertStatus(200);
        $response->assertSee('Peta Desa');
        $response->assertSee('leaflet');
    }

    public function test_map_page_displays_category_filter_buttons(): void
    {
        $response = $this->get('http://desa-peta.smartvillage.test/peta');

        $response->assertStatus(200);
        $response->assertSee('Semua');
        $response->assertSee('RT/RW');
        $response->assertSee('Sekolah');
        $response->assertSee('Fasilitas');
        $response->assertSee('Wisata');
        $response->assertSee('UMKM');
        $response->assertSee('Laporan');
    }

    public function test_api_map_markers_returns_markers_for_tenant(): void
    {
        MapMarker::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Kantor Desa',
            'description' => 'Kantor kepala desa',
            'category' => 'fasilitas',
            'latitude' => -1.234567,
            'longitude' => 116.789012,
            'is_active' => true,
        ]);

        $response = $this->getJson('http://desa-peta.smartvillage.test/api/map-markers');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'markers');
        $response->assertJsonFragment([
            'name' => 'Kantor Desa',
            'category' => 'fasilitas',
        ]);
        $response->assertJsonStructure([
            'markers' => [['id', 'name', 'description', 'category', 'latitude', 'longitude', 'icon', 'color', 'metadata']],
            'bounds' => ['min_lat', 'max_lat', 'min_lng', 'max_lng'],
        ]);
    }

    public function test_api_map_markers_filters_by_category(): void
    {
        MapMarker::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Kantor Desa',
            'category' => 'fasilitas',
            'latitude' => -1.234567,
            'longitude' => 116.789012,
            'is_active' => true,
        ]);

        MapMarker::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'SD Negeri 1',
            'category' => 'sekolah',
            'latitude' => -1.234000,
            'longitude' => 116.789000,
            'is_active' => true,
        ]);

        $response = $this->getJson('http://desa-peta.smartvillage.test/api/map-markers?category=sekolah');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'markers');
        $response->assertJsonFragment(['name' => 'SD Negeri 1']);
        $response->assertJsonMissing(['name' => 'Kantor Desa']);
    }

    public function test_api_map_markers_returns_bounds_for_multiple_markers(): void
    {
        MapMarker::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'North',
            'category' => 'fasilitas',
            'latitude' => -1.0,
            'longitude' => 116.0,
            'is_active' => true,
        ]);

        MapMarker::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'South',
            'category' => 'fasilitas',
            'latitude' => -2.0,
            'longitude' => 117.0,
            'is_active' => true,
        ]);

        $response = $this->getJson('http://desa-peta.smartvillage.test/api/map-markers');

        $response->assertStatus(200);
        $response->assertJson([
            'bounds' => [
                'min_lat' => -2.0,
                'max_lat' => -1.0,
                'min_lng' => 116.0,
                'max_lng' => 117.0,
            ],
        ]);
    }

    public function test_api_map_markers_returns_empty_when_no_markers(): void
    {
        $response = $this->getJson('http://desa-peta.smartvillage.test/api/map-markers');

        $response->assertStatus(200);
        $response->assertJson([
            'markers' => [],
            'bounds' => null,
        ]);
    }

    public function test_api_map_markers_excludes_inactive_markers(): void
    {
        MapMarker::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Active Marker',
            'category' => 'fasilitas',
            'latitude' => -1.234567,
            'longitude' => 116.789012,
            'is_active' => true,
        ]);

        MapMarker::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Inactive Marker',
            'category' => 'fasilitas',
            'latitude' => -1.234000,
            'longitude' => 116.789000,
            'is_active' => false,
        ]);

        $response = $this->getJson('http://desa-peta.smartvillage.test/api/map-markers');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'markers');
        $response->assertJsonFragment(['name' => 'Active Marker']);
        $response->assertJsonMissing(['name' => 'Inactive Marker']);
    }
}
