<?php

namespace Tests\Feature\SuperAdmin;

use App\Livewire\SuperAdmin\CreateTenant;
use App\Livewire\SuperAdmin\TenantDetail;
use App\Livewire\SuperAdmin\TenantList;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Integration coverage for Task 10.3 — Tenant Management pages
 * (Requirements 14.1–14.6).
 *
 * Validates the three Livewire components mounted under
 * `/super-admin/tenants`:
 *
 *   - TenantList    — paginated table + case-insensitive search
 *   - CreateTenant  — form to create tenant + initial admin_desa user,
 *                     enforcing slug/domain uniqueness at validation
 *   - TenantDetail  — overview cards, activity feed, admin users, tabs,
 *                     activate/deactivate action with cache invalidation
 */
class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Platform Operator',
            'email' => 'ops-'.uniqid().'@desaetam.id',
            'password' => Hash::make('platform-secret'),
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
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    // --- TenantList -------------------------------------------------------

    public function test_tenant_list_renders_for_super_admin(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        $this->get(route('super-admin.tenants.index'))
            ->assertOk()
            ->assertSee($tenant->name)
            ->assertSee($tenant->domain);
    }

    public function test_tenant_list_search_filters_by_name_case_insensitively(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $match = $this->createTenant([
            'name' => 'Desa Bahagia',
            'slug' => 'desa-bahagia',
            'domain' => 'desa-bahagia.smartvillage.id',
        ]);

        $other = $this->createTenant([
            'name' => 'Desa Sentosa',
            'slug' => 'desa-sentosa',
            'domain' => 'desa-sentosa.smartvillage.id',
        ]);

        Livewire::test(TenantList::class)
            ->set('search', 'BAHAGIA')
            ->assertSee($match->name)
            ->assertDontSee($other->name);
    }

    public function test_tenant_list_search_filters_by_slug_or_domain(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $match = $this->createTenant([
            'name' => 'Desa Pertama',
            'slug' => 'desa-target-slug',
            'domain' => 'desa-pertama.smartvillage.id',
        ]);

        $other = $this->createTenant([
            'name' => 'Desa Kedua',
            'slug' => 'desa-kedua',
            'domain' => 'desa-kedua.smartvillage.id',
        ]);

        Livewire::test(TenantList::class)
            ->set('search', 'target-slug')
            ->assertSee($match->name)
            ->assertDontSee($other->name);
    }

    // --- CreateTenant -----------------------------------------------------

    public function test_create_tenant_persists_tenant_and_initial_admin_user(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(CreateTenant::class)
            ->set('name', 'Desa Baru')
            ->set('slug', 'desa-baru')
            ->set('domain', 'desa-baru.smartvillage.id')
            ->set('primary_color', '#10b981')
            ->set('secondary_color', '#059669')
            ->set('kabupaten', 'Bandung')
            ->set('provinsi', 'Jawa Barat')
            ->set('subscription_plan', 'starter')
            ->set('admin_name', 'Admin Desa Baru')
            ->set('admin_email', 'admin-baru@desaetam.id')
            ->set('admin_password', 'rahasia-baru')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tenants', [
            'slug' => 'desa-baru',
            'domain' => 'desa-baru.smartvillage.id',
            'subscription_plan' => 'starter',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'admin-baru@desaetam.id',
            'role' => AuthService::ROLE_ADMIN_DESA,
        ]);

        // Initial admin must be linked to the tenant we just created.
        $tenant = Tenant::where('slug', 'desa-baru')->firstOrFail();
        $admin = User::where('email', 'admin-baru@desaetam.id')->firstOrFail();
        $this->assertSame($tenant->id, $admin->tenant_id);

        // Plan defaults applied (starter has chatbot + marketplace_umkm + analytics).
        $this->assertSame(
            ['chatbot' => true, 'marketplace_umkm' => true, 'advanced_analytics' => true],
            $tenant->features_enabled,
        );
    }

    public function test_create_tenant_rejects_duplicate_domain(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $this->createTenant([
            'slug' => 'desa-pertama',
            'domain' => 'duplicate.smartvillage.id',
        ]);

        Livewire::test(CreateTenant::class)
            ->set('name', 'Desa Duplikat')
            ->set('slug', 'desa-duplikat')
            ->set('domain', 'duplicate.smartvillage.id')
            ->set('subscription_plan', 'free')
            ->set('admin_name', 'Admin Duplikat')
            ->set('admin_email', 'admin-dup@desaetam.id')
            ->set('admin_password', 'rahasia-baru')
            ->call('submit')
            ->assertHasErrors(['domain' => 'unique']);

        // Tenant should NOT have been inserted.
        $this->assertDatabaseMissing('tenants', ['slug' => 'desa-duplikat']);
        $this->assertDatabaseMissing('users', ['email' => 'admin-dup@desaetam.id']);
    }

    public function test_create_tenant_rejects_duplicate_slug(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $this->createTenant(['slug' => 'desa-existing']);

        Livewire::test(CreateTenant::class)
            ->set('name', 'Desa Lain')
            ->set('slug', 'desa-existing')
            ->set('domain', 'desa-lain.smartvillage.id')
            ->set('subscription_plan', 'free')
            ->set('admin_name', 'Admin Lain')
            ->set('admin_email', 'admin-lain@desaetam.id')
            ->set('admin_password', 'rahasia-baru')
            ->call('submit')
            ->assertHasErrors(['slug' => 'unique']);
    }

    // --- TenantDetail -----------------------------------------------------

    public function test_tenant_detail_renders_tenant_information(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        $this->get(route('super-admin.tenants.show', $tenant))
            ->assertOk()
            ->assertSee($tenant->name)
            ->assertSee($tenant->domain);
    }

    public function test_tenant_detail_toggle_active_deactivates_active_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant(['is_active' => true]);

        Livewire::test(TenantDetail::class, ['tenant' => $tenant])
            ->call('toggleActive');

        $this->assertFalse($tenant->fresh()->is_active);
    }

    public function test_tenant_detail_toggle_active_reactivates_inactive_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant(['is_active' => false]);

        Livewire::test(TenantDetail::class, ['tenant' => $tenant])
            ->call('toggleActive');

        $this->assertTrue($tenant->fresh()->is_active);
    }

    public function test_tenant_detail_set_tab_only_accepts_known_tabs(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        Livewire::test(TenantDetail::class, ['tenant' => $tenant])
            ->assertSet('activeTab', 'branding')
            ->call('setTab', 'features')
            ->assertSet('activeTab', 'features')
            ->call('setTab', 'malicious-tab')
            ->assertSet('activeTab', 'features');
    }
}
