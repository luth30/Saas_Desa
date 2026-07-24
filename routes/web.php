<?php

use App\Http\Controllers\Api\MapMarkerController;
use App\Http\Controllers\Auth\AdminDesaLoginController;
use App\Http\Controllers\Auth\SuperAdminLoginController;
use App\Http\Controllers\Auth\WargaLoginController;
use App\Http\Controllers\Files\SignedFileController;
use App\Livewire\Public\Home as PublicHome;
use App\Livewire\Public\MapPage;
use App\Livewire\Public\NewsDetail;
use App\Livewire\Public\NewsList;
use App\Livewire\Public\ReportPage;
use App\Livewire\AdminDesa\BrandingSettings;
use App\Livewire\AdminDesa\BudgetManagement;
use App\Livewire\AdminDesa\Dashboard as AdminDesaDashboard;
use App\Livewire\AdminDesa\FacilityManagement;
use App\Livewire\AdminDesa\FaqManagement;
use App\Livewire\AdminDesa\GalleryManagement;
use App\Livewire\AdminDesa\MapMarkerManagement;
use App\Livewire\AdminDesa\NewsManagement;
use App\Livewire\AdminDesa\ReportManagement;
use App\Livewire\AdminDesa\UmkmManagement;
use App\Livewire\AdminDesa\VillageStatisticsManagement;
use App\Livewire\Public\UmkmPage;
use App\Livewire\Public\BudgetPage;
use App\Livewire\Public\FacilitiesPage;
use App\Livewire\Public\GalleryPage;
use App\Livewire\SuperAdmin\Analytics;
use App\Livewire\SuperAdmin\BackupSecurity;
use App\Livewire\SuperAdmin\BroadcastComposer;
use App\Livewire\SuperAdmin\CreateTenant;
use App\Livewire\SuperAdmin\Dashboard;
use App\Livewire\SuperAdmin\DomainManagement;
use App\Livewire\SuperAdmin\FeatureMatrix;
use App\Livewire\SuperAdmin\StorageMonitor;
use App\Livewire\SuperAdmin\SubscriptionList;
use App\Livewire\SuperAdmin\SystemLogs;
use App\Livewire\SuperAdmin\TenantDetail;
use App\Livewire\SuperAdmin\TenantList;
use App\Livewire\SuperAdmin\UserList;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Tenant Website
|--------------------------------------------------------------------------
|
| All public-facing routes are served under the identify.tenant middleware
| which resolves the tenant from the request domain and binds it to the
| container. Pages use the `layouts.public` Blade layout with dynamic
| branding (Requirements 11.1–11.4).
*/

Route::middleware('identify.tenant')->group(function () {
    Route::get('/', PublicHome::class)->name('public.home');

    Route::get('/berita', NewsList::class)->name('public.news');
    Route::get('/berita/{slug}', NewsDetail::class)->name('public.news.show');

    Route::get('/peta', MapPage::class)->name('public.map');

    Route::get('/umkm', UmkmPage::class)->name('public.umkm');

    Route::get('/laporan', ReportPage::class)->name('public.laporan');

    Route::get('/galeri', GalleryPage::class)->name('public.gallery');

    Route::get('/fasilitas', FacilitiesPage::class)->name('public.facilities');

    Route::get('/apbdes', BudgetPage::class)->name('public.budget');

    // API endpoint for map markers (JSON) — used by LeafletJS frontend
    Route::get('/api/map-markers', [MapMarkerController::class, 'index'])
        ->name('api.map-markers');
});

/*
|--------------------------------------------------------------------------
| Signed File Serving (Requirements 27.5–27.7)
|--------------------------------------------------------------------------
|
| Files uploaded by the platform (e.g. report photos) live on the private
| `local` disk under `tenants/{tenant_id}/...`, outside the web root. They
| are served exclusively through this signed-URL endpoint, which Laravel's
| `signed` middleware guards: any tampered or expired URL produces a 403
| automatically.
*/
Route::get('/files/{path}', [SignedFileController::class, 'show'])
    ->where('path', '.*')
    ->middleware('signed')
    ->name('files.signed');

/*
|--------------------------------------------------------------------------
| Warga Authentication (per tenant domain)
|--------------------------------------------------------------------------
*/

Route::get('/login', [WargaLoginController::class, 'showLoginForm'])
    ->name('login');
Route::post('/login', [WargaLoginController::class, 'login'])
    ->middleware('throttle:login');
Route::post('/logout', [WargaLoginController::class, 'logout'])
    ->name('warga.logout');

/*
|--------------------------------------------------------------------------
| Admin Desa Authentication (per tenant domain)
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [AdminDesaLoginController::class, 'showLoginForm'])
    ->name('admin.login');
Route::post('/admin/login', [AdminDesaLoginController::class, 'login'])
    ->middleware('throttle:login');
Route::post('/admin/logout', [AdminDesaLoginController::class, 'logout'])
    ->name('admin.logout');

/*
|--------------------------------------------------------------------------
| Admin Desa Dashboard (per tenant domain)
|--------------------------------------------------------------------------
|
| All admin desa URLs sit under the `/admin` prefix. The middleware stack
| ensures: (1) tenant is resolved from the domain, (2) user is
| authenticated, (3) user has the admin_desa role, (4) user belongs to
| the resolved tenant.
|
| Login/logout routes are registered above (outside this group) so they
| remain accessible to unauthenticated users.
*/

