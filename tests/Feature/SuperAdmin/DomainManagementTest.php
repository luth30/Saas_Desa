<?php

namespace Tests\Feature\SuperAdmin;

use App\Contracts\Services\DomainServiceInterface;
use App\DTOs\VerificationResult;
use App\Livewire\SuperAdmin\DomainManagement;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\AuthService;
use App\Services\DomainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature coverage for the Super Admin Domain Management Livewire
 * component (Requirements 15.1–15.5). Each test exercises the component
 * directly via Livewire's testing harness and asserts both the user-
 * visible behaviour (rendered HTML, errors) and the persisted side
 * effects (database state).
 */
class DomainManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('domain.expected_a_record', '203.0.113.10');
        config()->set('domain.expected_cname', 'platform.smartvillage.id');
    }

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => 'super@desaetam.test',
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
        ], $overrides));
    }

    // -- list rendering ---------------------------------------------------

    public function test_list_renders_existing_domains_with_status_badges(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'verified.example.com',
            'is_primary' => false,
            'dns_verified' => true,
            'ssl_active' => true,
            'verified_at' => now(),
        ]);
        TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'pending.example.com',
            'is_primary' => false,
            'dns_verified' => false,
            'ssl_active' => false,
        ]);

        Livewire::test(DomainManagement::class)
            ->assertSuccessful()
            ->assertSee('verified.example.com')
            ->assertSee('pending.example.com')
            ->assertSee('DNS Verified')
            ->assertSee('Belum Verified')
            ->assertSee('SSL Aktif')
            ->assertSee('SSL Belum Aktif')
            // The DNS expectations panel exposes the configured records so
            // operators can copy them into their DNS provider.
            ->assertSee('203.0.113.10')
            ->assertSee('platform.smartvillage.id');
    }

    public function test_list_route_is_accessible_for_super_admin(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $response = $this->get('/super-admin/domains');

        $response->assertOk();
        $response->assertSeeText('Manajemen Domain');
    }

    // -- addDomain --------------------------------------------------------

    public function test_add_domain_creates_tenant_domain_record(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        Livewire::test(DomainManagement::class)
            ->call('openAddModal')
            ->set('tenantId', $tenant->id)
            ->set('newDomain', 'custom.example.com')
            ->call('addDomain')
            ->assertHasNoErrors()
            ->assertSet('showAddModal', false);

        $this->assertDatabaseHas('tenant_domains', [
            'tenant_id' => $tenant->id,
            'domain' => 'custom.example.com',
            'dns_verified' => false,
            'ssl_active' => false,
        ]);
    }

    public function test_add_domain_normalizes_input_to_lowercase(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        Livewire::test(DomainManagement::class)
            ->set('tenantId', $tenant->id)
            ->set('newDomain', '  Custom.Example.COM  ')
            ->call('addDomain')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tenant_domains', [
            'domain' => 'custom.example.com',
        ]);
    }

    public function test_add_domain_rejects_duplicate_domain_with_user_visible_error(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'taken.example.com',
            'is_primary' => false,
            'dns_verified' => false,
            'ssl_active' => false,
        ]);

        Livewire::test(DomainManagement::class)
            ->set('tenantId', $tenant->id)
            ->set('newDomain', 'taken.example.com')
            ->call('addDomain')
            ->assertHasErrors(['newDomain']);

        // Only the original record exists — the duplicate insert was rejected.
        $this->assertSame(
            1,
            TenantDomain::query()->where('domain', 'taken.example.com')->count(),
        );
    }

    public function test_add_domain_rejects_invalid_format(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        Livewire::test(DomainManagement::class)
            ->set('tenantId', $tenant->id)
            ->set('newDomain', 'not_a_valid_domain')
            ->call('addDomain')
            ->assertHasErrors(['newDomain']);

        $this->assertDatabaseMissing('tenant_domains', [
            'domain' => 'not_a_valid_domain',
        ]);
    }

    public function test_add_domain_requires_tenant_and_domain_fields(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(DomainManagement::class)
            ->set('tenantId', null)
            ->set('newDomain', '')
            ->call('addDomain')
            ->assertHasErrors(['tenantId', 'newDomain']);
    }

    // -- verify -----------------------------------------------------------

    public function test_verify_marks_domain_verified_when_service_returns_success(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        $domain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'custom.example.com',
            'is_primary' => false,
            'dns_verified' => false,
            'ssl_active' => false,
        ]);

        // Stub the DomainService so the component sees a guaranteed success
        // without touching the network.
        $this->app->bind(DomainServiceInterface::class, function () {
            return new class extends DomainService {
                protected function lookupDns(string $domain): array
                {
                    return [
                        ['type' => 'A', 'ip' => '203.0.113.10'],
                    ];
                }
            };
        });

        Livewire::test(DomainManagement::class)
            ->call('verify', $domain->id)
            ->assertSuccessful();

        $domain->refresh();
        $this->assertTrue($domain->dns_verified);
        $this->assertNotNull($domain->verified_at);
    }

    public function test_verify_surfaces_error_message_when_service_returns_failure(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        $domain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'custom.example.com',
            'is_primary' => false,
            'dns_verified' => false,
            'ssl_active' => false,
        ]);

        // Stub returns a record pointing elsewhere so verification fails.
        $this->app->bind(DomainServiceInterface::class, function () {
            return new class extends DomainService {
                protected function lookupDns(string $domain): array
                {
                    return [
                        ['type' => 'A', 'ip' => '198.51.100.1'],
                    ];
                }
            };
        });

        $component = Livewire::test(DomainManagement::class)
            ->call('verify', $domain->id)
            ->assertSuccessful();

        $domain->refresh();
        $this->assertFalse($domain->dns_verified);

        $results = $component->get('verificationResults');
        $this->assertArrayHasKey($domain->id, $results);
        $this->assertFalse($results[$domain->id]['verified']);
        $this->assertNotNull($results[$domain->id]['message']);
    }

    // -- detach -----------------------------------------------------------

    public function test_detach_removes_the_tenant_domain_record(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        $domain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'temporary.example.com',
            'is_primary' => false,
            'dns_verified' => false,
            'ssl_active' => false,
        ]);

        Livewire::test(DomainManagement::class)
            ->call('detach', $domain->id)
            ->assertSuccessful();

        $this->assertDatabaseMissing('tenant_domains', [
            'id' => $domain->id,
        ]);
    }
}
