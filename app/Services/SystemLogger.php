<?php

namespace App\Services;

use App\Models\SystemLog;
use Illuminate\Support\Carbon;

class SystemLogger
{
    /**
     * Persist a single SystemLog entry.
     *
     * Used by security-critical paths (failed logins, blocked IP rejections,
     * etc.) where we need a structured audit trail per Requirement 27.10.
     *
     * @param  array<string, mixed>  $context
     */
    public static function record(
        string $level,
        string $action,
        string $message,
        array $context = [],
        ?int $tenantId = null,
        ?int $userId = null,
        ?string $ipAddress = null,
    ): SystemLog {
        return SystemLog::create([
            'level' => $level,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'action' => $action,
            'message' => $message,
            'context' => $context,
            'ip_address' => $ipAddress,
            'created_at' => Carbon::now(),
        ]);
    }
}
