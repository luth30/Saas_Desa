<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\UmkmServiceInterface;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Services\UmkmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmkmServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Forget any tenant context that another test may have left behind so
        // these tests exercise withoutTenantScope explicitly.
        app()->forgetInstance('currentTenant');
    }

    private function service(): UmkmService
    {
        return app(UmkmService::class);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
            'features_enabled' => null,
        ], $overrides));
    }

    private function makeUmkm(Tenant $tenant, array $overrides = []): Umkm
    {
        return Umkm::create(array_merge([
            'tenant_id' => $tenant->id,
            'name' => 'Toko A',
            'description' => null,
            'owner_name' => 'Pak Ade',
            'phone' => '081234567890',
            'category' => 'makanan',
            'is_active' => true,
        ], $overrides));
    }

    private function makeProduct(Umkm $umkm, array $overrides = []): UmkmProduct
    {
        return UmkmProduct::create(array_merge([
            'umkm_id' => $umkm->id,
            'tenant_id' => $umkm->tenant_id,
            'name' => 'Kerupuk',
            'description' => null,
            'price' => 12500,
            'is_available' => true,
        ], $overrides));
    }

    // --- normalizePhone --------------------------------------------------

    public function test_normalize_phone_strips_non_numeric_characters(): void
    {
        $this->assertSame('6281234567890', UmkmService::normalizePhone('+62 812-3456-7890'));
    }

    public function test_normalize_phone_replaces_leading_zero_with_62(): void
    {
        $this->assertSame('6281234567890', UmkmService::normalizePhone('081234567890'));
    }

    public function test_normalize_phone_preserves_leading_62(): void
    {
        $this->assertSame('6281234567890', UmkmService::normalizePhone('6281234567890'));
    }

    public function test_normalize_phone_returns_empty_string_for_blank_input(): void
    {
        $this->assertSame('', UmkmService::normalizePhone(''));
        $this->assertSame('', UmkmService::normalizePhone('   '));
        $this->assertSame('', UmkmService::normalizePhone('abc'));
    }

    // --- generateWhatsAppLink -------------------------------------------

    public function test_generate_whatsapp_link_returns_valid_url(): void
    {
        $tenant = $this->createTenant();
        $umkm = $this->makeUmkm($tenant, ['phone' => '081234567890']);
        $product = $this->makeProduct($umkm, ['name' => 'Kerupuk Udang', 'price' => 25000]);

        $link = $this->service()->generateWhatsAppLink($product);

        $this->assertNotNull($link);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $link);
        $this->assertStringContainsString(rawurlencode('Kerupuk Udang'), $link);
        // Indonesian rupiah formatting uses dots as thousand separators.
        $this->assertStringContainsString(rawurlencode('Rp 25.000'), $link);
    }

    public function test_generate_whatsapp_link_returns_null_for_phone_under_eight_digits(): void
    {
        $tenant = $this->createTenant();
        $umkm = $this->makeUmkm($tenant, ['phone' => '12345']);
        $product = $this->makeProduct($umkm);

        $this->assertNull($this->service()->generateWhatsAppLink($product));
    }

    public function test_generate_whatsapp_link_returns_null_for_empty_phone(): void
    {
        $tenant = $this->createTenant();
        $umkm = $this->makeUmkm($tenant, ['phone' => '----']);
        $product = $this->makeProduct($umkm);

        $this->assertNull($this->service()->generateWhatsAppLink($product));
    }

    // --- getByTenant -----------------------------------------------------

    public function test_get_by_tenant_returns_only_available_products_from_active_umkms(): void
    {
        $tenant = $this->createTenant();
        $other = $this->createTenant([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.id',
        ]);

        $activeUmkm = $this->makeUmkm($tenant, ['name' => 'Toko Aktif', 'is_active' => true]);
        $inactiveUmkm = $this->makeUmkm($tenant, ['name' => 'Toko Nonaktif', 'is_active' => false]);
        $foreignUmkm = $this->makeUmkm($other, ['name' => 'Toko Tetangga']);

        $expected = $this->makeProduct($activeUmkm, ['name' => 'Tersedia']);
        $this->makeProduct($activeUmkm, ['name' => 'Tidak Tersedia', 'is_available' => false]);
        $this->makeProduct($inactiveUmkm, ['name' => 'Dari Umkm Nonaktif']);
        $this->makeProduct($foreignUmkm, ['name' => 'Dari Tenant Lain']);

        $results = $this->service()->getByTenant($tenant);

        $this->assertSame(1, $results->total());
        $this->assertSame([$expected->id], $results->pluck('id')->all());
    }

    public function test_get_by_tenant_orders_by_created_at_descending(): void
    {
        $tenant = $this->createTenant();
        $umkm = $this->makeUmkm($tenant);

        $older = $this->makeProduct($umkm, ['name' => 'Older']);
        $older->forceFill(['created_at' => now()->subDay()])->save();

        $newer = $this->makeProduct($umkm, ['name' => 'Newer']);
        $newer->forceFill(['created_at' => now()])->save();

        $results = $this->service()->getByTenant($tenant);

        $this->assertSame([$newer->id, $older->id], $results->pluck('id')->all());
    }

    public function test_get_by_tenant_filters_by_umkm_category(): void
    {
        $tenant = $this->createTenant();
        $makanan = $this->makeUmkm($tenant, ['name' => 'Toko Makanan', 'category' => 'makanan']);
        $jasa = $this->makeUmkm($tenant, ['name' => 'Toko Jasa', 'category' => 'jasa']);

        $expected = $this->makeProduct($makanan, ['name' => 'Bakso']);
        $this->makeProduct($jasa, ['name' => 'Cuci Motor']);

        $results = $this->service()->getByTenant($tenant, 'makanan');

        $this->assertSame(1, $results->total());
        $this->assertSame([$expected->id], $results->pluck('id')->all());
    }

    public function test_get_by_tenant_paginates_results(): void
    {
        $tenant = $this->createTenant();
        $umkm = $this->makeUmkm($tenant);

        for ($i = 0; $i < 12; $i++) {
            $this->makeProduct($umkm, ['name' => "Produk {$i}"]);
        }

        $page = $this->service()->getByTenant($tenant, null, 5);

        $this->assertSame(12, $page->total());
        $this->assertSame(5, $page->perPage());
        $this->assertCount(5, $page->items());
    }

    // --- container binding -----------------------------------------------

    public function test_service_resolves_via_container_binding(): void
    {
        $resolved = app(UmkmServiceInterface::class);

        $this->assertInstanceOf(UmkmService::class, $resolved);
    }
}