Route::prefix('admin')->middleware(['auth', 'role:admin_desa', 'tenant.access'])->group(function () {
    Route::get('/', AdminDesaDashboard::class)
        ->name('admin.dashboard');

    Route::get('/news', NewsManagement::class)
        ->name('admin.news');

    Route::get('/gallery', GalleryManagement::class)
        ->name('admin.gallery');

    Route::get('/map', MapMarkerManagement::class)
        ->name('admin.map');

    Route::get('/reports', ReportManagement::class)
        ->name('admin.reports');

    Route::get('/budget', BudgetManagement::class)
        ->name('admin.budget');

    Route::get('/umkm', UmkmManagement::class)
        ->name('admin.umkm');

    Route::get('/faq', FaqManagement::class)
        ->name('admin.faq');

    Route::get('/branding', BrandingSettings::class)
        ->name('admin.branding');

    Route::get('/statistics', VillageStatisticsManagement::class)
        ->name('admin.statistics');

    Route::get('/facilities', FacilityManagement::class)
        ->name('admin.facilities');
});

/*
|--------------------------------------------------------------------------
| Super Admin Console (platform domain, bypasses tenant resolution)
|--------------------------------------------------------------------------
|
| All super admin URLs sit under the `/super-admin` prefix. Three
| middleware tiers apply (Requirements 12.1, 12.2):
|
|   1. Auth screens (`/super-admin/login`) — no auth required, otherwise
|      a logged-out user could never sign in. Login POST is rate limited.
|   2. Logout (`/super-admin/logout`) — only requires an authenticated
|      session so the user can always tear down their own session.
|   3. Console pages (`/super-admin/*`) — `auth` + `role:super_admin`.
|      Non-super_admin users are redirected to the super admin login page
|      by `RoleMiddleware` so the existence of the console is not leaked.
*/

Route::prefix('super-admin')->group(function () {
    // 1. Public auth screens.
    Route::get('/login', [SuperAdminLoginController::class, 'showLoginForm'])
        ->name('super-admin.login');
    Route::post('/login', [SuperAdminLoginController::class, 'login'])
        ->middleware('throttle:login');

    // 2. Logout — any authenticated session may end itself.
    Route::post('/logout', [SuperAdminLoginController::class, 'logout'])
        ->middleware('auth')
        ->name('super-admin.logout');

    // 3. Authenticated console — locked behind super_admin role.
    //    `RoleMiddleware` covers both auth and role checks: unauthenticated
    //    users are redirected to `/super-admin/login` (not `/login`) so the
    //    console's existence is not leaked.
    Route::middleware('role:super_admin')->group(function () {
        // Super Admin Dashboard (Requirements 13.1, 13.2, 13.8). Renders the
        // 6-card statistics grid as a full-page Livewire component using
        // the shared `layouts.super-admin` shell, with a 30-second
        // wire:poll auto-refresh on the stats section.
        Route::get('/', Dashboard::class)
            ->name('super-admin.dashboard');

        // Tenant Desa management (Requirements 14.1–14.6). The list/create
        // routes use static slugs; the show route uses implicit route-model
        // binding so the Livewire component receives a resolved Tenant via
        // `mount(Tenant $tenant)`.
        Route::get('/tenants', TenantList::class)
            ->name('super-admin.tenants.index');
        Route::get('/tenants/create', CreateTenant::class)
            ->name('super-admin.tenants.create');
        Route::get('/tenants/{tenant}', TenantDetail::class)
            ->name('super-admin.tenants.show');

        // Langganan — tenant subscription management (Requirements 16.1–16.5).
        Route::get('/subscriptions', SubscriptionList::class)
            ->name('super-admin.subscriptions');

        // Manajemen Domain — list, attach, verify, detach tenant domains
        // (Requirements 15.1–15.5).
        Route::get('/domains', DomainManagement::class)
            ->name('super-admin.domains');

        // Manajemen Fitur — feature flag matrix per tenant (Requirements 19.1–19.3).
        Route::get('/features', FeatureMatrix::class)
            ->name('super-admin.features');

        // Manajemen User — paginated cross-tenant user list with role/tenant
        // filters, create/deactivate/reset actions (Requirements 18.1–18.5).
        Route::get('/users', UserList::class)
            ->name('super-admin.users');

        // Monitoring Storage — platform-wide storage metrics, top tenants
        // by usage, and per-tenant category breakdown
        // (Requirements 20.1, 20.4, 20.6).
        Route::get('/storage', StorageMonitor::class)
            ->name('super-admin.storage');

        // Log Sistem — paginated, filterable audit log with CSV export
        // (Requirements 22.1, 22.3, 22.4, 22.6).
        Route::get('/logs', SystemLogs::class)
            ->name('super-admin.logs');

        // Siaran Pengumuman — broadcast composer with history, filters,
        // and "Efektivitas Siaran" panel (Requirements 21.1–21.7).
        Route::get('/broadcasts', BroadcastComposer::class)
            ->name('super-admin.broadcasts');

        // Analytics — platform-wide metrics with Chart.js line charts,
        // period selector, top tenants by activity, geographic distribution.
        Route::get('/analytics', Analytics::class)
            ->name('super-admin.analytics');

        // Backup & Keamanan — backup history, restore with confirmation,
        // failed login attempts, IP blocking, active sessions
        // (Requirements 23.1–23.6).
        Route::get('/backup-security', BackupSecurity::class)
            ->name('super-admin.backup-security');
    });
});
