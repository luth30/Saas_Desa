<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\DomainServiceInterface;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\DomainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class DomainServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('domain.expected_a_record', '203.0.113.10');
        config()->set('domain.expected_cname', 'platform.smartvillage.id');
    }

    private function service(): DomainService
    {
        return app(DomainService::class);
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

    // --- container binding ------------------------------------------------

    public function test_container_resolves_domain_service_via_interface(): void
    {
        $resolved = app(DomainServiceInterface::class);

        $this->assertInstanceOf(DomainService::class, $resolved);
    }

    // --- attach -----------------------------------------------------------

    public function test_attach_creates_unverified_tenant_domain(): void
    {
        $tenant = $this->createTenant();

        $domain = $this->service()->attach($tenant, 'custom.example.com');

        $this->assertInstanceOf(TenantDomain::class, $domain);
        $this->assertSame($tenant->id, $domain->tenant_id);
        $this->assertSame('custom.example.com', $domain->domain);
        $this->assertFalse($domain->dns_verified);
        $this->assertFalse($domain->ssl_active);
        $this->assertFalse($domain->is_primary);
        $this->assertNull($domain->verified_at);
        $this->assertDatabaseHas('tenant_domains', [
            'id' => $domain->id,
            'tenant_id' => $tenant->id,
            'domain' => 'custom.example.com',
        ]);
    }

    public function test_attach_normalizes_domain_to_lowercase_and_strips_whitespace(): void
    {
        $tenant = $this->createTenant();

        $domain = $this->service()->attach($tenant, '  Custom.Example.COM  ');

        $this->assertSame('custom.example.com', $domain->domain);
    }

    public function test_attach_rejects_invalid_domain_format(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Format domain tidak valid');

        $this->service()->attach($tenant, 'not_a_valid_domain');
    }

    public function test_attach_rejects_domain_without_tld(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(InvalidArgumentException::class);

        $this->service()->attach($tenant, 'localhost');
    }

    public function test_attach_rejects_duplicate_against_tenant_domains_table(): void
    {
        $tenant = $this->createTenant();
        $this->service()->attach($tenant, 'custom.example.com');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('sudah digunakan');

        $this->service()->attach($tenant, 'custom.example.com');
    }

    public function test_attach_rejects_duplicate_against_existing_tenant_primary_domain(): void
    {
        $tenant = $this->createTenant([
            'domain' => 'primary.example.com',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('sudah digunakan');

        $this->service()->attach($tenant, 'primary.example.com');
    }

    public function test_attach_uniqueness_check_is_case_insensitive(): void
    {
        $tenant = $this->createTenant([
            'domain' => 'primary.example.com',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->service()->attach($tenant, 'PRIMARY.example.com');
    }

    // --- detach -----------------------------------------------------------

    public function test_detach_removes_the_tenant_domain_record(): void
    {
        $tenant = $this->createTenant();
        $domain = $this->service()->attach($tenant, 'custom.example.com');

        $this->service()->detach($domain);

        $this->assertDatabaseMissing('tenant_domains', [
            'id' => $domain->id,
        ]);
    }

    // --- listAll ----------------------------------------------------------

    public function test_list_all_paginates_with_tenant_relationship(): void
    {
        $tenant = $this->createTenant();
        for ($i = 0; $i < 3; $i++) {
            TenantDomain::create([
                'tenant_id' => $tenant->id,
                'domain' => "alias-{$i}.example.com",
                'is_primary' => false,
                'dns_verified' => false,
                'ssl_active' => false,
            ]);
        }

        $paginator = $this->service()->listAll();

        $this->assertSame(3, $paginator->total());
        $this->assertSame(DomainService::PER_PAGE, $paginator->perPage());

        $first = $paginator->items()[0];
        $this->assertInstanceOf(TenantDomain::class, $first);
        // Tenant relationship must be eager-loaded so the listing avoids N+1.
        $this->assertTrue($first->relationLoaded('tenant'));
        $this->assertSame($tenant->id, $first->tenant->id);
    }

    // --- verify (success) -------------------------------------------------

    public function test_verify_marks_domain_verified_when_a_record_matches(): void
    {
        $tenant = $this->createTenant();
        $domain = $this->service()->attach($tenant, 'custom.example.com');

        $service = new FakeDomainService([
            ['type' => 'A', 'ip' => '203.0.113.10'],
        ]);

        $result = $service->verify($domain);

        $this->assertTrue($result->verified);
        $this->assertNull($result->errorMessage);
        $this->assertSame(['203.0.113.10'], $result->foundRecords['A']);
        $this->assertSame([], $result->foundRecords['CNAME']);

        $domain->refresh();
        $this->assertTrue($domain->dns_verified);
        $this->assertNotNull($domain->verified_at);
    }

    public function test_verify_marks_domain_verified_when_cname_matches(): void
    {
        $tenant = $this->createTenant();
        $domain = $this->service()->attach($tenant, 'custom.example.com');

        $service = new FakeDomainService([
            ['type' => 'CNAME', 'target' => 'platform.smartvillage.id.'],
        ]);

        $result = $service->verify($domain);

        $this->assertTrue($result->verified);
        $this->assertNull($result->errorMessage);
        $this->assertSame(['platform.smartvillage.id'], $result->foundRecords['CNAME']);

        $domain->refresh();
        $this->assertTrue($domain->dns_verified);
        $this->assertNotNull($domain->verified_at);
    }

    // --- verify (failure) -------------------------------------------------

    public function test_verify_returns_failure_when_no_records_present(): void
    {
        $tenant = $this->createTenant();
        $domain = $this->service()->attach($tenant, 'custom.example.com');

        $service = new FakeDomainService([]);

        $result = $service->verify($domain);

        $this->assertFalse($result->verified);
        $this->assertNotNull($result->errorMessage);
        $this->assertStringContainsString('belum dikonfigurasi', $result->errorMessage);
        $this->assertStringContainsString('203.0.113.10', $result->errorMessage);
        $this->assertStringContainsString('platform.smartvillage.id', $result->errorMessage);

        $domain->refresh();
        $this->assertFalse($domain->dns_verified);
        $this->assertNull($domain->verified_at);
    }

    public function test_verify_returns_failure_when_records_point_elsewhere(): void
    {
        $tenant = $this->createTenant();
        $domain = $this->service()->attach($tenant, 'custom.example.com');

        $service = new FakeDomainService([
            ['type' => 'A', 'ip' => '198.51.100.1'],
            ['type' => 'CNAME', 'target' => 'other.host.example.'],
        ]);

        $result = $service->verify($domain);

        $this->assertFalse($result->verified);
        $this->assertNotNull($result->errorMessage);
        $this->assertStringContainsString('198.51.100.1', $result->errorMessage);
        $this->assertStringContainsString('other.host.example', $result->errorMessage);
        $this->assertStringContainsString('seharusnya 203.0.113.10', $result->errorMessage);
        $this->assertStringContainsString('seharusnya platform.smartvillage.id', $result->errorMessage);

        $this->assertSame(['198.51.100.1'], $result->foundRecords['A']);
        $this->assertSame(['other.host.example'], $result->foundRecords['CNAME']);

        $domain->refresh();
        $this->assertFalse($domain->dns_verified);
    }

    public function test_verify_returns_failure_when_dns_lookup_throws(): void
    {
        $tenant = $this->createTenant();
        $domain = $this->service()->attach($tenant, 'custom.example.com');

        $service = new ThrowingDomainService();

        $result = $service->verify($domain);

        $this->assertFalse($result->verified);
        $this->assertNotNull($result->errorMessage);
        $this->assertStringContainsString('Gagal melakukan DNS lookup', $result->errorMessage);
        $this->assertNull($result->foundRecords);

        $domain->refresh();
        $this->assertFalse($domain->dns_verified);
    }
}

/**
 * Test subclass that returns a canned DNS record set instead of performing a
 * real network lookup. The base DomainService exposes `lookupDns` as a
 * protected method specifically so tests can override it this way.
 *
 * @internal
 */
class FakeDomainService extends DomainService
{
    /**
     * @param  array<int, array<string, mixed>>  $records
     */
    public function __construct(private readonly array $records)
    {
    }

    protected function lookupDns(string $domain): array
    {
        return $this->records;
    }
}

/**
 * @internal
 */
class ThrowingDomainService extends DomainService
{
    protected function lookupDns(string $domain): array
    {
        throw new \RuntimeException('network unavailable');
    }
}
