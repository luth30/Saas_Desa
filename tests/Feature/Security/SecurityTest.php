<?php

namespace Tests\Feature\Security;

use App\Models\BlockedIp;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const TENANT_HOST = 'desa-sukamaju.smartvillage.id';
    private const PLATFORM_HOST = 'platform.smartvillage.id';

    protected function setUp(): void
    {
        parent::setUp();

        // Make sure no rate-limit state from other tests leaks in.
        RateLimiter::clear('login:127.0.0.1');
        Cache::flush();
    }

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => self::TENANT_HOST,
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    private function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'user@example.test',
            'password' => Hash::make('password'),
            'role' => 'warga',
            'tenant_id' => null,
            'is_active' => true,
        ], $attributes));
    }

    // --- Requirement 27.1: bcrypt cost factor 12 -------------------------

    public function test_hashing_config_defaults_to_bcrypt_cost_factor_12(): void
    {
        // The config file MUST default BCRYPT_ROUNDS to 12 even though the
        // test environment overrides it to 4 for speed (phpunit.xml).
        $configPath = config_path('hashing.php');
        $this->assertFileExists($configPath);

        $configFile = require $configPath;

        $this->assertSame('bcrypt', $configFile['driver']);
        // env() inside phpunit returns the test value of 4, but the
        // production fallback (second arg) MUST be 12.
        $this->assertSame(
            12,
            $this->extractBcryptDefault($configPath),
            'config/hashing.php must use 12 as the default bcrypt rounds.',
        );
    }

    public function test_bcrypt_hash_uses_configured_rounds(): void
    {
        // Verify a hash produced with rounds=12 starts with $2y$12$.
        $hash = Hash::make('secret-password', ['rounds' => 12]);

        $this->assertStringStartsWith('$2y$12$', $hash);
        $this->assertTrue(Hash::check('secret-password', $hash));
    }

    /**
     * Pull the integer default from `env('BCRYPT_ROUNDS', N)` in the
     * hashing config so the assertion does not depend on the test-time
     * env override.
     */
    private function extractBcryptDefault(string $configPath): int
    {
        $contents = file_get_contents($configPath);

        $matched = preg_match(
            "/env\\(\\s*'BCRYPT_ROUNDS'\\s*,\\s*(\\d+)\\s*\\)/",
            $contents,
            $matches,
        );

        $this->assertSame(1, $matched, 'Could not find BCRYPT_ROUNDS env default.');

        return (int) $matches[1];
    }

    // --- Requirement 27.3 / 27.4: login rate limit -----------------------

    public function test_login_rate_limit_returns_429_on_sixth_attempt(): void
    {
        $this->createTenant();
        $this->createUser([
            'email' => 'warga@example.id',
            'role' => 'warga',
            'tenant_id' => Tenant::first()->id,
        ]);

        // Use a constant client IP so the limiter buckets the requests
        // together. Server[REMOTE_ADDR] feeds Request::ip() in test env.
        $server = ['REMOTE_ADDR' => '198.51.100.10'];
        RateLimiter::clear('login:198.51.100.10');

        for ($i = 0; $i < 5; $i++) {
            $response = $this->call(
                'POST',
                'http://' . self::TENANT_HOST . '/login',
                ['email' => 'warga@example.id', 'password' => 'wrong-password'],
                [],
                [],
                array_merge($server, $this->transformHeadersToServerVars([])),
            );

            $this->assertNotSame(
                429,
                $response->getStatusCode(),
                "Attempt #{$i} should be allowed by the limiter.",
            );
        }

        $sixth = $this->call(
            'POST',
            'http://' . self::TENANT_HOST . '/login',
            ['email' => 'warga@example.id', 'password' => 'wrong-password'],
            [],
            [],
            array_merge($server, $this->transformHeadersToServerVars([])),
        );

        $this->assertSame(429, $sixth->getStatusCode());
        $this->assertNotEmpty($sixth->headers->get('Retry-After'));
    }

    // --- Requirement 23.6 / 27: blocked IPs ------------------------------

    public function test_blocked_ip_returns_403_for_any_request(): void
    {
        $this->createTenant();

        // Insert the block BEFORE any request so the per-IP cache entry
        // ("not blocked") is never populated.
        BlockedIp::create([
            'ip_address' => '127.0.0.1',
            'reason' => 'manual block during testing',
            'expires_at' => null,
        ]);

        $response = $this->get('http://' . self::TENANT_HOST . '/login');

        $response->assertStatus(403);
    }

    public function test_expired_blocked_ip_does_not_block_request(): void
    {
        $this->createTenant();

        BlockedIp::create([
            'ip_address' => '127.0.0.1',
            'reason' => 'expired temporary block',
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->get('http://' . self::TENANT_HOST . '/login');

        // Request should reach the login form (200 OK), not be blocked.
        $response->assertOk();
    }

    public function test_blocked_ip_logs_security_event_to_system_log(): void
    {
        $this->createTenant();

        BlockedIp::create([
            'ip_address' => '127.0.0.1',
            'reason' => 'audit trail test',
            'expires_at' => null,
        ]);

        $this->get('http://' . self::TENANT_HOST . '/login');

        $this->assertDatabaseHas('system_logs', [
            'level' => 'warning',
            'action' => 'security.blocked_ip.rejected',
            'ip_address' => '127.0.0.1',
        ]);
    }

    // --- Requirement 27.10: failed login logging -------------------------

    public function test_failed_login_creates_warning_system_log_entry(): void
    {
        $tenant = $this->createTenant();
        $this->createUser([
            'email' => 'warga@example.id',
            'role' => 'warga',
            'tenant_id' => $tenant->id,
        ]);

        $this->post('http://' . self::TENANT_HOST . '/login', [
            'email' => 'warga@example.id',
            'password' => 'wrong-password',
        ]);

        $log = SystemLog::where('action', 'auth.login.failed')->first();

        $this->assertNotNull($log, 'Expected a failed-login SystemLog row.');
        $this->assertSame('warning', $log->level);
        $this->assertSame('warga@example.id', $log->context['email'] ?? null);
        $this->assertSame('127.0.0.1', $log->ip_address);
    }

    public function test_failed_super_admin_login_logs_warning(): void
    {
        $this->createUser([
            'email' => 'root@desaetam.id',
            'role' => 'super_admin',
        ]);

        $this->post('http://' . self::PLATFORM_HOST . '/super-admin/login', [
            'email' => 'root@desaetam.id',
            'password' => 'wrong-password',
        ]);

        $this->assertDatabaseHas('system_logs', [
            'level' => 'warning',
            'action' => 'auth.login.failed',
            'ip_address' => '127.0.0.1',
        ]);
    }
}
