<?php

namespace App\Contracts\Services;

use App\Models\Tenant;

interface TenantServiceInterface
{
    /**
     * Resolve a tenant by its primary domain using a case-insensitive match.
     *
     * Used by the public website resolver and Super Admin lookups.
     */
    public function findByDomain(string $domain): ?Tenant;

    /**
     * Resolve a tenant by its slug using an exact match.
     */
    public function findBySlug(string $slug): ?Tenant;

    /**
     * Create a tenant from the given attributes and apply the subscription
     * plan's default feature flags.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Tenant;

    /**
     * Update the given tenant and invalidate its cached branding so that the
     * next read returns fresh values.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Tenant $tenant, array $data): Tenant;

    /**
     * Set the tenant as active and invalidate cached branding/domain entries.
     */
    public function activate(Tenant $tenant): void;

    /**
     * Set the tenant as inactive and invalidate cached branding/domain entries.
     */
    public function deactivate(Tenant $tenant): void;

    /**
     * Return the tenant's branding payload used by the public website to
     * render dynamic colors, logo, hero, and navbar configuration.
     *
     * The payload is cached for 30 minutes per Requirement 26.2.
     *
     * @return array{
     *     logo: ?string,
     *     primary_color: ?string,
     *     secondary_color: ?string,
     *     hero_title: ?string,
     *     hero_video: ?string,
     *     navbar_config: ?array<int, array<string, mixed>>,
     * }
     */
    public function getBranding(Tenant $tenant): array;

    /**
     * Return aggregate usage statistics for the tenant, used by the Super
     * Admin tenant detail page.
     *
     * @return array{
     *     population: int,
     *     total_umkm: int,
     *     total_news: int,
     *     total_reports: int,
     *     storage_used_bytes: int,
     * }
     */
    public function getStatistics(Tenant $tenant): array;
}
