# Dokumentasi Sistem DesaEtam Smart Village Platform

## Ringkasan

DesaEtam adalah platform Smart Village SaaS multi-tenant berbasis **Laravel 12**, **Livewire 3**, dan **Tailwind CSS v4**. Platform ini memungkinkan banyak desa beroperasi dalam satu engine aplikasi dengan tiga layer pengalaman:

1. **Super Admin Console** (`/super-admin`) — mengelola seluruh ekosistem desa
2. **Admin Desa Dashboard** (`/admin`) — mengelola konten dan data per desa
3. **Public Website** (`/`) — website cinematic untuk warga

---

## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 12, PHP 8.2+ |
| Frontend | Livewire 3, Tailwind CSS v4, Alpine.js (bundled Livewire) |
| Database | MySQL 8.0 (single-DB, tenant_id discriminator) |
| Cache | Redis (via Laravel Cache facade) |
| Queue | Laravel Queue (database/redis driver) |
| Build | Vite 7, @tailwindcss/vite |
| Fonts | Google Fonts (Sora + Inter) |
| Icons | Material Symbols Outlined |
| Maps | LeafletJS (planned) |
| Charts | Chart.js (planned) |

---

## Cara Menjalankan

```bash
# 1. Install dependencies
composer install
npm install

# 2. Copy environment
cp .env.example .env
php artisan key:generate

# 3. Jalankan Docker (MySQL + Redis)
docker compose up -d

# 4. Migrasi database
php artisan migrate

# 5. Build assets
npm run build

# 6. Jalankan development server
composer dev
# Atau manual:
# php artisan serve
# npm run dev (di terminal terpisah)
```

### Login Super Admin (setelah seeder)
- URL: `http://localhost/super-admin/login`
- Email: (buat via seeder atau tinker)
- Password: (sesuai seeder)

---

## Struktur Folder Penting

```
app/
├── Contracts/Services/     # Interface untuk semua service
├── DTOs/                   # Value objects (ChatbotResponse, StorageUsage, VerificationResult)
├── Exceptions/             # Custom exceptions (InvalidStatusTransitionException)
├── Http/
│   ├── Controllers/Auth/   # Login controllers (SuperAdmin, AdminDesa, Warga)
│   ├── Controllers/Files/  # SignedFileController
│   ├── Middleware/         # IdentifyTenant, RoleMiddleware, EnsureTenantAccess, etc.
│   └── Requests/           # Form Request validation classes
├── Jobs/                   # SendBroadcastJob, BackupDatabaseJob
├── Livewire/SuperAdmin/    # Livewire components untuk Super Admin Console
├── Models/                 # 19 Eloquent models
├── Observers/              # TenantObserver, TenantDomainObserver, MapMarkerObserver
├── Scopes/                 # TenantScope (global scope)
├── Services/               # 14 domain services
├── Support/                # SignedFileUrl helper
├── Traits/                 # BelongsToTenant trait
└── Validation/             # PhotoUploadRules

resources/views/
├── layouts/super-admin.blade.php   # Layout utama Super Admin
├── components/                      # 8 reusable Blade components
├── livewire/super-admin/           # Views untuk Livewire components
└── auth/                           # Login form views

tests/Feature/
├── Auth/                   # AuthFlowTest
├── Authorization/          # AuthorizationTest
├── Files/                  # SignedFileTest
├── FeatureFlag/            # FeatureFlagTest
├── Middleware/             # IdentifyTenantTest
├── Observers/              # TenantObserverTest
├── Requests/               # FormRequestsTest
├── Security/               # SecurityTest
├── Services/               # 10+ service tests
├── SuperAdmin/             # 7 Livewire component tests
└── Validation/             # PhotoUploadRulesTest
```

---

## Status Implementasi

### ✅ SELESAI (44 tasks)

#### Foundation (Section 1-3)
- [x] Multi-tenant infrastructure (Tenant model, User model, migrations)
- [x] 17 database migrations untuk semua entitas
- [x] 19 Eloquent models dengan relationships, casts, scopes
- [x] BelongsToTenant trait + TenantScope global scope
- [x] IdentifyTenant middleware (cache 1 jam, validasi aktif/expired)
- [x] Tenant cache invalidation via observers
- [x] Role-based authentication (3 login surfaces)
- [x] Authorization middleware + Laravel Gates
- [x] Feature Flag Service + middleware
- [x] Security: bcrypt 12, rate limiting, blocked IPs, failed login logging

