<?php

namespace App\Http\Middleware;

use App\Contracts\Services\StorageMonitorInterface;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Block uploads from tenants that have exceeded their storage quota.
 *
 * Implements Requirement 20.5: when a tenant exceeds 100% of its quota the
 * platform must reject new uploads with HTTP 413 (Payload Too Large) and a
 * quota-exceeded message.
 *
 * The middleware is registered under the alias `storage.quota` and is meant
 * to be attached to upload routes only (not applied globally).
 */
class EnforceStorageQuota
{
    public function __construct(
        private readonly StorageMonitorInterface $storageMonitor,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolveTenant();

        if ($tenant instanceof Tenant) {
            $incomingBytes = $this->incomingBytes($request);

            if (! $this->storageMonitor->canUpload($tenant, $incomingBytes)) {
                abort(
                    413,
                    'Kapasitas penyimpanan desa telah penuh. Hapus file yang tidak diperlukan atau tingkatkan paket langganan untuk melanjutkan upload.'
                );
            }
        }

        return $next($request);
    }

    /**
     * Resolve the current tenant from the application container.
     */
    private function resolveTenant(): ?Tenant
    {
        if (! app()->bound('currentTenant')) {
            return null;
        }

        $tenant = app('currentTenant');

        return $tenant instanceof Tenant ? $tenant : null;
    }

    /**
     * Estimate the number of bytes the current request will store.
     *
     * Falls back to the Content-Length header when no file uploads are
     * attached, and to 1 byte as a last resort so the quota check still
     * runs when usage is already at 100%.
     */
    private function incomingBytes(Request $request): int
    {
        $totalFromUploads = 0;
        foreach ($request->allFiles() as $file) {
            if (is_array($file)) {
                foreach ($file as $f) {
                    if ($f && method_exists($f, 'getSize')) {
                        $totalFromUploads += (int) $f->getSize();
                    }
                }
                continue;
            }

            if ($file && method_exists($file, 'getSize')) {
                $totalFromUploads += (int) $file->getSize();
            }
        }

        if ($totalFromUploads > 0) {
            return $totalFromUploads;
        }

        $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
        if ($contentLength > 0) {
            return $contentLength;
        }

        return 1;
    }
}
