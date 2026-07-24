<?php

namespace Tests\Feature\FeatureFlag;

use App\Contracts\Services\FeatureFlagServiceInterface;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Models\Tenant;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FeatureFlagTest extends TestCase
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
            'features_enabled' => null,
        ], $overrides));
    }

    private function service(): FeatureFlagService
    {
        return app(FeatureFlagService::class);
    }

    // --- applyPlanDefaults -------------------------------------------------

    public function test_apply_plan_defaults_for_free_enables_only_chatbot(): void
    {
        $tenant = $this->createTenant();

        $this->service()->applyPlanDefaults($tenant, 'free');

        $tenant->refresh();
        $this->assertSame(['chatbot' => true], $tenant->features_enabled);
    }

    public function test_apply_plan_defaults_for_starter_enables_three_features(): void
    {
        $tenant = $this->createTenant();

        $this->service()->applyPlanDefaults($tenant, 'starter');

        $tenant->refresh();
        $this->assertSame(
            [
                'chatbot' => true,
                'marketplace_umkm' => true,
                'advanced_analytics' => true,
            ],
            $tenant->features_enabled
        );
    }

    public function test_apply_plan_defaults_for_enterprise_enables_all_features(): void
    {
        $tenant = $this->createTenant();

        $this->service()->applyPlanDefaults($tenant, 'enterprise');

        $tenant->refresh();
        $expected = [];
        foreach (FeatureFlagService::FEATURES as $feature) {
            $expected[$feature] = true;
        }

        $this->assertSame($expected, $tenant->features_enabled);
    }

    public function test_apply_plan_defaults_replaces_existing_flags(): void
    {
        $tenant = $this->createTenant([
            'features_enabled' => [
                'api_access' => true,
                'custom_domain' => true,
            ],
        ]);

        $this->service()->applyPlanDefaults($tenant, 'free');

        $tenant->refresh();
        $this->assertSame(['chatbot' => true], $tenant->features_enabled);
    }

    public function test_apply_plan_defaults_throws_for_unknown_plan(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->applyPlanDefaults($tenant, 'platinum');
    }

    // --- enable / disable --------------------------------------------------

    public function test_enable_persists_feature_as_true(): void
    {
        $tenant = $this->createTenant();

        $this->service()->enable($tenant, 'chatbot');

        $tenant->refresh();
        $this->assertTrue($tenant->features_enabled['chatbot']);
    }

    public function test_disable_persists_feature_as_false(): void
    {
        $tenant = $this->createTenant([
            'features_enabled' => ['chatbot' => true],
        ]);

        $this->service()->disable($tenant, 'chatbot');

        $tenant->refresh();
        $this->assertFalse($tenant->features_enabled['chatbot']);
    }

    public function test_enable_preserves_other_features(): void
    {
        $tenant = $this->createTenant([
            'features_enabled' => [
                'chatbot' => true,
                'marketplace_umkm' => false,
            ],
        ]);

        $this->service()->enable($tenant, 'api_access');

        $tenant->refresh();
        $this->assertTrue($tenant->features_enabled['chatbot']);
        $this->assertFalse($tenant->features_enabled['marketplace_umkm']);
        $this->assertTrue($tenant->features_enabled['api_access']);
    }

    // --- isEnabled ---------------------------------------------------------

    public function test_is_enabled_returns_true_when_feature_set_true(): void
    {
        $tenant = $this->createTenant([
            'features_enabled' => ['chatbot' => true],
        ]);

        $this->assertTrue($this->service()->isEnabled($tenant, 'chatbot'));
    }

    public function test_is_enabled_returns_false_when_feature_set_false(): void
    {
        $tenant = $this->createTenant([
            'features_enabled' => ['chatbot' => false],
        ]);

        $this->assertFalse($this->service()->isEnabled($tenant, 'chatbot'));
    }

    public function test_is_enabled_returns_false_when_feature_missing(): void
    {
        $tenant = $this->createTenant([
            'features_enabled' => ['marketplace_umkm' => true],
        ]);

        $this->assertFalse($this->service()->isEnabled($tenant, 'chatbot'));
    }

    public function test_is_enabled_returns_false_when_features_enabled_is_null(): void
    {
        $tenant = $this->createTenant(['features_enabled' => null]);

        $this->assertFalse($this->service()->isEnabled($tenant, 'chatbot'));
    }

    // --- Tenant::hasFeature() helper --------------------------------------

    public function test_tenant_has_feature_helper_delegates_to_service(): void
    {
        $tenant = $this->createTenant([
            'features_enabled' => ['chatbot' => true],
        ]);

        $this->assertTrue($tenant->hasFeature('chatbot'));
        $this->assertFalse($tenant->hasFeature('api_access'));
    }

    // --- listFeatures + matrix --------------------------------------------

    public function test_list_features_returns_full_catalog(): void
    {
        $features = $this->service()->listFeatures();

        $this->assertEqualsCanonicalizing(
            [
                'chatbot',
                'marketplace_umkm',
                'advanced_analytics',
                'custom_domain',
                'white_label_branding',
                'api_access',
            ],
            $features
        );
    }

    public function test_matrix_returns_row_per_tenant_with_feature_map(): void
    {
        $a = $this->createTenant([
            'name' => 'Desa A',
            'slug' => 'desa-a',
            'domain' => 'desa-a.smartvillage.id',
            'features_enabled' => ['chatbot' => true],
        ]);
        $b = $this->createTenant([
            'name' => 'Desa B',
            'slug' => 'desa-b',
            'domain' => 'desa-b.smartvillage.id',
            'features_enabled' => null,
        ]);

        $matrix = $this->service()->matrix();

        $this->assertCount(2, $matrix);

        $byId = $matrix->keyBy(fn ($row) => $row['tenant']->id);
        $this->assertTrue($byId[$a->id]['features']['chatbot']);
        $this->assertFalse($byId[$a->id]['features']['api_access']);
        $this->assertFalse($byId[$b->id]['features']['chatbot']);
    }

    // --- middleware -------------------------------------------------------

    private function registerFeatureRoute(string $feature): void
    {
        Route::middleware(['identify.tenant', 'feature:' . $feature])
            ->get('/__test/feature-' . $feature, fn () => 'ok');
    }

    public function test_middleware_returns_403_with_plan_message_when_feature_disabled(): void
    {
        $this->createTenant([
            'features_enabled' => ['chatbot' => false],
        ]);

        $this->registerFeatureRoute('chatbot');

        $response = $this->get('http://desa-sukamaju.smartvillage.id/__test/feature-chatbot');

        $response->assertStatus(403);
        $this->assertStringContainsString(
            'Fitur ini tidak tersedia pada paket langganan desa Anda',
            $response->getContent()
        );
    }

    public function test_middleware_allows_request_when_feature_enabled(): void
    {
        $this->createTenant([
            'features_enabled' => ['chatbot' => true],
        ]);

        $this->registerFeatureRoute('chatbot');

        $response = $this->get('http://desa-sukamaju.smartvillage.id/__test/feature-chatbot');

        $response->assertOk();
        $this->assertSame('ok', $response->getContent());
    }

    public function test_middleware_returns_403_when_feature_key_missing(): void
    {
        $this->createTenant([
            'features_enabled' => null,
        ]);

        $this->registerFeatureRoute('marketplace_umkm');

        $response = $this->get('http://desa-sukamaju.smartvillage.id/__test/feature-marketplace_umkm');

        $response->assertStatus(403);
    }

    public function test_middleware_resolves_service_via_container_binding(): void
    {
        // Sanity check that the contract binding is registered, since the
        // middleware constructor depends on it.
        $resolved = app(FeatureFlagServiceInterface::class);

        $this->assertInstanceOf(FeatureFlagService::class, $resolved);
        $this->assertInstanceOf(EnsureFeatureEnabled::class, app(EnsureFeatureEnabled::class));
    }
}
