<?php

namespace Tests\Feature\SuperAdmin;

use App\Livewire\SuperAdmin\SubscriptionList;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Coverage for the Super Admin → Langganan page (Requirements 16.1–16.5).
 *
 * Specifically verifies:
 *   - The page renders for an authenticated super_admin (Requirements 16.2, 12.1).
 *   - Status badges follow the design rules:
 *       * Tenants whose `subscription_expires_at` is within 7 days display
 *         the amber "Expiring Soon" badge (Requirement 16.4).
 *       * Tenants whose `subscription_expires_at` is in the past display
 *         the rose "Expired" badge (Requirement 16.5).
 *   - The `changePlan` action persists the new plan and applies feature
 *     defaults from FeatureFlagService::PLAN_DEFAULTS (Requirements 16.2 + 19.5).
 *   - The `extend` action pushes `subscription_expires_at` forward
 *     (Requirement 16.3).
 */
class SubscriptionListTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(array $overrides = []): Tenant
    {
        $suffix = uniqid();

        return Tenant::create(array_merge([
            'name' => 'Desa Test '.$suffix,
            'slug' => 'desa-test-'.$suffix,
            'domain' => $suffix.'.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => FeatureFlagService::PLAN_FREE,
            'subscription_expires_at' => null,
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    private function actingAsSuperAdmin(): User
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        return $admin;
    }

    public function test_renders_for_super_admin(): void
    {
        $this->actingAsSuperAdmin();

        $tenant = $this->createTenant(['name' => 'Desa Sukamaju']);

        Livewire::test(SubscriptionList::class)
            ->assertOk()
            ->assertSee('Desa Sukamaju');
    }

    public function test_shows_expiring_soon_badge_for_tenant_within_seven_days(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $this->actingAsSuperAdmin();

        $this->createTenant([
            'name' => 'Desa Expiring',
            'subscription_expires_at' => '2025-06-05 10:00:00',
        ]);

        Livewire::test(SubscriptionList::class)
            ->assertSee('Desa Expiring')
            ->assertSee('Expiring Soon');

        Carbon::setTestNow();
    }

    public function test_shows_expired_badge_for_tenant_with_past_expiry(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $this->actingAsSuperAdmin();

        $this->createTenant([
            'name' => 'Desa Expired',
            'subscription_expires_at' => '2025-05-01 10:00:00',
        ]);

        Livewire::test(SubscriptionList::class)
            ->assertSee('Desa Expired')
            ->assertSee('Expired');

        Carbon::setTestNow();
    }

    public function test_change_plan_applies_feature_defaults(): void
    {
        $this->actingAsSuperAdmin();

        $tenant = $this->createTenant([
            'subscription_plan' => FeatureFlagService::PLAN_FREE,
            'features_enabled' => ['chatbot' => true],
        ]);

        Livewire::test(SubscriptionList::class)
            ->call('changePlan', $tenant->id, FeatureFlagService::PLAN_ENTERPRISE)
            ->assertHasNoErrors();

        $fresh = $tenant->fresh();
        $this->assertSame(FeatureFlagService::PLAN_ENTERPRISE, $fresh->subscription_plan);

        // Enterprise enables every feature in the catalog.
        $expected = [];
        foreach (FeatureFlagService::FEATURES as $feature) {
            $expected[$feature] = true;
        }
        $this->assertSame($expected, $fresh->features_enabled);
    }

    public function test_extend_updates_subscription_expires_at(): void
    {
        Carbon::setTestNow('2025-06-01 10:00:00');

        $this->actingAsSuperAdmin();

        $tenant = $this->createTenant([
            'subscription_expires_at' => '2025-07-01 10:00:00',
        ]);

        Livewire::test(SubscriptionList::class)
            ->call('extend', $tenant->id, 30)
            ->assertHasNoErrors();

        $expected = Carbon::parse('2025-07-01 10:00:00')->addDays(30);

        $this->assertTrue(
            $expected->equalTo($tenant->fresh()->subscription_expires_at),
            'Expiry should be 30 days after the previous future expiry.'
        );

        Carbon::setTestNow();
    }
}
