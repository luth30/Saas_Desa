<?php

namespace App\Providers;

use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\BackupServiceInterface;
use App\Contracts\Services\BroadcastServiceInterface;
use App\Contracts\Services\BudgetServiceInterface;
use App\Contracts\Services\ChatbotServiceInterface;
use App\Contracts\Services\DomainServiceInterface;
use App\Contracts\Services\FeatureFlagServiceInterface;
use App\Contracts\Services\MapServiceInterface;
use App\Contracts\Services\NewsServiceInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\Contracts\Services\StorageMonitorInterface;
use App\Contracts\Services\SubscriptionServiceInterface;
use App\Contracts\Services\SystemLogServiceInterface;
use App\Contracts\Services\TenantServiceInterface;
use App\Contracts\Services\UmkmServiceInterface;
use App\Models\MapMarker;
use App\Models\News;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\Umkm;
use App\Observers\MapMarkerObserver;
use App\Observers\NewsObserver;
use App\Observers\ReportObserver;
use App\Observers\TenantDomainObserver;
use App\Observers\TenantObserver;
use App\Observers\UmkmObserver;
use App\Services\AuthService;
use App\Services\BackupService;
use App\Services\BroadcastService;
use App\Services\BudgetService;
use App\Services\ChatbotService;
use App\Services\DomainService;
use App\Services\FeatureFlagService;
use App\Services\MapService;
use App\Services\NewsService;
use App\Services\ReportService;
use App\Services\StorageMonitor;
use App\Services\SubscriptionService;
use App\Services\SystemLogService;
use App\Services\TenantService;
use App\Services\UmkmService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(FeatureFlagServiceInterface::class, FeatureFlagService::class);
        $this->app->bind(ReportServiceInterface::class, ReportService::class);
        $this->app->bind(ChatbotServiceInterface::class, ChatbotService::class);
        $this->app->bind(UmkmServiceInterface::class, UmkmService::class);
        $this->app->bind(TenantServiceInterface::class, TenantService::class);
        $this->app->bind(BudgetServiceInterface::class, BudgetService::class);
        $this->app->bind(NewsServiceInterface::class, NewsService::class);
        $this->app->bind(SubscriptionServiceInterface::class, SubscriptionService::class);
        $this->app->bind(DomainServiceInterface::class, DomainService::class);
        $this->app->bind(SystemLogServiceInterface::class, SystemLogService::class);
        $this->app->bind(BroadcastServiceInterface::class, BroadcastService::class);
        $this->app->bind(BackupServiceInterface::class, BackupService::class);
        $this->app->singleton(MapServiceInterface::class, MapService::class);
        $this->app->singleton(StorageMonitorInterface::class, StorageMonitor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiters();
        $this->registerModelObservers();
    }

    /**
     * Register Eloquent model observers.
     *
     * Tenant + TenantDomain observers invalidate the tenant resolution cache
     * on changes (Requirement 1.7 / 26.7). MapMarkerObserver invalidates the
     * cached marker collections per Requirement 26.7 + 26.4. News, Report,
     * and Umkm observers invalidate dashboard stats and analytics caches
     * per Requirement 26.3, 26.5, 26.7.
     */
    private function registerModelObservers(): void
    {
        Tenant::observe(TenantObserver::class);
        TenantDomain::observe(TenantDomainObserver::class);
        MapMarker::observe(MapMarkerObserver::class);
        News::observe(NewsObserver::class);
        Report::observe(ReportObserver::class);
        Umkm::observe(UmkmObserver::class);
    }

    /**
     * Configure the platform's named rate limiters.
     *
     * Per Requirement 27.3/27.4 login attempts are throttled to 5 per minute
     * per client IP. When the limit is exceeded the limiter returns HTTP 429
     * with a Retry-After header indicating the seconds remaining.
     */
    private function configureRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by((string) $request->ip())
                ->response(function (Request $request, array $headers) {
                    $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                    return response(
                        "Terlalu banyak percobaan login. Silakan coba lagi dalam {$retryAfter} detik.",
                        429,
                        $headers,
                    );
                });
        });
    }
}
