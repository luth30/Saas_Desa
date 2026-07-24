<?php

namespace Tests\Feature\SuperAdmin;

use App\Livewire\SuperAdmin\FeatureMatrix;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature coverage for the Super Admin "Manajemen Fitur" page (task 10.8 /
 * Requirements 19.1, 19.2, 19.3).
 *
 * The matrix lists every tenant against every feature in the FeatureFlagService
 * catalog and exposes a wire:click="toggle($tenantId, $feature)" action on
 * each cell. The action persists the change to the tenant's `features_enabled`
 * JSON column and the TenantObserver invalidates the per-domain cache.
 */
class FeatureMatrixTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Operator Platform',
            'email' => 'super@desaetam.id',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);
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

    public function test_matrix_renders_every_feature_in_the_catalog_for_every_tenant(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $a = $this->createTenant([
            'name' => 'Desa Alfa',
            'slug' => 'desa-alfa',
            'domain' => 'desa-alfa.smartvillage.id',
            'features_enabled' => ['chatbot' => true],
        ]);
        $b = $this->createTenant([
            'name' => 'Desa Beta',
            'slug' => 'desa-beta',
            'domain' => 'desa-beta.smartvillage.id',
            'features_enabled' => null,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(FeatureMatrix::class)
            ->assertSee('Desa Alfa')
            ->assertSee('Desa Beta')
            ->assertSee('Chatbot Desa')
            ->assertSee('Marketplace UMKM')
            ->assertSee('Analitik Lanjutan')
            ->assertSee('Custom Domain')
            ->assertSee('White-label Branding')
            ->assertSee('API Access')
            // Every feature in the canonical catalog must appear in markup
            // (the toggle button's wire:click reference is the most stable
            // marker and hits the per-cell controls directly).
            ->assertSeeHtml("toggle({$a->id}, 'chatbot')")
            ->assertSeeHtml("toggle({$a->id}, 'api_access')")
            ->assertSeeHtml("toggle({$b->id}, 'chatbot')")
            ->assertSeeHtml("toggle({$b->id}, 'white_label_branding')");
    }

    public function test_toggle_enables_a_feature_that_was_disabled(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $tenant = $this->createTenant([
            'features_enabled' => null,
        ]);

        $this->assertFalse($tenant->fresh()->hasFeature('marketplace_umkm'));

        Livewire::actingAs($superAdmin)
            ->test(FeatureMatrix::class)
            ->call('toggle', $tenant->id, 'marketplace_umkm');

        $tenant->refresh();
        $this->assertSame(true, $tenant->features_enabled['marketplace_umkm']);
        $this->assertTrue($tenant->hasFeature('marketplace_umkm'));
    }

    public function test_toggle_disables_a_feature_that_was_enabled(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $tenant = $this->createTenant([
            'features_enabled' => ['chatbot' => true],
        ]);

        $this->assertTrue($tenant->fresh()->hasFeature('chatbot'));

        Livewire::actingAs($superAdmin)
            ->test(FeatureMatrix::class)
            ->call('toggle', $tenant->id, 'chatbot');

        $tenant->refresh();
        $this->assertSame(false, $tenant->features_enabled['chatbot']);
        $this->assertFalse($tenant->hasFeature('chatbot'));
    }

    public function test_toggle_invalidates_the_tenant_domain_cache(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $tenant = $this->createTenant([
            'features_enabled' => null,
        ]);

        // Prime the cache with the same key shape used by IdentifyTenant
        // and TenantObserver.
        $cacheKey = 'tenant:domain:' . strtolower($tenant->domain);
        Cache::put($cacheKey, $tenant, 3600);
        $this->assertTrue(Cache::has($cacheKey));

        Livewire::actingAs($superAdmin)
            ->test(FeatureMatrix::class)
            ->call('toggle', $tenant->id, 'chatbot');

        // The TenantObserver runs on `updated` and forgets this exact key.
        $this->assertFalse(
            Cache::has($cacheKey),
            'Expected feature flag toggle to invalidate the tenant domain cache.'
        );
    }

    public function test_toggle_ignores_unknown_feature_keys(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $tenant = $this->createTenant([
            'features_enabled' => ['chatbot' => true],
        ]);

        Livewire::actingAs($superAdmin)
            ->test(FeatureMatrix::class)
            ->call('toggle', $tenant->id, 'mystery_feature');

        // Unknown feature names must not be persisted into the JSON column.
        $tenant->refresh();
        $this->assertArrayNotHasKey('mystery_feature', $tenant->features_enabled ?? []);
        // The pre-existing flag stays intact.
        $this->assertSame(true, $tenant->features_enabled['chatbot']);
    }

    public function test_route_serves_the_feature_matrix_for_super_admins(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin/features');

        $response->assertOk();
        $response->assertSee('Manajemen Fitur');
    }

    public function test_route_redirects_non_super_admin_users_to_login(): void
    {
        $tenant = $this->createTenant();

        $admin = User::create([
            'name' => 'Admin Desa',
            'email' => 'admin@desa.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/super-admin/features');

        // Per Requirement 12.2 the console must not leak its existence — a
        // redirect to the login page (not a 403) is the correct treatment.
        $response->assertRedirect('/super-admin/login');
    }

    public function test_features_listed_match_the_service_catalog(): void
    {
        // Anchor the test to the documented catalog (Requirement 19.1) so
        // that drift between the matrix view and the service catalog
        // would be caught immediately.
        $this->assertEqualsCanonicalizing(
            [
                'chatbot',
                'marketplace_umkm',
                'advanced_analytics',
                'custom_domain',
                'white_label_branding',
                'api_access',
            ],
            FeatureFlagService::FEATURES
        );
    }
}
