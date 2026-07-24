<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\SubscriptionServiceInterface;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\FeatureFlagService;
use App\Services\SubscriptionService;
use App\Services\TenantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SubscriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): SubscriptionService
    {
        return app(SubscriptionService::class);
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
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    // --- container binding ------------------------------------------------

    public function test_container_resolves_subscription_service_via_interface(): void
    {
        $resolved = app(SubscriptionServiceInterface::class);

        $this->assertInstanceOf(SubscriptionService::class, $resolved);
    }

    // --- plans() ----------------------------------------------------------

    public function test_plans_returns_three_supported_plans_with_expected_structure(): void
    {
        $plans = $this->service()->plans();

        $this->assertSame(
            [
                FeatureFlagService::PLAN_FREE,
                FeatureFlagService::PLAN_STARTER,
                FeatureFlagService::PLAN_ENTERPRISE,
            ],
            array_keys($plans)
        );

        foreach ($plans as $key => $plan) {
            $this->assertSame(['name', 'price_idr', 'features'], array_keys($plan));
            $this->assertIsString($plan['name']);
            $this->assertIsInt($plan['price_idr']);
            $this->assertIsArray($plan['features']);
            $this->assertSame(
                FeatureFlagService::PLAN_DEFAULTS[$key],
                $plan['features'],
                "Plan {$key} features should match FeatureFlagService::PLAN_DEFAULTS."
            );
        }

        $this->assertSame(0, $plans[FeatureFlagService::PLAN_FREE]['price_idr']);
        $this->assertGreaterThan(0, $plans[FeatureFlagService::PLAN_STARTER]['price_idr']);
        $this->assertGreaterThan(
            $plans[FeatureFlagService::PLAN_STARTER]['price_idr'],
            $plans[FeatureFlagService::PLAN_ENTERPRISE]['price_idr']
        );
    }

    // --- setPlan() --------------------------------------------------------

    public function test_set_plan_updates_plan_column_and_applies_feature_defaults(): void
    {
        $tenant = $this->createTenant([
            'subscription_plan' => 'free',
            'features_enabled' => ['chatbot' => true],
        ]);

        $this->service()->setPlan($tenant, FeatureFlagService::PLAN_ENTERPRISE);

        $fresh = $tenant->fresh();
        $this->assertSame(FeatureFlagService::PLAN_ENTERPRISE, $fresh->subscription_plan);

        // Enterprise has every feature in the catalog enabled.
        $expected = [];
        foreach (FeatureFlagService::FEATURES as $feature) {
            $expected[$feature] = true;
        }
        $this->assertSame($expected, $fresh->features_enabled);
    }

    public function test_set_plan_invalidates_tenant_domain_and_branding_cache(): void
    {
        $tenant = $this->createTenant();
        TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'custom.example.id',
        ]);

        $primaryKey = 'tenant:domain:' . strtolower($tenant->domain);
        $customKey = 'tenant:domain:custom.example.id';
        $brandingKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);

        Cache::put($primaryKey, 'cached-primary', 3600);
        Cache::put($customKey, 'cached-custom', 3600);
        Cache::put($brandingKey, ['primary_color' => '#000000'], 3600);

        $this->service()->setPlan($tenant, FeatureFlagService::PLAN_STARTER);

        $this->assertFalse(Cache::has($primaryKey), 'Primary domain cache should be invalidated.');
        $this->assertFalse(Cache::has($customKey), 'Custom domain cache should be invalidated.');
        $this->assertFalse(Cache::has($brandingKey), 'Branding cache should be invalidated.');
    }

    public function test_set_plan_throws_for_unknown_plan(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);

        $this->service()->setPlan($tenant, 'platinum');
    }

    // --- extend() ---------------------------------------------------------

    public function test_extend_adds_days_to_now_when_subscription_is_null(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $tenant = $this->createTenant(['subscription_expires_at' => null]);

        $this->service()->extend($tenant, 30);

        $expected = Carbon::parse('2025-06-01 10:00:00')->addDays(30);
        $this->assertTrue(
            $expected->equalTo($tenant->fresh()->subscription_expires_at),
            'Expiry should be exactly 30 days after now when starting from null.'
        );

        Carbon::setTestNow();
    }

    public function test_extend_adds_days_to_future_expiry_when_not_yet_expired(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $tenant = $this->createTenant([
            'subscription_expires_at' => '2025-07-01 10:00:00',
        ]);

        $this->service()->extend($tenant, 30);

        $expected = Carbon::parse('2025-07-01 10:00:00')->addDays(30);
        $this->assertTrue(
            $expected->equalTo($tenant->fresh()->subscription_expires_at),
            'Expiry should be added on top of existing future expiry.'
        );

        Carbon::setTestNow();
    }

    public function test_extend_resets_to_now_plus_days_when_already_expired(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $tenant = $this->createTenant([
            'subscription_expires_at' => '2025-01-01 10:00:00',
        ]);

        $this->service()->extend($tenant, 30);

        $expected = Carbon::parse('2025-06-01 10:00:00')->addDays(30);
        $this->assertTrue(
            $expected->equalTo($tenant->fresh()->subscription_expires_at),
            'Expired tenants should restart from "now" rather than backdate.'
        );

        Carbon::setTestNow();
    }

    public function test_extend_rejects_zero_or_negative_days(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);

        $this->service()->extend($tenant, 0);
    }

    // --- isExpired() ------------------------------------------------------

    public function test_is_expired_returns_false_when_expires_at_is_null(): void
    {
        $tenant = $this->createTenant(['subscription_expires_at' => null]);

        $this->assertFalse($this->service()->isExpired($tenant));
    }

    public function test_is_expired_returns_true_for_past_expiry(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');
        $tenant = $this->createTenant(['subscription_expires_at' => '2025-05-30 10:00:00']);

        $this->assertTrue($this->service()->isExpired($tenant));

        Carbon::setTestNow();
    }

    public function test_is_expired_returns_false_for_future_expiry(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');
        $tenant = $this->createTenant(['subscription_expires_at' => '2025-06-30 10:00:00']);

        $this->assertFalse($this->service()->isExpired($tenant));

        Carbon::setTestNow();
    }

    // --- isExpiringSoon() -------------------------------------------------

    public function test_is_expiring_soon_returns_true_when_within_default_window(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $tenant = $this->createTenant(['subscription_expires_at' => '2025-06-05 10:00:00']);

        $this->assertTrue($this->service()->isExpiringSoon($tenant));

        Carbon::setTestNow();
    }

    public function test_is_expiring_soon_returns_false_when_outside_window(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $tenant = $this->createTenant(['subscription_expires_at' => '2025-07-15 10:00:00']);

        $this->assertFalse($this->service()->isExpiringSoon($tenant));

        Carbon::setTestNow();
    }

    public function test_is_expiring_soon_returns_false_for_already_expired_tenants(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $tenant = $this->createTenant(['subscription_expires_at' => '2025-05-25 10:00:00']);

        $this->assertFalse(
            $this->service()->isExpiringSoon($tenant),
            'Already expired tenants should not be flagged as expiring soon.'
        );

        Carbon::setTestNow();
    }

    public function test_is_expiring_soon_returns_false_when_expires_at_is_null(): void
    {
        $tenant = $this->createTenant(['subscription_expires_at' => null]);

        $this->assertFalse($this->service()->isExpiringSoon($tenant));
    }

    public function test_is_expiring_soon_respects_custom_window(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $tenant = $this->createTenant(['subscription_expires_at' => '2025-06-20 10:00:00']);

        $this->assertFalse($this->service()->isExpiringSoon($tenant, 7));
        $this->assertTrue($this->service()->isExpiringSoon($tenant, 30));

        Carbon::setTestNow();
    }

    // --- expiringList() ---------------------------------------------------

    public function test_expiring_list_returns_only_tenants_within_window_sorted_asc(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $expiringSoonNear = $this->createTenant([
            'name' => 'Tenant A',
            'slug' => 'tenant-a',
            'domain' => 'tenant-a.smartvillage.id',
            'subscription_expires_at' => '2025-06-03 10:00:00',
        ]);
        $expiringSoonFar = $this->createTenant([
            'name' => 'Tenant B',
            'slug' => 'tenant-b',
            'domain' => 'tenant-b.smartvillage.id',
            'subscription_expires_at' => '2025-06-07 09:00:00',
        ]);
        // Outside window (15 days out)
        $this->createTenant([
            'name' => 'Tenant C',
            'slug' => 'tenant-c',
            'domain' => 'tenant-c.smartvillage.id',
            'subscription_expires_at' => '2025-06-16 10:00:00',
        ]);
        // Already expired
        $this->createTenant([
            'name' => 'Tenant D',
            'slug' => 'tenant-d',
            'domain' => 'tenant-d.smartvillage.id',
            'subscription_expires_at' => '2025-05-20 10:00:00',
        ]);
        // Null expiry
        $this->createTenant([
            'name' => 'Tenant E',
            'slug' => 'tenant-e',
            'domain' => 'tenant-e.smartvillage.id',
            'subscription_expires_at' => null,
        ]);

        $list = $this->service()->expiringList(7);

        $this->assertCount(2, $list);
        $this->assertSame(
            [$expiringSoonNear->id, $expiringSoonFar->id],
            $list->pluck('id')->all(),
            'Result should be ordered by subscription_expires_at ascending.'
        );

        Carbon::setTestNow();
    }
}
