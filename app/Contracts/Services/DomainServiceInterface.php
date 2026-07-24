<?php

namespace App\Contracts\Services;

use App\DTOs\VerificationResult;
use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DomainServiceInterface
{
    /**
     * Attach a custom domain to the given tenant.
     *
     * Validates the domain's format and enforces uniqueness across both
     * `tenants.domain` and `tenant_domains.domain` (Requirement 15.2).
     *
     * @throws \InvalidArgumentException When the format is invalid or the
     *                                   domain is already in use.
     */
    public function attach(Tenant $tenant, string $domain): TenantDomain;

    /**
     * Perform a live DNS lookup against the platform's expected A/CNAME
     * records and update the domain's verification state on success.
     *
     * On success, `dns_verified` is set to true and `verified_at` records the
     * verification time (Requirement 15.4). On failure, the record is left
     * unchanged and the returned VerificationResult carries a descriptive
     * error message and the records that were observed (Requirement 15.5).
     */
    public function verify(TenantDomain $domain): VerificationResult;

    /**
     * Remove a custom domain attachment.
     *
     * Cache invalidation for the dropped domain is handled by
     * `TenantDomainObserver::deleted()` (Requirement 26.7).
     */
    public function detach(TenantDomain $domain): void;

    /**
     * Return a paginated list of every tenant_domains record with the parent
     * tenant eager-loaded for the Super Admin domain management page
     * (Requirement 15.1).
     *
     * @return LengthAwarePaginator<int, TenantDomain>
     */
    public function listAll(): LengthAwarePaginator;
}
