# Design Document: DesaEtam Platform

## Overview

**DesaEtam** adalah platform Smart Village SaaS multi-tenant berbasis Laravel yang memungkinkan banyak desa beroperasi dalam satu engine aplikasi. Setiap desa (tenant) memiliki domain, branding, data, dan konten yang terisolasi satu sama lain, namun berbagi infrastruktur dan codebase yang sama.

Arsitektur menggunakan pendekatan single-database dengan `tenant_id` sebagai discriminator. Berbeda dengan rancangan awal yang menggunakan Filament, **Super Admin Console dibangun sebagai custom Livewire-based UI** untuk dapat mengikuti UI reference DesaEtam yang ada di `.kiro/specs/smart-village-platform/platform/references/` (dark sidebar gradient #050B14→#0A1322, glass panels dengan backdrop-blur, premium cards, emerald accent #10b981, typography Sora untuk headlines dan Inter untuk body). Filament terlalu opinionated dalam styling untuk mengejar tampilan premium tersebut secara konsisten.

Platform terdiri dari tiga UI surface:
1. **Super Admin Console** (`/super-admin`) — custom Livewire, dark sidebar premium, mengelola seluruh ekosistem
2. **Admin Desa Dashboard** (per tenant domain, `/admin`) — custom Livewire, mirroring design language Super Admin Console namun menggunakan tenant primary_color sebagai accent
3. **Public Website** (per tenant domain, `/`) — frontend cinematic dengan dynamic branding per tenant

Fitur platform mencakup: manajemen tenant desa, manajemen domain, sistem langganan, analitik platform, manajemen user, manajemen fitur per tenant (feature flags), monitoring storage, siaran pengumuman global (broadcast), log sistem, backup & keamanan, dashboard real-time, peta interaktif (LeafletJS), chatbot desa, transparansi APBDes, pelaporan warga, marketplace UMKM, dan dynamic branding.

## Architecture

### System Overview

```mermaid
graph TD
    subgraph "Client Layer"
        PW[Public Website<br/>Cinematic Frontend]
        AD[Admin Desa Dashboard<br/>Livewire Custom]
        SA[Super Admin Console<br/>Livewire Custom]
    end

    subgraph "Application Layer"
        MW[Middleware Layer<br/>IdentifyTenant + Auth]
        RC[Route Controllers]
        LC[Livewire Components]
    end

    subgraph "Domain Layer"
        TS[Tenant Service]
        NS[News Service]
        MS[Map Service]
        RS[Report Service]
        US[UMKM Service]
        BS[Budget Service]
        CS[Chatbot Service]
        SS[Statistics Service]
        BC[Broadcast Service]
        FF[Feature Flag Service]
        SM[Storage Monitor]
        SL[System Log Service]
        BK[Backup Service]
    end

    subgraph "Infrastructure Layer"
        DB[(MySQL Database<br/>Single DB + tenant_id)]
        CACHE[(Redis Cache)]
        STORAGE[File Storage<br/>tenant-scoped]
        QUEUE[Queue Worker<br/>Laravel Queue]
    end

    PW --> MW
    AD --> MW
    SA --> MW
    MW --> RC
    MW --> LC
    RC --> TS & NS & MS & RS & US & BS & CS & SS & BC & FF & SM & SL & BK
    LC --> TS & NS & MS & RS & US & BS & CS & SS & BC & FF & SM & SL & BK
    TS & NS & MS & RS & US & BS & CS & SS & BC & FF & SM & SL --> DB
    TS & NS & MS & RS & US & BS & CS & SS & FF & SM --> CACHE
    TS & SM & BK --> STORAGE
    RS & BC & BK --> QUEUE
```

### Multi-Tenant Request Flow

```mermaid
sequenceDiagram
    participant Browser
    participant DNS
    participant Nginx
    participant Middleware as IdentifyTenant
    participant App as Laravel App
    participant DB as MySQL

    Browser->>DNS: desa-sukamaju.smartvillage.id
    DNS->>Nginx: Resolve to server IP
    Nginx->>Middleware: Forward request
    Middleware->>DB: SELECT * FROM tenants WHERE domain = ?
    DB-->>Middleware: Tenant record
    Middleware->>App: Bind tenant to container
    App->>DB: Query with tenant_id scope
    DB-->>App: Tenant-scoped data
    App-->>Browser: Rendered response with tenant branding
```

### Deployment Architecture

```mermaid
graph LR
    subgraph "Docker Compose"
        APP[Laravel App<br/>PHP-FPM]
        NGINX[Nginx<br/>Reverse Proxy]
        MYSQL[MySQL 8.0]
        REDIS[Redis]
        WORKER[Queue Worker]
    end

    NGINX --> APP
    APP --> MYSQL
    APP --> REDIS
    WORKER --> MYSQL
    WORKER --> REDIS
```

## UI Design System

The Super Admin Console and Admin Desa Dashboard share a unified design system derived from the UI references at `.kiro/specs/smart-village-platform/platform/references/`. All Super Admin pages other than the main dashboard MUST follow the same visual standard set by `Dashboard Utama Super Admin/code.html`.

### Design Tokens

```css
/* Colors */
--bg-canvas:        #f8f9ff;
--bg-sidebar-from:  #050B14;
--bg-sidebar-to:    #0A1322;
--accent-primary:   #10b981; /* emerald-500 */
--accent-strong:    #059669; /* emerald-600 */
--accent-soft:      #34d399; /* emerald-400 */
--text-primary:     #0b1c30;
--text-muted:       #64748b; /* slate-500 */
--border-subtle:    rgba(226, 232, 240, 0.8);
--card-shadow:      0 4px 20px -4px rgba(0,0,0,0.02);
--card-shadow-hover:0 12px 30px -8px rgba(0,0,0,0.08);
--glass-bg:         rgba(255,255,255,0.8);
--glass-shadow:     0 4px 30px rgba(0,0,0,0.05);

/* Typography */
font-family-headline: "Sora", sans-serif;
font-family-body:     "Inter", sans-serif;

/* Spacing */
--sidebar-width:     280px;
--container-max:     1600px;
--container-padding: 32px;
--gutter:            24px;
```

### Component Patterns

**Premium Card**: `bg-white rounded-[20px] border border-slate-200/80 shadow-sm hover:-translate-y-1 hover:shadow-[0_12px_30px_-8px_rgba(0,0,0,0.08)] transition-all`

**Glass Panel**: `bg-white/80 backdrop-blur-xl border border-white/40 rounded-[24px] shadow-[0_4px_30px_rgba(0,0,0,0.03)]`

**Sidebar Nav Item (Active)**: `bg-gradient-to-r from-emerald-500/15 to-transparent border-l-[3px] border-emerald-500 text-white` with icon glow `text-shadow: 0 0 10px rgba(16,185,129,0.5)`

**Status Badge (Aktif)**: emerald-50 bg, emerald-700 text, emerald-200 border, with pulsing dot

**Status Badge (Setup/Pending)**: amber-50 bg, amber-700 text

**Status Badge (Critical)**: rose-50 bg, rose-700 text, animate-pulse for urgent states

**Stat Card**: 5-padding premium card with category icon (colored bg + ring), value (Sora 2xl bold), label (xs muted), trend pill (emerald/rose/slate based on direction)

**Primary CTA**: `bg-emerald-600 hover:bg-emerald-500 hover:shadow-emerald-500/30 hover:-translate-y-0.5 text-white rounded-xl px-5 py-2.5 font-semibold shadow-sm`

**Animations**: `fadeSlideUp` 0.6s for content entry, staggered with `delay-100` through `delay-600`; `pulse-glow` for logo accent

### Layout Skeleton

Every Super Admin page follows this structure:

```blade
<x-super-admin-layout>
    <x-slot name="breadcrumb">{{ $title }}</x-slot>
    <x-slot name="subtitle">{{ $subtitle }}</x-slot>

    {{-- Page-specific content rendered inside main canvas --}}
    {{ $slot }}
</x-super-admin-layout>
```

The shared layout (`resources/views/layouts/super-admin.blade.php`) renders the fixed sidebar (sections: MANAGEMENT, PLATFORM, SYSTEM), the floating glass top navbar (breadcrumb, search ⌘K, notifications, "Tambah Desa" CTA, profile), and a `<main>` container with `pt-28 px-8 pb-10 max-w-[1600px] mx-auto space-y-6`. Pages plug their content into the slot — no page may redefine sidebar/topbar.

### Admin Desa Dashboard Variant

Admin Desa pages reuse the same layout and component patterns but:
- Sidebar background uses `from-slate-900 to-slate-800` (slightly lighter than super admin)
- Active nav accent uses tenant `primary_color` (CSS variable) instead of fixed emerald
- "DesaEtam" branding swaps for tenant logo + tenant name

## Components and Interfaces

### Component 1: Tenant Management

**Purpose**: Mengelola lifecycle tenant (desa), termasuk registrasi, konfigurasi branding, domain mapping, dan status aktivasi.

**Interface**:
```php
interface TenantServiceInterface
{
    public function findByDomain(string $domain): ?Tenant;
    public function findBySlug(string $slug): ?Tenant;
    public function create(array $data): Tenant;
    public function update(Tenant $tenant, array $data): Tenant;
    public function activate(Tenant $tenant): void;
    public function deactivate(Tenant $tenant): void;
    public function getBranding(Tenant $tenant): array;
    public function getStatistics(Tenant $tenant): array;
}
```

**Responsibilities**:
- Resolusi tenant berdasarkan domain/subdomain
- Manajemen branding (warna, logo, hero section)
- Aktivasi/deaktivasi tenant
- Statistik penggunaan per tenant

### Component 2: Authentication & Authorization

**Purpose**: Mengelola autentikasi multi-role dan otorisasi berbasis tenant.

**Interface**:
```php
interface AuthServiceInterface
{
    public function authenticate(array $credentials): ?User;
    public function assignRole(User $user, string $role, ?Tenant $tenant = null): void;
    public function hasPermission(User $user, string $permission, ?Tenant $tenant = null): bool;
    public function getTenantUsers(Tenant $tenant): Collection;
    public function isSuperAdmin(User $user): bool;
}
```

**Responsibilities**:
- Login/logout untuk semua role
- Role assignment (super_admin, admin_desa, warga)
- Permission checking berbasis tenant
- Tenant-scoped user management

### Component 3: News & Content Management

**Purpose**: Mengelola berita, artikel, dan konten desa.

**Interface**:
```php
interface NewsServiceInterface
{
    public function getPublished(Tenant $tenant, int $perPage = 10): LengthAwarePaginator;
    public function create(Tenant $tenant, array $data): News;
    public function update(News $news, array $data): News;
    public function publish(News $news): void;
    public function unpublish(News $news): void;
    public function getByCategory(Tenant $tenant, string $category): Collection;
}
```

### Component 4: Interactive Map

**Purpose**: Menyediakan data geospasial untuk peta interaktif LeafletJS.

**Interface**:
```php
interface MapServiceInterface
{
    public function getMarkers(Tenant $tenant, ?string $category = null): Collection;
    public function createMarker(Tenant $tenant, array $data): MapMarker;
    public function updateMarker(MapMarker $marker, array $data): MapMarker;
    public function deleteMarker(MapMarker $marker): void;
    public function getCategories(): array;
    public function getBounds(Tenant $tenant): array;
}
```

### Component 5: Citizen Reports (Pelaporan Warga)

**Purpose**: Sistem pelaporan warga dengan upload foto, lokasi, dan tracking status.

**Interface**:
```php
interface ReportServiceInterface
{
    public function create(Tenant $tenant, User $reporter, array $data): Report;
    public function updateStatus(Report $report, string $status, ?string $note = null): void;
    public function getByTenant(Tenant $tenant, ?string $status = null): LengthAwarePaginator;
    public function getByReporter(User $reporter): Collection;
    public function getStatistics(Tenant $tenant): array;
    public function attachPhoto(Report $report, UploadedFile $file): void;
}
```

### Component 6: Budget Transparency (APBDes)

**Purpose**: Transparansi anggaran desa dengan visualisasi dan progress tracking.

**Interface**:
```php
interface BudgetServiceInterface
{
    public function getCurrentBudget(Tenant $tenant): ?Budget;
    public function getPrograms(Tenant $tenant, int $year): Collection;
    public function updateProgress(BudgetProgram $program, float $percentage): void;
    public function getTimeline(Tenant $tenant, int $year): Collection;
    public function getSummary(Tenant $tenant, int $year): array;
}
```

### Component 7: UMKM Marketplace

**Purpose**: Katalog UMKM desa dengan redirect ke WhatsApp (tanpa payment gateway).

**Interface**:
```php
interface UmkmServiceInterface
{
    public function getByTenant(Tenant $tenant, ?string $category = null): LengthAwarePaginator;
    public function create(Tenant $tenant, array $data): Umkm;
    public function update(Umkm $umkm, array $data): Umkm;
    public function getProducts(Umkm $umkm): Collection;
    public function createProduct(Umkm $umkm, array $data): UmkmProduct;
    public function generateWhatsAppLink(UmkmProduct $product): string;
}
```

### Component 8: Village Chatbot

**Purpose**: Chatbot FAQ-based yang menjawab pertanyaan warga berdasarkan data desa.

**Interface**:
```php
interface ChatbotServiceInterface
{
    public function processMessage(Tenant $tenant, string $message): ChatbotResponse;
    public function getFaqs(Tenant $tenant): Collection;
    public function createFaq(Tenant $tenant, array $data): Faq;
    public function updateFaq(Faq $faq, array $data): Faq;
    public function findAnswer(Tenant $tenant, string $question): ?string;
}
```

### Component 9: Broadcast Service

**Purpose**: Mengirim pengumuman dari Super_Admin ke seluruh tenant atau segmen tenant tertentu.

**Interface**:
```php
interface BroadcastServiceInterface
{
    public function compose(array $data): Broadcast; // status: draft
    public function sendNow(Broadcast $broadcast): void;
    public function schedule(Broadcast $broadcast, Carbon $scheduledAt): void;
    public function targetRecipients(Broadcast $broadcast): Collection; // resolves target -> tenants/users
    public function history(array $filters = []): LengthAwarePaginator;
    public function effectivenessSummary(Carbon $from, Carbon $to): array; // reach, read_rate
}
```

**Responsibilities**:
- Komposisi broadcast (title, target, schedule, content, attachment)
- Resolusi target audience (Semua Desa, Regional, Plan, Specific Tenants)
- Queueing notification jobs untuk delivery
- Tracking riwayat dan efektivitas (reach, read rate)

### Component 10: Feature Flag Service

**Purpose**: Mengaktifkan/menonaktifkan fitur per tenant berdasarkan paket langganan atau override Super_Admin.

**Interface**:
```php
interface FeatureFlagServiceInterface
{
    public function isEnabled(Tenant $tenant, string $feature): bool;
    public function enable(Tenant $tenant, string $feature): void;
    public function disable(Tenant $tenant, string $feature): void;
    public function applyPlanDefaults(Tenant $tenant, string $plan): void;
    public function listFeatures(): array; // catalog of available features
    public function matrix(): Collection; // tenants × features for admin UI
}
```

**Responsibilities**:
- Read/write `features_enabled` JSON column on tenant
- Apply plan-based defaults (free, starter, enterprise)
- Provide matrix view untuk Super Admin UI
- Enforce feature checks via middleware/gate

### Component 11: Storage Monitor

**Purpose**: Melacak penggunaan storage per tenant dan platform-wide, menerapkan kuota berdasarkan plan.

**Interface**:
```php
interface StorageMonitorInterface
{
    public function tenantUsage(Tenant $tenant): StorageUsage; // bytes used, bytes quota, percentage
    public function platformUsage(): array; // total used, allocated, top tenants
    public function quotaForPlan(string $plan): int; // bytes
    public function canUpload(Tenant $tenant, int $bytes): bool;
    public function breakdown(Tenant $tenant): array; // by category: reports, news, gallery, umkm, branding
    public function refreshCache(Tenant $tenant): void;
}
```

**Responsibilities**:
- Sum file sizes under `tenants/{tenant_id}/` recursively
- Cache per-tenant usage for 30 minutes
- Enforce quota thresholds (warn at 80%, block at 100%)
- Provide category breakdown for Super Admin UI

### Component 12: System Log Service

**Purpose**: Mencatat dan menyajikan event sistem untuk audit dan diagnostik.

**Interface**:
```php
interface SystemLogServiceInterface
{
    public function record(string $level, string $action, array $context = []): SystemLog;
    public function query(array $filters = []): LengthAwarePaginator; // level, tenant, user, date range, search
    public function export(array $filters = []): StreamedResponse; // CSV
    public function purgeOlderThan(int $days): int;
}
```

**Responsibilities**:
- Persist log entries dengan level, tenant_id, user_id, action, message, context (JSON)
- Query dengan filter level/tenant/user/date/search
- Export CSV
- Retain 90+ days; allow purging older entries

### Component 13: Backup Service

**Purpose**: Mengelola backup database dan restore.

**Interface**:
```php
interface BackupServiceInterface
{
    public function createBackup(string $type = 'manual'): Backup; // queues job
    public function listBackups(): Collection;
    public function restore(Backup $backup): void; // dangerous
    public function scheduleDaily(): void; // run at 02:00 WIB
    public function pruneOldBackups(int $keepCount = 30): int;
}
```

**Responsibilities**:
- Trigger mysqldump-style backup ke storage
- Persist backup metadata (timestamp, type, size, status)
- Restore dari backup yang dipilih (dengan konfirmasi)
- Daily scheduled backup + retention policy

### Component 14: Subscription Service

**Purpose**: Mengelola paket langganan tenant dan masa berlaku.

**Interface**:
```php
interface SubscriptionServiceInterface
{
    public function plans(): array; // free, starter, enterprise + price + features
    public function setPlan(Tenant $tenant, string $plan): void;
    public function extend(Tenant $tenant, int $days): void;
    public function isExpired(Tenant $tenant): bool;
    public function isExpiringSoon(Tenant $tenant, int $days = 7): bool;
    public function expiringList(int $withinDays = 7): Collection;
}
```

**Responsibilities**:
- Mengubah plan tenant dan apply feature defaults
- Extend `subscription_expires_at`
- Identifikasi expiring/expired untuk UI badges

### Component 15: Domain Service

**Purpose**: Mengelola domain custom per tenant termasuk verifikasi DNS.

**Interface**:
```php
interface DomainServiceInterface
{
    public function attach(Tenant $tenant, string $domain): TenantDomain;
    public function verify(TenantDomain $domain): VerificationResult;
    public function detach(TenantDomain $domain): void;
    public function listAll(): LengthAwarePaginator;
}
```

**Responsibilities**:
- Validasi format domain dan uniqueness
- Live DNS lookup untuk verifikasi A/CNAME records
- Manage SSL status (delegated to reverse proxy / Let's Encrypt)

## Data Models

### Model: Tenant (Extended)

```php
// Migration: tenants table (extends existing)
Schema::table('tenants', function (Blueprint $table) {
    $table->string('phone')->nullable();
    $table->string('email')->nullable();
    $table->string('address')->nullable();
    $table->string('kecamatan')->nullable();
    $table->string('kabupaten')->nullable();
    $table->string('provinsi')->nullable();
    $table->decimal('latitude', 10, 8)->nullable();
    $table->decimal('longitude', 11, 8)->nullable();
    $table->json('navbar_config')->nullable();
    $table->json('features_enabled')->nullable();
    $table->string('subscription_plan')->default('free');
    $table->timestamp('subscription_expires_at')->nullable();
});
```

**Validation Rules**:
- `name`: required, string, max:255
- `slug`: required, unique, alpha_dash, max:100
- `domain`: required, unique, valid domain format
- `primary_color`: valid hex color
- `latitude`: between -90 and 90
- `longitude`: between -180 and 180

### Model: User (Extended)

```php
// Migration: extend users table
Schema::table('users', function (Blueprint $table) {
    $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
    $table->string('role')->default('warga'); // super_admin, admin_desa, warga
    $table->string('phone')->nullable();
    $table->string('avatar')->nullable();
    $table->string('nik')->nullable();
    $table->string('rt')->nullable();
    $table->string('rw')->nullable();
    $table->boolean('is_active')->default(true);
});
```

**Validation Rules**:
- `role`: required, in:super_admin,admin_desa,warga
- `tenant_id`: required for admin_desa and warga, null for super_admin
- `email`: required, unique, valid email
- `nik`: nullable, digits:16, unique per tenant

### Model: News

```php
Schema::create('news', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
    $table->string('title');
    $table->string('slug');
    $table->text('excerpt')->nullable();
    $table->longText('content');
    $table->string('featured_image')->nullable();
    $table->string('category')->default('umum');
    $table->boolean('is_published')->default(false);
    $table->timestamp('published_at')->nullable();
    $table->integer('views_count')->default(0);
    $table->timestamps();

    $table->unique(['tenant_id', 'slug']);
    $table->index(['tenant_id', 'is_published', 'published_at']);
});
```

### Model: MapMarker

```php
Schema::create('map_markers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->text('description')->nullable();
    $table->string('category'); // rt_rw, sekolah, fasilitas, wisata, umkm, laporan
    $table->decimal('latitude', 10, 8);
    $table->decimal('longitude', 11, 8);
    $table->string('icon')->nullable();
    $table->string('color')->nullable();
    $table->json('metadata')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index(['tenant_id', 'category']);
});
```

### Model: Report

```php
Schema::create('reports', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
    $table->string('title');
    $table->text('description');
    $table->string('category'); // infrastruktur, kebersihan, keamanan, lainnya
    $table->string('status')->default('pending'); // pending, in_progress, resolved, rejected
    $table->decimal('latitude', 10, 8)->nullable();
    $table->decimal('longitude', 11, 8)->nullable();
    $table->string('address')->nullable();
    $table->text('admin_note')->nullable();
    $table->timestamp('resolved_at')->nullable();
    $table->timestamps();

    $table->index(['tenant_id', 'status']);
    $table->index(['reporter_id']);
});

Schema::create('report_photos', function (Blueprint $table) {
    $table->id();
    $table->foreignId('report_id')->constrained()->cascadeOnDelete();
    $table->string('path');
    $table->string('filename');
    $table->integer('size');
    $table->timestamps();
});
```

### Model: Budget & BudgetProgram

```php
Schema::create('budgets', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->integer('year');
    $table->decimal('total_income', 15, 2)->default(0);
    $table->decimal('total_expense', 15, 2)->default(0);
    $table->json('income_breakdown')->nullable();
    $table->json('expense_breakdown')->nullable();
    $table->boolean('is_published')->default(false);
    $table->timestamps();

    $table->unique(['tenant_id', 'year']);
});

Schema::create('budget_programs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('budget_id')->constrained()->cascadeOnDelete();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->text('description')->nullable();
    $table->decimal('allocated_amount', 15, 2);
    $table->decimal('spent_amount', 15, 2)->default(0);
    $table->float('progress_percentage')->default(0);
    $table->string('status')->default('planned'); // planned, in_progress, completed
    $table->date('start_date')->nullable();
    $table->date('end_date')->nullable();
    $table->timestamps();

    $table->index(['tenant_id', 'status']);
});
```

### Model: Umkm & UmkmProduct

```php
Schema::create('umkms', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->text('description')->nullable();
    $table->string('owner_name');
    $table->string('phone'); // WhatsApp number
    $table->string('category'); // makanan, kerajinan, jasa, pertanian, lainnya
    $table->string('address')->nullable();
    $table->decimal('latitude', 10, 8)->nullable();
    $table->decimal('longitude', 11, 8)->nullable();
    $table->string('logo')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index(['tenant_id', 'category']);
});

Schema::create('umkm_products', function (Blueprint $table) {
    $table->id();
    $table->foreignId('umkm_id')->constrained()->cascadeOnDelete();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->text('description')->nullable();
    $table->decimal('price', 12, 2);
    $table->string('image')->nullable();
    $table->boolean('is_available')->default(true);
    $table->timestamps();

    $table->index(['tenant_id']);
});
```

### Model: Faq (Chatbot)

```php
Schema::create('faqs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('question');
    $table->text('answer');
    $table->string('category')->default('umum');
    $table->json('keywords')->nullable();
    $table->integer('hit_count')->default(0);
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index(['tenant_id', 'is_active']);
});
```

### Model: Gallery

```php
Schema::create('galleries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('image');
    $table->string('category')->default('umum');
    $table->integer('sort_order')->default(0);
    $table->boolean('is_published')->default(true);
    $table->timestamps();

    $table->index(['tenant_id', 'category']);
});
```

### Model: Facility (Fasilitas Umum)

```php
Schema::create('facilities', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->text('description')->nullable();
    $table->string('type'); // sekolah, puskesmas, masjid, kantor, pasar
    $table->string('address')->nullable();
    $table->decimal('latitude', 10, 8)->nullable();
    $table->decimal('longitude', 11, 8)->nullable();
    $table->string('phone')->nullable();
    $table->json('operating_hours')->nullable();
    $table->string('image')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index(['tenant_id', 'type']);
});
```

### Model: VillageStatistic

```php
Schema::create('village_statistics', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->integer('total_population')->default(0);
    $table->integer('total_families')->default(0);
    $table->integer('total_rt')->default(0);
    $table->integer('total_rw')->default(0);
    $table->integer('total_umkm')->default(0);
    $table->json('population_by_gender')->nullable();
    $table->json('population_by_age')->nullable();
    $table->json('population_by_education')->nullable();
    $table->json('population_by_occupation')->nullable();
    $table->integer('year');
    $table->timestamps();

    $table->unique(['tenant_id', 'year']);
});
```

### Model: Broadcast

```php
Schema::create('broadcasts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
    $table->string('title');
    $table->longText('content');
    $table->string('target_type'); // all, regional, plan, specific
    $table->json('target_filter')->nullable();
    $table->string('status')->default('draft'); // draft, scheduled, sent, failed
    $table->timestamp('scheduled_at')->nullable();
    $table->timestamp('sent_at')->nullable();
    $table->json('attachments')->nullable();
    $table->integer('reach_count')->default(0);
    $table->integer('read_count')->default(0);
    $table->timestamps();

    $table->index(['status', 'scheduled_at']);
});
```

### Model: TenantDomain

```php
Schema::create('tenant_domains', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('domain')->unique();
    $table->boolean('is_primary')->default(false);
    $table->boolean('dns_verified')->default(false);
    $table->boolean('ssl_active')->default(false);
    $table->timestamp('verified_at')->nullable();
    $table->timestamps();

    $table->index(['tenant_id', 'is_primary']);
});
```

### Model: SystemLog

```php
Schema::create('system_logs', function (Blueprint $table) {
    $table->id();
    $table->string('level'); // debug, info, warning, error, critical
    $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->string('action');
    $table->text('message');
    $table->json('context')->nullable();
    $table->string('ip_address', 45)->nullable();
    $table->timestamp('created_at');

    $table->index(['level', 'created_at']);
    $table->index(['tenant_id', 'created_at']);
    $table->index(['user_id', 'created_at']);
    $table->index(['action']);
});
```

### Model: Backup

```php
Schema::create('backups', function (Blueprint $table) {
    $table->id();
    $table->string('type'); // manual, scheduled
    $table->string('path');
    $table->bigInteger('size')->default(0);
    $table->string('status')->default('queued'); // queued, running, completed, failed
    $table->text('error')->nullable();
    $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('completed_at')->nullable();
    $table->timestamps();

    $table->index(['status', 'created_at']);
});
```

### Model: BlockedIp

```php
Schema::create('blocked_ips', function (Blueprint $table) {
    $table->id();
    $table->string('ip_address', 45)->unique();
    $table->string('reason')->nullable();
    $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('expires_at')->nullable(); // null = permanent
    $table->timestamps();

    $table->index(['expires_at']);
});
```

### Model: Tenant - Additional Columns

The `tenants` table needs additional columns for storage tracking:

```php
Schema::table('tenants', function (Blueprint $table) {
    $table->bigInteger('storage_used_bytes')->default(0);
    $table->timestamp('storage_calculated_at')->nullable();
});
```

## Algorithmic Pseudocode

### Tenant Resolution Algorithm

```php
/**
 * Algorithm: Resolve tenant from incoming HTTP request
 *
 * Preconditions:
 * - Request contains valid Host header
 * - Database connection is available
 * - Tenants table exists with domain column indexed
 *
 * Postconditions:
 * - If tenant found and active: tenant bound to container, request proceeds
 * - If tenant not found: 404 response returned
 * - If tenant inactive: 503 response returned
 *
 * Time Complexity: O(1) with indexed domain lookup + cache
 */
class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        // Step 1: Check cache first (O(1) lookup)
        $cacheKey = "tenant:domain:{$host}";
        $tenant = Cache::remember($cacheKey, 3600, function () use ($host) {
            return Tenant::where('domain', $host)->first();
        });

        // Step 2: Validate tenant existence
        if (!$tenant) {
            abort(404, 'Desa tidak ditemukan.');
        }

        // Step 3: Validate tenant is active
        if (!$tenant->is_active) {
            abort(503, 'Website desa sedang tidak aktif.');
        }

        // Step 4: Check subscription validity
        if ($tenant->subscription_expires_at && $tenant->subscription_expires_at->isPast()) {
            abort(503, 'Langganan desa telah berakhir.');
        }

        // Step 5: Bind tenant to service container
        app()->instance('currentTenant', $tenant);

        // Step 6: Share tenant with all views
        View::share('tenant', $tenant);

        return $next($request);
    }
}
```

### Tenant-Scoped Query Algorithm

```php
/**
 * Algorithm: Automatically scope all queries to current tenant
 *
 * Preconditions:
 * - Model uses BelongsToTenant trait
 * - Current tenant is resolved and bound to container
 * - Model has tenant_id column
 *
 * Postconditions:
 * - All SELECT queries include WHERE tenant_id = current_tenant_id
 * - All INSERT operations automatically set tenant_id
 * - Cross-tenant data access is impossible through normal queries
 *
 * Loop Invariants: N/A (event-driven, not loop-based)
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        // Auto-scope all queries to current tenant
        static::addGlobalScope('tenant', function (Builder $builder) {
            $tenant = app('currentTenant');
            if ($tenant) {
                $builder->where('tenant_id', $tenant->id);
            }
        });

        // Auto-assign tenant_id on creation
        static::creating(function (Model $model) {
            $tenant = app('currentTenant');
            if ($tenant && !$model->tenant_id) {
                $model->tenant_id = $tenant->id;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Remove tenant scope for super admin operations
     */
    public function scopeWithoutTenantScope(Builder $builder): Builder
    {
        return $builder->withoutGlobalScope('tenant');
    }
}
```

### Chatbot Message Processing Algorithm

```php
/**
 * Algorithm: Process incoming chatbot message and find best matching answer
 *
 * Preconditions:
 * - message is non-empty string
 * - tenant has at least one active FAQ entry
 * - Keywords are stored as JSON array in faqs table
 *
 * Postconditions:
 * - Returns best matching FAQ answer if confidence >= threshold
 * - Returns fallback message if no match found
 * - hit_count incremented for matched FAQ
 *
 * Time Complexity: O(n * m) where n = number of FAQs, m = avg keywords per FAQ
 */
class ChatbotService implements ChatbotServiceInterface
{
    private const CONFIDENCE_THRESHOLD = 0.3;

    public function processMessage(Tenant $tenant, string $message): ChatbotResponse
    {
        // Step 1: Normalize input message
        $normalizedMessage = $this->normalize($message);
        $messageWords = explode(' ', $normalizedMessage);

        // Step 2: Fetch all active FAQs for tenant
        $faqs = Faq::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        // Step 3: Score each FAQ against the message
        $bestMatch = null;
        $bestScore = 0.0;

        foreach ($faqs as $faq) {
            $score = $this->calculateScore($messageWords, $faq);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $faq;
            }
        }

        // Step 4: Return result based on confidence threshold
        if ($bestMatch && $bestScore >= self::CONFIDENCE_THRESHOLD) {
            $bestMatch->increment('hit_count');

            return new ChatbotResponse(
                answer: $bestMatch->answer,
                confidence: $bestScore,
                faqId: $bestMatch->id
            );
        }

        return new ChatbotResponse(
            answer: 'Maaf, saya belum bisa menjawab pertanyaan tersebut. '
                  . 'Silakan hubungi kantor desa untuk informasi lebih lanjut.',
            confidence: 0.0,
            faqId: null
        );
    }

    private function calculateScore(array $messageWords, Faq $faq): float
    {
        $keywords = $faq->keywords ?? [];
        $questionWords = explode(' ', $this->normalize($faq->question));
        $allKeywords = array_merge($keywords, $questionWords);

        if (empty($allKeywords)) {
            return 0.0;
        }

        $matchCount = 0;
        foreach ($messageWords as $word) {
            foreach ($allKeywords as $keyword) {
                if (str_contains($keyword, $word) || str_contains($word, $keyword)) {
                    $matchCount++;
                    break;
                }
            }
        }

        return $matchCount / max(count($messageWords), count($allKeywords));
    }

    private function normalize(string $text): string
    {
        return strtolower(trim(preg_replace('/[^\w\s]/', '', $text)));
    }
}
```

### Report Lifecycle Algorithm

```php
/**
 * Algorithm: Manage citizen report lifecycle from submission to resolution
 *
 * Preconditions:
 * - Reporter is authenticated and belongs to the tenant
 * - Report data includes title, description, category
 * - Photos are valid image files (jpg, png, webp) under 5MB each
 *
 * Postconditions:
 * - Report created with status 'pending'
 * - Photos stored in tenant-scoped directory
 * - Map marker created if coordinates provided
 * - Admin notified via notification system
 *
 * State Machine: pending -> in_progress -> resolved|rejected
 */
class ReportService implements ReportServiceInterface
{
    private const VALID_TRANSITIONS = [
        'pending' => ['in_progress', 'rejected'],
        'in_progress' => ['resolved', 'rejected'],
        'resolved' => [],
        'rejected' => ['pending'], // Allow reopening
    ];

    public function create(Tenant $tenant, User $reporter, array $data): Report
    {
        return DB::transaction(function () use ($tenant, $reporter, $data) {
            // Step 1: Create report record
            $report = Report::create([
                'tenant_id' => $tenant->id,
                'reporter_id' => $reporter->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'category' => $data['category'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => 'pending',
            ]);

            // Step 2: Handle photo uploads
            if (!empty($data['photos'])) {
                foreach ($data['photos'] as $photo) {
                    $path = $photo->store(
                        "tenants/{$tenant->id}/reports/{$report->id}",
                        'public'
                    );
                    $report->photos()->create([
                        'path' => $path,
                        'filename' => $photo->getClientOriginalName(),
                        'size' => $photo->getSize(),
                    ]);
                }
            }

            // Step 3: Create map marker if coordinates provided
            if ($report->latitude && $report->longitude) {
                MapMarker::create([
                    'tenant_id' => $tenant->id,
                    'name' => $report->title,
                    'description' => $report->description,
                    'category' => 'laporan',
                    'latitude' => $report->latitude,
                    'longitude' => $report->longitude,
                    'metadata' => ['report_id' => $report->id, 'status' => 'pending'],
                ]);
            }

            // Step 4: Notify admin desa
            $admins = User::where('tenant_id', $tenant->id)
                ->where('role', 'admin_desa')
                ->get();
            Notification::send($admins, new NewReportNotification($report));

            return $report;
        });
    }

    public function updateStatus(Report $report, string $status, ?string $note = null): void
    {
        // Validate state transition
        $allowedTransitions = self::VALID_TRANSITIONS[$report->status] ?? [];
        if (!in_array($status, $allowedTransitions)) {
            throw new InvalidStatusTransitionException(
                "Cannot transition from '{$report->status}' to '{$status}'"
            );
        }

        $report->update([
            'status' => $status,
            'admin_note' => $note,
            'resolved_at' => $status === 'resolved' ? now() : $report->resolved_at,
        ]);

        // Notify reporter of status change
        $report->reporter->notify(new ReportStatusChangedNotification($report));
    }
}
```

### Authorization Algorithm

```php
/**
 * Algorithm: Role-based access control with tenant isolation
 *
 * Preconditions:
 * - User is authenticated
 * - User has a valid role assigned
 * - For tenant-scoped operations, current tenant is resolved
 *
 * Postconditions:
 * - Returns true if user has permission for the action
 * - Super admin always has access to all operations
 * - Admin desa only has access within their own tenant
 * - Warga has read-only access + report submission
 */
class AuthorizationService
{
    private const ROLE_PERMISSIONS = [
        'super_admin' => ['*'],
        'admin_desa' => [
            'news.manage', 'gallery.manage', 'reports.manage',
            'budget.manage', 'umkm.manage', 'facilities.manage',
            'map.manage', 'statistics.manage', 'chatbot.manage',
            'branding.manage', 'users.view',
        ],
        'warga' => [
            'news.view', 'gallery.view', 'reports.create', 'reports.view_own',
            'budget.view', 'umkm.view', 'facilities.view',
            'map.view', 'statistics.view', 'chatbot.use',
        ],
    ];

    public function authorize(User $user, string $permission, ?Tenant $tenant = null): bool
    {
        // Super admin bypasses all checks
        if ($user->role === 'super_admin') {
            return true;
        }

        // Tenant isolation: user must belong to the current tenant
        if ($tenant && $user->tenant_id !== $tenant->id) {
            return false;
        }

        // Check role permissions
        $permissions = self::ROLE_PERMISSIONS[$user->role] ?? [];

        return in_array($permission, $permissions) || in_array('*', $permissions);
    }
}
```

## Key Functions with Formal Specifications

### Function: resolveTenant()

```php
public function resolveTenant(string $domain): ?Tenant
```

**Preconditions:**
- `$domain` is a non-empty string representing a valid hostname
- Database connection is available

**Postconditions:**
- Returns `Tenant` instance if domain matches an active tenant
- Returns `null` if no tenant found for the domain
- Result is cached for 1 hour to reduce database queries
- No side effects on database state

### Function: scopeToTenant()

```php
public static function bootBelongsToTenant(): void
```

**Preconditions:**
- Model class uses the `BelongsToTenant` trait
- Model's table has a `tenant_id` column
- Container has `currentTenant` binding (or null for super admin context)

**Postconditions:**
- All queries on this model automatically include `WHERE tenant_id = ?`
- New records automatically receive `tenant_id` from current tenant
- Super admin can bypass scope using `withoutTenantScope()`
- No cross-tenant data leakage possible through standard Eloquent queries

**Loop Invariants:** N/A

### Function: processReport()

```php
public function create(Tenant $tenant, User $reporter, array $data): Report
```

**Preconditions:**
- `$tenant` is a valid, active tenant
- `$reporter` belongs to `$tenant` (reporter.tenant_id === tenant.id)
- `$data['title']` is non-empty string, max 255 chars
- `$data['description']` is non-empty string
- `$data['category']` is one of: infrastruktur, kebersihan, keamanan, lainnya
- `$data['photos']` (if present) contains valid image files < 5MB each

**Postconditions:**
- Report record created with status 'pending'
- All photos stored in `tenants/{tenant_id}/reports/{report_id}/` directory
- If coordinates provided, map marker created with category 'laporan'
- All admin_desa users of the tenant receive notification
- Operation is atomic (all-or-nothing via DB transaction)

**Loop Invariants:**
- For photo upload loop: all previously uploaded photos are persisted and linked to report

### Function: updateReportStatus()

```php
public function updateStatus(Report $report, string $status, ?string $note = null): void
```

**Preconditions:**
- `$report` exists and belongs to current tenant
- `$status` is a valid transition from current status (per state machine)
- Caller has 'reports.manage' permission

**Postconditions:**
- Report status updated to new value
- If status is 'resolved', `resolved_at` timestamp is set
- Reporter receives notification of status change
- InvalidStatusTransitionException thrown if transition is invalid

### Function: generateWhatsAppLink()

```php
public function generateWhatsAppLink(UmkmProduct $product): string
```

**Preconditions:**
- `$product` has a valid associated UMKM with phone number
- Phone number is in valid Indonesian format (08xx or +628xx)

**Postconditions:**
- Returns valid WhatsApp API URL with pre-filled message
- Phone number normalized to international format (628xx)
- Message includes product name and price
- URL is properly encoded

### Function: calculateBudgetSummary()

```php
public function getSummary(Tenant $tenant, int $year): array
```

**Preconditions:**
- `$tenant` is valid and active
- `$year` is a valid 4-digit year
- Budget record exists for tenant+year combination

**Postconditions:**
- Returns array with keys: total_income, total_expense, balance, program_count, completion_rate
- `balance` = total_income - total_expense
- `completion_rate` = average progress_percentage of all programs
- All monetary values are in IDR (Rupiah)
- Returns empty summary if no budget found for the year

## Example Usage

### Tenant Resolution in Middleware

```php
// In routes/web.php
Route::middleware(['identify.tenant'])->group(function () {
    Route::get('/', [PublicController::class, 'home']);
    Route::get('/berita', [NewsController::class, 'index']);
    Route::get('/berita/{slug}', [NewsController::class, 'show']);
    Route::get('/peta', [MapController::class, 'index']);
    Route::get('/apbdes', [BudgetController::class, 'index']);
    Route::get('/umkm', [UmkmController::class, 'index']);
    Route::get('/galeri', [GalleryController::class, 'index']);

    // Authenticated warga routes
    Route::middleware(['auth'])->group(function () {
        Route::get('/laporan', [ReportController::class, 'index']);
        Route::post('/laporan', [ReportController::class, 'store']);
        Route::post('/chatbot', [ChatbotController::class, 'message']);
    });
});

// Super admin routes — custom Livewire console
// Accessible at /super-admin with super_admin role check
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::get('/', \App\Livewire\SuperAdmin\Dashboard::class)->name('dashboard');
        Route::get('/tenants', \App\Livewire\SuperAdmin\TenantList::class)->name('tenants.index');
        Route::get('/tenants/{tenant}', \App\Livewire\SuperAdmin\TenantDetail::class)->name('tenants.show');
        Route::get('/domains', \App\Livewire\SuperAdmin\DomainManagement::class)->name('domains');
        Route::get('/subscriptions', \App\Livewire\SuperAdmin\SubscriptionList::class)->name('subscriptions');
        Route::get('/analytics', \App\Livewire\SuperAdmin\Analytics::class)->name('analytics');
        Route::get('/users', \App\Livewire\SuperAdmin\UserList::class)->name('users');
        Route::get('/features', \App\Livewire\SuperAdmin\FeatureMatrix::class)->name('features');
        Route::get('/storage', \App\Livewire\SuperAdmin\StorageMonitor::class)->name('storage');
        Route::get('/broadcasts', \App\Livewire\SuperAdmin\BroadcastComposer::class)->name('broadcasts');
        Route::get('/logs', \App\Livewire\SuperAdmin\SystemLogs::class)->name('logs');
        Route::get('/security', \App\Livewire\SuperAdmin\BackupSecurity::class)->name('security');
        Route::get('/settings', \App\Livewire\SuperAdmin\Settings::class)->name('settings');
    });
```

### Livewire Component for Admin Dashboard

```php
// app/Livewire/AdminDesa/DashboardStats.php
class DashboardStats extends Component
{
    public function render(): View
    {
        $tenant = app('currentTenant');

        return view('livewire.admin.dashboard-stats', [
            'totalPopulation' => VillageStatistic::where('tenant_id', $tenant->id)
                ->latest('year')->value('total_population') ?? 0,
            'totalUmkm' => Umkm::where('tenant_id', $tenant->id)->count(),
            'pendingReports' => Report::where('tenant_id', $tenant->id)
                ->where('status', 'pending')->count(),
            'totalNews' => News::where('tenant_id', $tenant->id)->count(),
            'recentReports' => Report::where('tenant_id', $tenant->id)
                ->latest()->take(5)->get(),
        ]);
    }
}
```

### Map Data API Endpoint

```php
// app/Http/Controllers/Api/MapController.php
class MapController extends Controller
{
    public function markers(Request $request): JsonResponse
    {
        $tenant = app('currentTenant');
        $category = $request->query('category');

        $markers = MapMarker::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->get()
            ->map(fn (MapMarker $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'description' => $m->description,
                'category' => $m->category,
                'lat' => (float) $m->latitude,
                'lng' => (float) $m->longitude,
                'icon' => $m->icon,
                'color' => $m->color,
                'metadata' => $m->metadata,
            ]);

        return response()->json([
            'markers' => $markers,
            'bounds' => $this->calculateBounds($markers),
        ]);
    }
}
```

### WhatsApp Link Generation

```php
// app/Services/UmkmService.php
class UmkmService implements UmkmServiceInterface
{
    public function generateWhatsAppLink(UmkmProduct $product): string
    {
        $umkm = $product->umkm;
        $phone = $this->normalizePhone($umkm->phone);

        $message = "Halo, saya tertarik dengan produk *{$product->name}* "
                 . "(Rp " . number_format($product->price, 0, ',', '.') . "). "
                 . "Apakah masih tersedia?";

        return "https://wa.me/{$phone}?text=" . urlencode($message);
    }

    private function normalizePhone(string $phone): string
    {
        // Remove non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Convert 08xx to 628xx
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        // Remove leading + if present
        if (str_starts_with($phone, '+')) {
            $phone = substr($phone, 1);
        }

        return $phone;
    }
}
```

### Dynamic Branding in Blade Template

```php
// resources/views/layouts/public.blade.php
<html>
<head>
    <style>
        :root {
            --primary-color: {{ $tenant->primary_color }};
            --secondary-color: {{ $tenant->secondary_color }};
        }
    </style>
</head>
<body>
    <nav class="bg-[var(--primary-color)]">
        @if($tenant->logo)
            <img src="{{ Storage::url($tenant->logo) }}" alt="{{ $tenant->name }}">
        @endif
        <span>{{ $tenant->name }}</span>

        {{-- Dynamic navbar from tenant config --}}
        @foreach($tenant->navbar_config ?? [] as $item)
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
        @endforeach
    </nav>

    {{ $slot }}
</body>
</html>
```

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Tenant Data Isolation

*For any* model that uses the BelongsToTenant trait, and *for any* tenant context, all query results SHALL contain only records where `tenant_id` matches the current tenant's ID, and all newly created records SHALL automatically receive the current tenant's ID.

**Validates: Requirements 2.1, 2.2, 13.4**

### Property 2: Authorization Role Enforcement

*For any* user with role super_admin and *for any* permission and tenant combination, authorization SHALL return true. *For any* user with role admin_desa and *for any* tenant that is not their own, authorization SHALL return false. *For any* user with role warga and *for any* management permission, authorization SHALL return false.

**Validates: Requirements 3.1, 3.2, 3.3, 3.4, 3.5**

### Property 3: Report State Machine Validity

*For any* report in any status and *for any* target status, the transition SHALL succeed if and only if the target is in the set of valid transitions for the current status (pending→in_progress, pending→rejected, in_progress→resolved, in_progress→rejected, rejected→pending). All other transitions SHALL throw InvalidStatusTransitionException.

**Validates: Requirements 7.1, 7.2**

### Property 4: Budget Calculation Consistency

*For any* budget with total_income and total_expense values, the computed balance SHALL equal total_income minus total_expense. *For any* set of budget programs, the completion_rate SHALL equal the arithmetic mean of all programs' progress_percentage values. All progress_percentage values SHALL be in the range [0, 100].

**Validates: Requirements 8.2, 8.3, 8.6**

### Property 5: Phone Number Normalization

*For any* phone number string, the normalization function SHALL remove all non-numeric characters and, if the resulting number starts with "0", replace the leading "0" with "62". The output SHALL contain only numeric digits.

**Validates: Requirements 9.3, 9.4**

### Property 6: WhatsApp Link Generation

*For any* UMKM product with a valid associated UMKM and phone number, the generated WhatsApp link SHALL be a valid URL starting with `https://wa.me/`, contain the normalized phone number, and include the product name and formatted price in the URL-encoded message parameter.

**Validates: Requirements 9.2**

### Property 7: Chatbot Confidence Score Bounds and Threshold

*For any* message and *for any* set of active FAQs, the Chatbot_Engine SHALL produce a confidence score in the range [0.0, 1.0]. When the best score is at or above 0.3, the matched FAQ's answer SHALL be returned. When no score reaches 0.3, the fallback message SHALL be returned.

**Validates: Requirements 10.2, 10.3, 10.4**

### Property 8: Chatbot Text Normalization

*For any* input string, the Chatbot_Engine's normalize function SHALL produce output that is entirely lowercase, contains no leading or trailing whitespace, and contains only alphanumeric characters and spaces.

**Validates: Requirements 10.5**

### Property 9: Map Marker Filtering

*For any* tenant with a mix of active and inactive markers across multiple categories, the Map_Service SHALL return only active markers belonging to the current tenant. When a category filter is applied, all returned markers SHALL match that category.

**Validates: Requirements 5.1, 5.2**

### Property 10: News Listing Correctness

*For any* tenant with a mix of published and unpublished news articles, the public news listing SHALL return only published articles, and they SHALL be ordered by `published_at` in descending order.

**Validates: Requirements 4.3**

### Property 11: Report Creation Invariants

*For any* valid report submission, the created report SHALL have status "pending". If photo attachments are included, they SHALL be stored in paths matching `tenants/{tenant_id}/reports/{report_id}/`. If coordinates are included, a map marker with category "laporan" SHALL be created at those coordinates.

**Validates: Requirements 6.1, 6.2, 6.3**

### Property 12: Input Validation - Coordinate Bounds

*For any* numeric latitude value outside [-90, 90] or longitude value outside [-180, 180], the validation SHALL reject the input. *For any* color string that is not a valid hexadecimal color code, the validation SHALL reject the input.

**Validates: Requirements 11.4, 11.5**

### Property 13: NIK Validation

*For any* NIK string that is not exactly 16 digits, the validation SHALL reject the input. *For any* NIK that already exists within the same tenant, the validation SHALL reject the duplicate.

**Validates: Requirements 14.3**

## Error Handling

### Error Scenario 1: Tenant Not Found

**Condition**: Request arrives with domain that doesn't match any tenant record
**Response**: Return 404 HTTP response with "Desa tidak ditemukan" message
**Recovery**: User is shown a friendly error page suggesting they check the URL

### Error Scenario 2: Inactive Tenant

**Condition**: Tenant exists but `is_active` is false or subscription expired
**Response**: Return 503 HTTP response with maintenance message
**Recovery**: Super admin can reactivate tenant; tenant admin contacts support

### Error Scenario 3: Invalid Report Status Transition

**Condition**: Admin attempts to change report status to an invalid next state
**Response**: Throw `InvalidStatusTransitionException`, show validation error in UI
**Recovery**: UI only shows valid transition buttons based on current status

### Error Scenario 4: File Upload Failure

**Condition**: Photo upload exceeds size limit or is invalid format
**Response**: Laravel validation catches before processing; return 422 with field errors
**Recovery**: User is shown specific error message and can retry with valid file

### Error Scenario 5: Cross-Tenant Access Attempt

**Condition**: User attempts to access resource belonging to different tenant
**Response**: Global scope ensures query returns empty; if direct ID access attempted, return 403
**Recovery**: Log the attempt for security monitoring; user sees "not found" response

### Error Scenario 6: Database Transaction Failure

**Condition**: Any step in report creation fails (photo upload, marker creation, etc.)
**Response**: Entire transaction rolls back; no partial data persisted
**Recovery**: User receives error message and can retry submission

## Testing Strategy

### Unit Testing Approach

**Framework**: PHPUnit 11 (already configured)

**Key Test Cases**:
- `TenantServiceTest`: Tenant CRUD, domain resolution, branding retrieval
- `AuthorizationServiceTest`: Role permissions, tenant isolation, super admin bypass
- `ChatbotServiceTest`: Message matching, scoring algorithm, fallback behavior
- `ReportServiceTest`: Creation, status transitions, notification dispatch
- `BudgetServiceTest`: Calculations, summary generation, program progress
- `UmkmServiceTest`: WhatsApp link generation, phone normalization

**Coverage Goals**: 80%+ for service layer, 100% for authorization logic

### Property-Based Testing Approach

**Property Test Library**: PHPUnit with data providers (or Pest with datasets)

**Key Properties to Test**:
- Tenant isolation: No query in tenant context returns cross-tenant data
- Status machine: Only valid transitions succeed
- Phone normalization: All Indonesian phone formats normalize to 628xx
- Budget math: Income - Expense = Balance for all valid inputs
- Chatbot scoring: Score always in [0, 1] range

### Integration Testing Approach

**Key Integration Tests**:
- Full request lifecycle: HTTP request → tenant resolution → scoped query → response
- Report submission: Form submission → file upload → DB record → notification
- Admin dashboard: Authentication → tenant context → data display
- Map API: Request → tenant scope → GeoJSON response

### Browser Testing (Dusk)

**Key Scenarios**:
- Public website loads with correct tenant branding
- Admin desa can login and manage content
- Warga can submit report with photo and location
- Map displays markers correctly per tenant

## Performance Considerations

### Database Indexing Strategy

```sql
-- Critical indexes for multi-tenant queries
CREATE INDEX idx_tenant_domain ON tenants(domain);
CREATE INDEX idx_users_tenant_role ON users(tenant_id, role);
CREATE INDEX idx_news_tenant_published ON news(tenant_id, is_published, published_at DESC);
CREATE INDEX idx_reports_tenant_status ON reports(tenant_id, status);
CREATE INDEX idx_map_markers_tenant_cat ON map_markers(tenant_id, category);
CREATE INDEX idx_budgets_tenant_year ON budgets(tenant_id, year);
CREATE INDEX idx_umkm_products_tenant ON umkm_products(tenant_id);
```

### Caching Strategy

- **Tenant resolution**: Cache by domain for 1 hour (invalidate on domain change)
- **Branding data**: Cache per tenant for 30 minutes
- **Statistics**: Cache per tenant for 15 minutes (dashboard data)
- **Map markers**: Cache per tenant+category for 10 minutes
- **FAQ data**: Cache per tenant for 1 hour

### Query Optimization

- Use eager loading for relationships (`with()`) to prevent N+1
- Paginate all list endpoints (default 10-20 items)
- Use `select()` to limit columns on large tables
- Use database-level aggregations for statistics (not PHP loops)

## Security Considerations

### Tenant Isolation

- Global query scopes ensure data isolation at ORM level
- File storage uses tenant-prefixed paths (`tenants/{id}/...`)
- Cache keys include tenant_id prefix
- Session data is tenant-scoped

### Authentication & Authorization

- Passwords hashed with bcrypt (Laravel default)
- CSRF protection on all forms
- Rate limiting on login attempts (5 per minute)
- Role-based middleware on all admin routes
- Super admin panel restricted to `/admin` path with additional auth

### Input Validation

- All user input validated via Form Request classes
- File uploads restricted by type and size
- SQL injection prevented via Eloquent parameterized queries
- XSS prevented via Blade's `{{ }}` auto-escaping
- Domain input sanitized to prevent subdomain takeover

### File Upload Security

- Validate MIME type server-side (not just extension)
- Store files outside web root with signed URLs
- Maximum file size: 5MB per image
- Allowed types: jpg, jpeg, png, webp
- Virus scanning recommended for production

## Dependencies

| Package | Version | Purpose |
|---------|---------|---------|
| laravel/framework | ^12.0 | Core framework |
| livewire/livewire | ^3.0 | Reactive UI components (Super Admin Console + Admin Desa Dashboard) |
| laravel/sanctum | ^4.0 | API authentication (if needed) |
| intervention/image | ^3.0 | Image processing & thumbnails |
| spatie/laravel-permission | ^6.0 | Role & permission management (optional) |
| maatwebsite/excel | ^3.1 | Data export (statistics, reports) |

| Frontend | Version | Purpose |
|----------|---------|---------|
| tailwindcss | ^3.4 | Utility-first CSS |
| alpinejs | ^3.0 | Lightweight JS interactions |
| leaflet | ^1.9 | Interactive maps |
| chart.js | ^4.0 | Data visualization (APBDes, statistics) |
| gsap | ^3.12 | Cinematic animations |
| swiper | ^11.0 | Touch-friendly sliders |
