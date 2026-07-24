<?php

namespace App\Services;

use App\Contracts\Services\FeatureFlagServiceInterface;
use App\Contracts\Services\TenantServiceInterface;
use App\Models\News;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\VillageStatistic;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TenantService implements TenantServiceInterface
{
    /**
     * Branding cache TTL in seconds (30 minutes per Requirement 26.2).
     */
    public const BRANDING_CACHE_TTL = 1800;

    /**
     * Branding cache key prefix; final key format is `tenant:{id}:branding`.
     */
    public const BRANDING_CACHE_KEY = 'tenant:%d:branding';

    public function __construct(
        private readonly FeatureFlagServiceInterface $featureFlags,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function findByDomain(string $domain): ?Tenant
    {
        return Tenant::query()
            ->whereRaw('LOWER(domain) = ?', [strtolower($domain)])
            ->first();
    }

    /**
     * {@inheritDoc}
     */
    public function findBySlug(string $slug): ?Tenant
    {
        return Tenant::query()
            ->where('slug', $slug)
            ->first();
    }

    /**
     * {@inheritDoc}
     *
     * Plan defaults are applied via FeatureFlagService::applyPlanDefaults so
     * the tenant's `features_enabled` matches the catalog for the chosen
     * plan. The whole creation runs in a transaction so a failure to apply
     * defaults does not leave a tenant in an inconsistent state.
     */
    public function create(array $data): Tenant
    {
        return DB::transaction(function () use ($data): Tenant {
            $tenant = Tenant::create($data);

            $plan = $tenant->subscription_plan ?: FeatureFlagService::PLAN_FREE;

            $this->featureFlags->applyPlanDefaults($tenant, $plan);

            // Refresh so callers see the persisted features_enabled column.
            return $tenant->refresh();
        });
    }

    /**
     * {@inheritDoc}
     *
     * The TenantObserver invalidates the domain resolution cache; here we
     * additionally invalidate the per-tenant branding cache so the next read
     * recomputes from the persisted record.
     */
    public function update(Tenant $tenant, array $data): Tenant
    {
        $tenant->fill($data)->save();

        $this->forgetBrandingCache($tenant);

        return $tenant;
    }

    /**
     * {@inheritDoc}
     */
    public function activate(Tenant $tenant): void
    {
        $this->setActiveState($tenant, true);
    }

    /**
     * {@inheritDoc}
     */
    public function deactivate(Tenant $tenant): void
    {
        $this->setActiveState($tenant, false);
    }

    /**
     * {@inheritDoc}
     */
    public function getBranding(Tenant $tenant): array
    {
        $key = $this->brandingCacheKey($tenant);

        return Cache::remember($key, self::BRANDING_CACHE_TTL, function () use ($tenant): array {
            // Re-fetch to make sure the cached payload reflects the latest
            // persisted state rather than an in-memory stale instance.
            $fresh = Tenant::find($tenant->id) ?? $tenant;

            return [
                'logo' => $fresh->logo,
                'primary_color' => $fresh->primary_color,
                'secondary_color' => $fresh->secondary_color,
                'hero_title' => $fresh->hero_title,
                'hero_video' => $fresh->hero_video,
                'navbar_config' => $fresh->navbar_config,
            ];
        });
    }

    /**
     * {@inheritDoc}
     *
     * Statistics are computed from the latest VillageStatistic record for
     * population and from live counts on tenant-scoped models. Each model
     * uses BelongsToTenant which would normally filter by the active tenant
     * — but since we operate at the service layer (often without a bound
     * tenant), we explicitly filter by `tenant_id` and bypass the global
     * scope so the results are correct regardless of context.
     */
    public function getStatistics(Tenant $tenant): array
    {
        $latestPopulation = VillageStatistic::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('year')
            ->value('total_population');

        $totalUmkm = Umkm::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->count();

        $totalNews = News::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->count();

        $totalReports = Report::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->count();

        return [
            'population' => (int) ($latestPopulation ?? 0),
            'total_umkm' => $totalUmkm,
            'total_news' => $totalNews,
            'total_reports' => $totalReports,
            'storage_used_bytes' => (int) ($tenant->storage_used_bytes ?? 0),
        ];
    }

    /**
     * Toggle the tenant's `is_active` flag and clear caches that depend on it.
     */
    private function setActiveState(Tenant $tenant, bool $isActive): void
    {
        $tenant->forceFill(['is_active' => $isActive])->save();

        $this->forgetBrandingCache($tenant);
    }

    /**
     * Cache key builder kept in one place so consumers can target it for
     * invalidation in observers/tests.
     */
    private function brandingCacheKey(Tenant $tenant): string
    {
        return sprintf(self::BRANDING_CACHE_KEY, $tenant->id);
    }

    private function forgetBrandingCache(Tenant $tenant): void
    {
        Cache::forget($this->brandingCacheKey($tenant));
    }
}
