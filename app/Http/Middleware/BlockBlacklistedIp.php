<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use App\Services\SystemLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class BlockBlacklistedIp
{
    /**
     * Cache TTL for the active block lookup (60 seconds). Keeps every
     * request from hammering the blocked_ips table while still picking up
     * new blocks within a minute.
     */
    private const CACHE_TTL = 60;

    private const CACHE_PREFIX = 'security:blocked-ip:';

    /**
     * Reject requests from any IP currently listed as active in
     * `blocked_ips`. Per Requirement 23.6 the response is HTTP 403.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) $request->ip();

        if ($ip !== '' && $this->isBlocked($ip)) {
            SystemLogger::record(
                level: 'warning',
                action: 'security.blocked_ip.rejected',
                message: "Permintaan ditolak karena IP {$ip} berada dalam daftar blokir.",
                context: [
                    'ip' => $ip,
                    'path' => $request->path(),
                    'method' => $request->getMethod(),
                ],
                ipAddress: $ip,
            );

            abort(403, 'Akses ditolak. IP Anda telah diblokir oleh administrator.');
        }

        return $next($request);
    }

    private function isBlocked(string $ip): bool
    {
        $cacheKey = self::CACHE_PREFIX . $ip;

        return (bool) Cache::remember(
            $cacheKey,
            self::CACHE_TTL,
            function () use ($ip): bool {
                try {
                    return BlockedIp::active()->where('ip_address', $ip)->exists();
                } catch (Throwable) {
                    // Database unavailable, table missing (fresh install,
                    // pre-migration, or test environment without
                    // RefreshDatabase). Fail open — never block traffic
                    // because of an infrastructure error.
                    return false;
                }
            },
        );
    }
}
