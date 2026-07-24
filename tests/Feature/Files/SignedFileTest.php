<?php

namespace Tests\Feature\Files;

use App\Models\Tenant;
use App\Models\User;
use App\Support\SignedFileUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature tests for the signed file serving endpoint
 * (Requirements 27.5, 27.6, 27.7).
 */
class SignedFileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Each test starts with a clean private disk.
        Storage::fake('local');

        // Make sure no tenant context leaks between tests.
        app()->forgetInstance('currentTenant');
    }

    private function createTenant(int $id = 1, array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'id' => $id,
            'name' => 'Desa Sukamaju '.$id,
            'slug' => 'desa-sukamaju-'.$id,
            'domain' => 'desa-sukamaju-'.$id.'.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    private function makeWarga(Tenant $tenant): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => 'Warga '.$counter,
            'email' => "warga{$counter}@example.test",
            'password' => Hash::make('secret-password'),
            'tenant_id' => $tenant->id,
            'role' => 'warga',
            'is_active' => true,
        ]);
    }

    private function makeSuperAdmin(): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => 'Super Admin '.$counter,
            'email' => "super{$counter}@platform.test",
            'password' => Hash::make('secret-password'),
            'tenant_id' => null,
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    private function putPhoto(string $path, string $contents = 'fake-jpeg-bytes'): void
    {
        Storage::disk('local')->put($path, $contents);
    }

    // --- happy path --------------------------------------------------------

    public function test_valid_signed_url_serves_the_file(): void
    {
        $tenant = $this->createTenant();
        $path = "tenants/{$tenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path, 'jpeg-bytes');

        $url = SignedFileUrl::for($path);

        $response = $this->get($url);

        $response->assertOk();
        $this->assertSame('jpeg-bytes', $response->streamedContent());
    }

    public function test_default_signed_url_expires_after_60_minutes(): void
    {
        $tenant = $this->createTenant();
        $path = "tenants/{$tenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path);

        $url = SignedFileUrl::for($path);

        // Travel just past the 60-minute expiry window (Requirement 27.6).
        Carbon::setTestNow(now()->addMinutes(61));

        try {
            $this->get($url)->assertForbidden();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_unsigned_request_returns_403(): void
    {
        $tenant = $this->createTenant();
        $path = "tenants/{$tenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path);

        // No signature parameters at all → signed middleware rejects.
        $response = $this->get('/files/'.$path);

        $response->assertForbidden();
    }

    public function test_tampered_signed_url_returns_403(): void
    {
        $tenant = $this->createTenant();
        $path = "tenants/{$tenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path);

        $url = SignedFileUrl::for($path);

        // Flip the last character of the signature to invalidate it.
        $tampered = preg_replace_callback(
            '/(signature=)([0-9a-f]+)/',
            function ($m) {
                $sig = $m[2];
                $last = substr($sig, -1);
                $swap = $last === '0' ? '1' : '0';

                return $m[1].substr($sig, 0, -1).$swap;
            },
            $url
        );

        $this->assertNotSame($url, $tampered, 'Tampered URL should differ from original.');

        $this->get($tampered)->assertForbidden();
    }

    public function test_path_traversal_attempt_is_rejected(): void
    {
        $tenant = $this->createTenant();
        $path = "tenants/{$tenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path);

        // Sign a path that contains traversal segments.
        $url = SignedFileUrl::for("tenants/{$tenant->id}/../1/reports/1/photo.jpg");

        $this->get($url)->assertForbidden();
    }

    public function test_returns_404_when_file_does_not_exist(): void
    {
        $this->createTenant();

        $url = SignedFileUrl::for('tenants/1/reports/9/missing.jpg');

        $this->get($url)->assertNotFound();
    }

    // --- tenant isolation --------------------------------------------------

    public function test_user_from_other_tenant_cannot_access_file_even_with_valid_signature(): void
    {
        $owningTenant = $this->createTenant(id: 1);
        $otherTenant = $this->createTenant(id: 2);

        $path = "tenants/{$owningTenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path);

        $intruder = $this->makeWarga($otherTenant);

        $url = SignedFileUrl::for($path);

        $this->actingAs($intruder)->get($url)->assertForbidden();
    }

    public function test_user_from_owning_tenant_can_access_file(): void
    {
        $tenant = $this->createTenant(id: 1);
        $path = "tenants/{$tenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path, 'owner-bytes');

        $owner = $this->makeWarga($tenant);

        $url = SignedFileUrl::for($path);

        $response = $this->actingAs($owner)->get($url);

        $response->assertOk();
        $this->assertSame('owner-bytes', $response->streamedContent());
    }

    public function test_super_admin_can_access_any_tenant_file(): void
    {
        $tenant = $this->createTenant(id: 1);
        $path = "tenants/{$tenant->id}/reports/1/photo.jpg";
        $this->putPhoto($path, 'admin-bytes');

        $superAdmin = $this->makeSuperAdmin();

        $url = SignedFileUrl::for($path);

        $response = $this->actingAs($superAdmin)->get($url);

        $response->assertOk();
        $this->assertSame('admin-bytes', $response->streamedContent());
    }
}