#### Core Domain Services (Section 4-5)
- [x] TenantService (findByDomain, branding cache 30 min, statistics)
- [x] NewsService (CRUD, slug generation, publish/unpublish, views)
- [x] MapService (markers, bounds, cache 10 min, category filter)
- [x] ReportService (state machine, photo upload, map marker, transaction)
- [x] BudgetService (summary, programs, progress, year validation)
- [x] UmkmService (WhatsApp link, phone normalization, marketplace)
- [x] ChatbotService (FAQ matching, confidence scoring, normalization)

#### Platform Services (Section 6)
- [x] SubscriptionService (plans, setPlan, extend, expiring detection)
- [x] DomainService (attach, DNS verify, detach)
- [x] BroadcastService (compose, sendNow, schedule, targeting, history)
- [x] StorageMonitor (usage, quotas, breakdown, canUpload)
- [x] SystemLogService (record, query, export CSV, purge)
- [x] BackupService (create, list, restore, schedule daily, prune)

#### Data Validation (Section 7)
- [x] 9 Form Request classes (StoreTenant, StoreUser, StoreReport, etc.)
- [x] File upload validation (5 files, 5MB, jpg/png/webp)
- [x] Signed URL serving (60 min expiry, tenant access check)

#### Super Admin Console UI (Section 9-10)
- [x] Premium layout (dark sidebar, glass navbar, design tokens)
- [x] 8 reusable Blade components (premium-card, stat-card, etc.)
- [x] Route registration + access control (role:super_admin)
- [x] Dashboard (6 stat cards, 30s polling)
- [x] Tenant Management (list, detail, create)
- [x] Domain Management (list, add, verify DNS, detach)
- [x] Subscription Management (list, change plan, extend)
- [x] User Management (list, create, deactivate, password reset)
- [x] Feature Flag Matrix (tenants × features toggle)

### 🔄 IN PROGRESS (6 tasks)
- [ ] 10.2 Dashboard charts and panels (growth chart, system health, broadcasts)
- [ ] 10.6 Analytics page (line charts, top tenants, geographic distribution)
- [ ] 10.9 Storage Monitor page (bar chart, breakdown, warnings)
- [ ] 10.10 Broadcast Composer page (form, history, effectiveness)
- [ ] 10.11 System Logs page (table, filters, export)
- [ ] 10.12 Backup & Security page (backup history, restore, blocked IPs)

### ❌ BELUM DIMULAI (25 tasks)

#### Super Admin (sisa)
- [ ] 11. Checkpoint Super Admin Console verification

#### Admin Desa Dashboard (Section 12)
- [ ] 12.1 Layout Admin Desa (variant sidebar, tenant branding)
- [ ] 12.2 Dashboard Admin Desa (stat cards, recent reports)
- [ ] 12.3 Content management pages (News, Gallery, Map, UMKM, Budget, FAQ, etc.)
- [ ] 12.4 Report management (status transitions, admin notes)
- [ ] 12.5 Route registration dengan tenant middleware

#### Public Website (Section 13)
- [ ] 13.1 Layout public dengan dynamic branding
- [ ] 13.2 Home, News listing, News detail
- [ ] 13.3 Interactive Map (LeafletJS)
- [ ] 13.4 Report submission (photo upload, location picker)
- [ ] 13.5 Budget (APBDes) page
- [ ] 13.6 UMKM Marketplace (WhatsApp link)
- [ ] 13.7 Chatbot widget
- [ ] 13.8 Gallery & Facilities pages

#### Cross-cutting (Section 15-17)
- [ ] 15.1 Caching strategy consolidation
- [ ] 15.2 Pagination defaults
- [ ] 15.3 Notification system (NewReport, StatusChanged, Broadcast)
- [ ] 16.1 Database seeder
- [ ] 16.2 Docker Compose configuration
- [ ] 17. Final integration verification

