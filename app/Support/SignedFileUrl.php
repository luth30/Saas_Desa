<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

/**
 * Helper for generating signed URLs that grant temporary access to
 * tenant-scoped files stored on the private (`local`) disk.
 *
 * Files are deliberately stored outside the web root (under
 * `storage/app/private/tenants/{tenant_id}/...`). They are served by
 * `SignedFileController` only when the URL carries a valid HMAC
 * signature and has not yet expired (Requirements 27.6 and 27.7).
 */
class SignedFileUrl
{
    /**
     * Default expiry window for signed URLs, in minutes (Requirement 27.6).
     */
    public const DEFAULT_TTL_MINUTES = 60;

    /**
     * Generate a signed URL granting access to the file at $path on the
     * private disk. The URL expires after $minutes minutes (default 60).
     *
     * The path is passed through as a route parameter; Laravel takes care
     * of URL-encoding it. Path separators (`/`) are preserved because the
     * route definition uses a `where('path', '.*')` constraint.
     */
    public static function for(string $path, int $minutes = self::DEFAULT_TTL_MINUTES): string
    {
        return URL::temporarySignedRoute(
            'files.signed',
            now()->addMinutes($minutes),
            ['path' => $path],
        );
    }
}
