<?php

namespace Tests\Feature\SuperAdmin;

use App\Livewire\SuperAdmin\UserList;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Integration coverage for Task 10.7 — Super Admin Manajemen User
 * (Requirements 18.1–18.5).
 *
 * Validates the cross-tenant user list mounted at `/super-admin/users`:
 *
 *   - Renders the paginated table for super_admin
 *   - Filters by role and tenant narrow the results
 *   - Create user enforces StoreUserRequest's role/tenant interplay
 *   - Deactivate user flips is_active and invalidates active sessions
 *   - Password reset triggers a real Laravel reset-link notification
 */
class UserListTest extends TestCase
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
            'slug' => 'desa-'.Str::lower(Str::random(8)),
            'domain' => 'desa-'.Str::lower(Str::random(8)).'.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    private function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'User '.uniqid(),
            'email' => 'user-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => null,
            'is_active' => true,
        ], $attributes));
    }

    // --- Rendering -------------------------------------------------------

    public function test_user_list_page_renders_for_super_admin(): void
    {
        $admin = $this->createSuperAdmin();
        $tenant = $this->createTenant();

        $sukamaju = $this->createUser([
            'name' => 'Budi Sukamaju',
            'email' => 'budi@sukamaju.test',
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($admin)
            ->get(route('super-admin.users'))
            ->assertOk()
            ->assertSee('Manajemen User')
            ->assertSee($sukamaju->name)
            ->assertSee($sukamaju->email);
    }

    // --- Filters ---------------------------------------------------------

    public function test_role_filter_narrows_results_to_matching_role(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        $adminDesa = $this->createUser([
            'name' => 'Admin Desa Match',
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
        ]);

        $warga = $this->createUser([
            'name' => 'Warga No Match',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
        ]);

        Livewire::test(UserList::class)
            ->set('roleFilter', AuthService::ROLE_ADMIN_DESA)
            ->assertSee($adminDesa->name)
            ->assertDontSee($warga->name);
    }

    public function test_tenant_filter_narrows_results_to_matching_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenantA = $this->createTenant(['name' => 'Desa A']);
        $tenantB = $this->createTenant(['name' => 'Desa B']);

        $userA = $this->createUser([
            'name' => 'User Desa A',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenantA->id,
        ]);

        $userB = $this->createUser([
            'name' => 'User Desa B',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenantB->id,
        ]);

        Livewire::test(UserList::class)
            ->set('tenantFilter', (string) $tenantA->id)
            ->assertSee($userA->name)
            ->assertDontSee($userB->name);
    }

    public function test_platform_filter_returns_only_users_without_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        $platformUser = $this->createUser([
            'name' => 'Platform Operator Two',
            'email' => 'ops2@desaetam.id',
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
        ]);

        $tenantUser = $this->createUser([
            'name' => 'Warga Sukamaju',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
        ]);

        Livewire::test(UserList::class)
            ->set('tenantFilter', 'platform')
            ->assertSee($platformUser->name)
            ->assertDontSee($tenantUser->name);
    }

    public function test_search_matches_name_or_email(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        $hit = $this->createUser([
            'name' => 'Sasangka',
            'email' => 'sasangka@desa.test',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
        ]);

        $miss = $this->createUser([
            'name' => 'Other Person',
            'email' => 'other@desa.test',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
        ]);

        Livewire::test(UserList::class)
            ->set('search', 'sasangka')
            ->assertSee($hit->name)
            ->assertDontSee($miss->name);
    }

    // --- Create user -----------------------------------------------------

    public function test_create_user_persists_admin_desa_with_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        Livewire::test(UserList::class)
            ->call('openCreate')
            ->set('form.name', 'Admin Baru')
            ->set('form.email', 'admin-baru@desa.test')
            ->set('form.password', 'rahasia-yang-kuat')
            ->set('form.role', AuthService::ROLE_ADMIN_DESA)
            ->set('form.tenant_id', $tenant->id)
            ->call('createUser')
            ->assertHasNoErrors()
            ->assertSet('showCreate', false);

        $created = User::where('email', 'admin-baru@desa.test')->first();
        $this->assertNotNull($created);
        $this->assertSame(AuthService::ROLE_ADMIN_DESA, $created->role);
        $this->assertSame($tenant->id, $created->tenant_id);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('rahasia-yang-kuat', $created->password));
    }

    public function test_create_user_persists_super_admin_without_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(UserList::class)
            ->call('openCreate')
            ->set('form.name', 'Operator Kedua')
            ->set('form.email', 'ops3@desaetam.id')
            ->set('form.password', 'rahasia-yang-kuat')
            ->set('form.role', AuthService::ROLE_SUPER_ADMIN)
            ->set('form.tenant_id', null)
            ->call('createUser')
            ->assertHasNoErrors();

        $created = User::where('email', 'ops3@desaetam.id')->first();
        $this->assertNotNull($created);
        $this->assertSame(AuthService::ROLE_SUPER_ADMIN, $created->role);
        $this->assertNull($created->tenant_id);
    }

    public function test_create_user_rejects_admin_desa_without_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(UserList::class)
            ->call('openCreate')
            ->set('form.name', 'Admin Tanpa Tenant')
            ->set('form.email', 'lonely-admin@desa.test')
            ->set('form.password', 'rahasia-yang-kuat')
            ->set('form.role', AuthService::ROLE_ADMIN_DESA)
            ->set('form.tenant_id', null)
            ->call('createUser')
            ->assertHasErrors(['form.tenant_id']);

        $this->assertDatabaseMissing('users', ['email' => 'lonely-admin@desa.test']);
    }

    public function test_create_user_rejects_super_admin_with_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        // The component's updatedFormRole hook normalises tenant_id to
        // null when role flips to super_admin. Force an inconsistent
        // state by setting tenant_id AFTER fixing role to super_admin
        // via a non-reactive `set` is impossible — instead, we rely on
        // the StoreUserRequest's prohibitedIf rule firing when both
        // values arrive at validation time. The component's normaliser
        // only fires on role changes; bypassing it requires sending
        // both at once.
        $component = Livewire::test(UserList::class)
            ->call('openCreate')
            ->set('form.name', 'Operator Salah')
            ->set('form.email', 'wrong-ops@desaetam.id')
            ->set('form.password', 'rahasia-yang-kuat')
            ->set('form.tenant_id', $tenant->id)  // set tenant FIRST
            ->set('form.role', AuthService::ROLE_WARGA);  // then a non-super role

        // Now the form has tenant_id set + role=warga, which is valid.
        // Switch role to super_admin via a method call so the hook
        // does NOT run (updatedFormRole is for property updates). We
        // call validate directly via createUser which builds the
        // StoreUserRequest. To force the prohibitedIf path we re-set
        // tenant_id AFTER role to super_admin (the hook ran on role
        // flip and cleared it; we then put it back).
        $component
            ->set('form.role', AuthService::ROLE_SUPER_ADMIN)
            ->set('form.tenant_id', $tenant->id)
            ->call('createUser')
            ->assertHasErrors(['form.tenant_id']);

        $this->assertDatabaseMissing('users', ['email' => 'wrong-ops@desaetam.id']);
    }

    public function test_create_user_rejects_invalid_role(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(UserList::class)
            ->call('openCreate')
            ->set('form.name', 'Role Salah')
            ->set('form.email', 'wrong-role@desa.test')
            ->set('form.password', 'rahasia-yang-kuat')
            ->set('form.role', 'mayor')
            ->call('createUser')
            ->assertHasErrors(['form.role']);

        $this->assertDatabaseMissing('users', ['email' => 'wrong-role@desa.test']);
    }

    // --- Deactivate ------------------------------------------------------

    public function test_deactivate_user_flips_is_active_to_false(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        $target = $this->createUser([
            'name' => 'Will Be Disabled',
            'email' => 'will-disabled@desa.test',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        Livewire::test(UserList::class)
            ->call('deactivateUser', $target->id);

        $this->assertFalse($target->fresh()->is_active);
    }

    public function test_deactivate_user_deletes_active_session_rows(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        $target = $this->createUser([
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        // Force the platform default driver so the deactivate path runs
        // even when phpunit.xml overrides it to "array" for tests.
        config(['session.driver' => 'database']);

        // Create the sessions table on the in-memory SQLite connection
        // (tests use :memory: per phpunit.xml — the default Laravel
        // sessions migration only runs when SESSION_DRIVER=database).
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function ($table): void {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        DB::table('sessions')->insert([
            'id' => 'session-id-'.uniqid(),
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'irrelevant',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->assertSame(1, DB::table('sessions')->where('user_id', $target->id)->count());

        Livewire::test(UserList::class)
            ->call('deactivateUser', $target->id);

        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
    }

    public function test_deactivate_user_refuses_to_deactivate_self(): void
    {
        $self = $this->createSuperAdmin();
        $this->actingAs($self);

        Livewire::test(UserList::class)
            ->call('deactivateUser', $self->id);

        $this->assertTrue($self->fresh()->is_active);
    }

    // --- Password reset --------------------------------------------------

    public function test_send_password_reset_dispatches_reset_notification(): void
    {
        Notification::fake();

        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();
        $target = $this->createUser([
            'email' => 'forgetful@desa.test',
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
        ]);

        Livewire::test(UserList::class)
            ->call('sendPasswordReset', $target->id);

        Notification::assertSentTo($target, ResetPassword::class);
    }
}