### ⏭️ OPTIONAL (Property-Based Tests — bisa diskip untuk MVP)
- [ ] 1.6, 2.3, 4.3, 4.5, 4.7, 4.8, 4.10, 4.12, 4.13, 4.15, 4.16, 7.2, 7.3

---

## Service Interfaces & Bindings

Semua service terdaftar di `app/Providers/AppServiceProvider.php`:

| Interface | Implementation |
|-----------|---------------|
| AuthServiceInterface | AuthService |
| FeatureFlagServiceInterface | FeatureFlagService |
| TenantServiceInterface | TenantService |
| NewsServiceInterface | NewsService |
| MapServiceInterface | MapService (singleton) |
| ReportServiceInterface | ReportService |
| BudgetServiceInterface | BudgetService |
| UmkmServiceInterface | UmkmService |
| ChatbotServiceInterface | ChatbotService |
| SubscriptionServiceInterface | SubscriptionService |
| DomainServiceInterface | DomainService |
| BroadcastServiceInterface | BroadcastService |
| SystemLogServiceInterface | SystemLogService |
| BackupServiceInterface | BackupService |
| StorageMonitorInterface | StorageMonitor (singleton) |

---

## Middleware Stack

Terdaftar di `bootstrap/app.php`:

| Alias | Class | Fungsi |
|-------|-------|--------|
| (global) | BlockBlacklistedIp | Reject blocked IPs (prepended) |
| (global) | IdentifyTenant | Resolve tenant dari domain (appended) |
| identify.tenant | IdentifyTenant | Alias untuk route-level |
| block.ip | BlockBlacklistedIp | Alias |
| role | RoleMiddleware | Role checking (role:super_admin) |
| tenant.access | EnsureTenantAccess | Verify user belongs to tenant |
| feature | EnsureFeatureEnabled | Feature flag check |
| storage.quota | EnforceStorageQuota | Block uploads over quota (413) |

---

## Routes Super Admin

Semua di bawah `/super-admin` prefix dengan `role:super_admin` middleware:

| Method | Path | Component/Controller | Name |
|--------|------|---------------------|------|
| GET | /super-admin | Dashboard | super-admin.dashboard |
| GET | /super-admin/tenants | TenantList | super-admin.tenants.index |
| GET | /super-admin/tenants/create | CreateTenant | super-admin.tenants.create |
| GET | /super-admin/tenants/{tenant} | TenantDetail | super-admin.tenants.show |
| GET | /super-admin/subscriptions | SubscriptionList | super-admin.subscriptions |
| GET | /super-admin/domains | DomainManagement | super-admin.domains |
| GET | /super-admin/features | FeatureMatrix | super-admin.features |
| GET | /super-admin/users | UserList | super-admin.users |

---

## Menjalankan Tests

```bash
# Semua tests
php artisan test

# Filter per area
php artisan test --filter=SuperAdmin
php artisan test --filter=Services
php artisan test --filter=Security
php artisan test --filter=FeatureFlag
php artisan test --filter=Authorization

# Specific test class
php artisan test --filter=DashboardTest
php artisan test --filter=TenantManagementTest
```

---

## Prioritas Lanjutan (Rekomendasi)

1. **Selesaikan 6 halaman Super Admin yang in-progress** (10.2, 10.6, 10.9-10.12)
2. **Admin Desa Dashboard** (Section 12) — layout + CRUD pages
3. **Public Website** (Section 13) — frontend cinematic
4. **Database Seeder** (16.1) — untuk demo dan development
5. **Notification System** (15.3) — email notifications
6. **Docker Compose** (16.2) — production-ready setup

---

## Catatan Penting

- **Filament sudah dihapus** (task 9.3) — diganti custom Livewire
- **Semua file upload** disimpan di `storage/app/private/tenants/{id}/` (di luar web root)
- **Signed URLs** digunakan untuk serving file (60 menit expiry)
- **Cache invalidation** otomatis via model observers (Tenant, TenantDomain, MapMarker)
- **Rate limiting** login: 5 attempts/menit per IP
- **Bcrypt cost**: 12 (production default)
- **Session driver**: database (untuk invalidasi sesi user yang di-deactivate)
