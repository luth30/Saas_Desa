<?php

namespace Tests\Unit\Traits;

use App\Models\Tenant;
use App\Scopes\TenantScope;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BelongsToTenantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a test table for our fake model
        Schema::create('tenant_scoped_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('tenant_scoped_items');
        parent::tearDown();
    }

    public function test_auto_assigns_tenant_id_on_creation_when_tenant_context_is_active(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Village',
            'slug' => 'test-village',
            'domain' => 'test.smartvillage.id',
        ]);

        app()->instance('currentTenant', $tenant);

        $item = TenantScopedItem::create(['name' => 'Test Item']);

        $this->assertEquals($tenant->id, $item->tenant_id);
    }

    public function test_does_not_override_explicit_tenant_id(): void
    {
        $tenant1 = Tenant::create([
            'name' => 'Village One',
            'slug' => 'village-one',
            'domain' => 'one.smartvillage.id',
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Village Two',
            'slug' => 'village-two',
            'domain' => 'two.smartvillage.id',
        ]);

        app()->instance('currentTenant', $tenant1);

        $item = TenantScopedItem::create([
            'name' => 'Explicit Tenant Item',
            'tenant_id' => $tenant2->id,
        ]);

        $this->assertEquals($tenant2->id, $item->tenant_id);
    }

    public function test_throws_exception_when_creating_without_tenant_context_and_without_explicit_tenant_id(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot create TenantScopedItem without a tenant context');

        // Ensure no tenant is bound
        app()->forgetInstance('currentTenant');

        TenantScopedItem::create(['name' => 'Orphan Item']);
    }

    public function test_scopes_queries_to_current_tenant(): void
    {
        $tenant1 = Tenant::create([
            'name' => 'Village One',
            'slug' => 'village-one',
            'domain' => 'one.smartvillage.id',
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Village Two',
            'slug' => 'village-two',
            'domain' => 'two.smartvillage.id',
        ]);

        // Create items for both tenants
        app()->instance('currentTenant', $tenant1);
        TenantScopedItem::create(['name' => 'Item A']);
        TenantScopedItem::create(['name' => 'Item B']);

        app()->instance('currentTenant', $tenant2);
        TenantScopedItem::create(['name' => 'Item C']);

        // Query with tenant1 context should only return tenant1's items
        app()->instance('currentTenant', $tenant1);
        $items = TenantScopedItem::all();

        $this->assertCount(2, $items);
        $this->assertTrue($items->every(fn ($item) => $item->tenant_id === $tenant1->id));
    }

    public function test_without_tenant_scope_returns_all_records(): void
    {
        $tenant1 = Tenant::create([
            'name' => 'Village One',
            'slug' => 'village-one',
            'domain' => 'one.smartvillage.id',
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Village Two',
            'slug' => 'village-two',
            'domain' => 'two.smartvillage.id',
        ]);

        app()->instance('currentTenant', $tenant1);
        TenantScopedItem::create(['name' => 'Item A']);

        app()->instance('currentTenant', $tenant2);
        TenantScopedItem::create(['name' => 'Item B']);

        // withoutTenantScope should return all records regardless of current tenant
        $allItems = TenantScopedItem::withoutTenantScope()->get();

        $this->assertCount(2, $allItems);
    }

    public function test_tenant_relationship_is_defined(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Village',
            'slug' => 'test-village',
            'domain' => 'test.smartvillage.id',
        ]);

        app()->instance('currentTenant', $tenant);

        $item = TenantScopedItem::create(['name' => 'Test Item']);

        $this->assertInstanceOf(Tenant::class, $item->tenant);
        $this->assertEquals($tenant->id, $item->tenant->id);
    }

    public function test_scope_not_applied_when_no_tenant_context(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Village',
            'slug' => 'test-village',
            'domain' => 'test.smartvillage.id',
        ]);

        // Insert directly to bypass the creating event
        \DB::table('tenant_scoped_items')->insert([
            'tenant_id' => $tenant->id,
            'name' => 'Direct Insert',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Without tenant context, scope should not filter
        app()->forgetInstance('currentTenant');
        $items = TenantScopedItem::all();

        $this->assertCount(1, $items);
    }
}

/**
 * A fake model used for testing the BelongsToTenant trait.
 */
class TenantScopedItem extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_scoped_items';

    protected $fillable = ['name', 'tenant_id'];
}
