# Implementation Plan: DesaEtam Smart Village Platform

## Overview

This plan implements the DesaEtam multi-tenant Smart Village SaaS platform using Laravel 12, Livewire 3, and Tailwind CSS. Tasks are organized by dependency order: foundation first (multi-tenancy, auth, data models), then core features, then UI surfaces (Super Admin Console, Admin Desa Dashboard, Public Website), and finally cross-cutting concerns (caching, security, testing).

## Tasks

- [x] 1. Foundation: Multi-Tenant Infrastructure & Data Models
  - [x] 1.1 Extend Tenant model and migration with additional columns
    - Add columns: phone, email, address, kecamatan, kabupaten, provinsi, latitude, longitude, navbar_config (JSON), features_enabled (JSON), subscription_plan, subscription_expires_at, storage_used_bytes, storage_calculated_at
    - Update Tenant model with fillable, casts (JSON for navbar_config/features_enabled, datetime for subscription_expires_at)
    - _Requirements: 1.1, 1.2, 11.1, 14.1, 16.1, 20.2_

  - [x] 1.2 Extend User model and migration with tenant relationship
    - Add columns: tenant_id (foreign key nullable), role (default 'warga'), phone, avatar, nik, rt, rw, is_active
    - Update User model with fillable, casts, tenant() relationship
    - _Requirements: 2.1, 3.6, 18.3, 25.2_

  - [x] 1.3 Create all remaining database migrations
    - Create migrations for: news, map_markers, reports, report_photos, budgets, budget_programs, umkms, umkm_products, faqs, galleries, facilities, village_statistics, broadcasts, tenant_domains, system_logs, backups, blocked_ips
    - Include all indexes defined in the design document
    - _Requirements: 4.4, 5.7, 6.1, 8.6, 26.8_

  - [x] 1.4 Create Eloquent models for all entities
    - Create models: News, MapMarker, Report, ReportPhoto, Budget, BudgetProgram, Umkm, UmkmProduct, Faq, Gallery, Facility, VillageStatistic, Broadcast, TenantDomain, SystemLog, Backup, BlockedIp
    - Define relationships, fillable, casts, and scopes on each model
    - _Requirements: 4.1, 5.1, 6.1, 8.1, 9.1, 10.1, 21.1, 22.1, 23.1_

  - [x] 1.5 Implement BelongsToTenant trait with global scope
    - Create `app/Traits/BelongsToTenant.php` with automatic tenant_id scoping on queries
    - Auto-assign tenant_id on model creation when tenant context is active
    - Provide `withoutTenantScope()` method for super admin cross-tenant queries
    - Throw exception if creating scoped model without tenant context and without explicit tenant_id
    - Apply trait to all tenant-scoped models
    - _Requirements: 2.1, 2.2, 2.3, 2.4_

  - [ ]* 1.6 Write property test for tenant data isolation (Property 1)
    - **Property 1: Tenant Data Isolation**
    - Verify that for any model using BelongsToTenant, queries only return records matching current tenant_id
    - Verify new records automatically receive current tenant_id
    - **Validates: Requirements 2.1, 2.2**

  - [x] 1.7 Enhance IdentifyTenant middleware with caching and validation
    - Implement Redis cache for tenant resolution (1 hour TTL, key: `tenant:domain:{host}`)
    - Add is_active check returning 503 with maintenance message
    - Add subscription_expires_at check returning 503 with expired message
    - Bypass tenant resolution for super admin routes (/super-admin prefix)
    - Share tenant with all views via View::share
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.8, 26.1_

  - [x] 1.8 Implement tenant cache invalidation on model events
    - Add model observer on Tenant to invalidate domain cache on update/delete
    - Invalidate within 5 seconds of change
    - _Requirements: 1.7, 26.7_

- [x] 2. Authentication & Authorization System
  - [x] 2.1 Implement role-based authentication system
    - Create `app/Services/AuthService.php` implementing AuthServiceInterface
    - Configure Laravel auth guards for multi-role login
    - Create login/logout controllers for all three UI surfaces
    - Implement `isSuperAdmin()`, `assignRole()`, `hasPermission()` methods
    - _Requirements: 3.1, 3.6, 3.7_

  - [x] 2.2 Implement authorization middleware and gates
    - Create `RoleMiddleware` for route-level role checking (role:super_admin, role:admin_desa)
    - Create `EnsureTenantAccess` middleware to verify admin_desa belongs to current tenant
    - Register Laravel Gates for granular permission checks per the ROLE_PERMISSIONS matrix
    - Return 403 for unauthorized access without revealing resource details
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.8_

  - [ ]* 2.3 Write property test for authorization role enforcement (Property 2)
    - **Property 2: Authorization Role Enforcement**
    - Verify super_admin always gets access for any permission/tenant combination
    - Verify admin_desa is denied access to other tenants
    - Verify warga is denied management permissions
    - **Validates: Requirements 3.1, 3.2, 3.3, 3.4, 3.5**

  - [x] 2.4 Implement Feature Flag Service and middleware
    - Create `app/Services/FeatureFlagService.php` implementing FeatureFlagServiceInterface
    - Implement `isEnabled()`, `enable()`, `disable()`, `applyPlanDefaults()`, `matrix()`
    - Create `EnsureFeatureEnabled` middleware returning 403 with plan message
    - Define plan defaults: free=[chatbot], starter=[chatbot, marketplace_umkm, advanced_analytics], enterprise=[all]
    - _Requirements: 19.1, 19.3, 19.4, 19.5, 19.6_

  - [x] 2.5 Implement security measures: rate limiting, CSRF, password hashing
    - Configure bcrypt cost factor 12 for password hashing
    - Implement login rate limiting (5 attempts/minute per IP) returning 429 with retry-after
    - Create BlockedIp middleware to reject requests from blocked IPs with 403
    - Log failed login attempts to SystemLog with level "warning"
    - _Requirements: 27.1, 27.2, 27.3, 27.4, 27.10_

- [x] 3. Checkpoint - Foundation verification
  - Ensure all migrations run successfully, models are properly configured, tenant isolation works, and auth system is functional. Ask the user if questions arise.

- [x] 4. Core Domain Services
  - [x] 4.1 Implement TenantService
    - Create `app/Services/TenantService.php` implementing TenantServiceInterface
    - Implement findByDomain, findBySlug, create, update, activate, deactivate, getBranding, getStatistics
    - Include branding cache (30 min TTL) with invalidation on update
    - _Requirements: 1.1, 1.2, 14.1, 14.5, 26.2_

  - [x] 4.2 Implement NewsService
    - Create `app/Services/NewsService.php` implementing NewsServiceInterface
    - Implement getPublished (paginated, ordered by published_at desc), create, update, publish, unpublish, getByCategory
    - Auto-generate slug from title, enforce unique tenant_id+slug constraint
    - Increment views_count on article view
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7_

  - [ ]* 4.3 Write property test for news listing correctness (Property 10)
    - **Property 10: News Listing Correctness**
    - Verify public listing returns only published articles ordered by published_at descending
    - **Validates: Requirements 4.3**

  - [x] 4.4 Implement MapService
    - Create `app/Services/MapService.php` implementing MapServiceInterface
    - Implement getMarkers (active only, tenant-scoped, optional category filter), createMarker, updateMarker, deleteMarker
    - Implement getBounds (min/max lat/lng calculation)
    - Cache markers per tenant+category for 10 minutes with invalidation
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 5.7, 26.4_

  - [ ]* 4.5 Write property test for map marker filtering (Property 9)
    - **Property 9: Map Marker Filtering**
    - Verify only active markers for current tenant are returned
    - Verify category filter returns only matching markers
    - **Validates: Requirements 5.1, 5.2**

  - [x] 4.6 Implement ReportService with state machine
    - Create `app/Services/ReportService.php` implementing ReportServiceInterface
    - Implement create() with DB transaction: report record, photo uploads, map marker creation, admin notification
    - Implement updateStatus() with state machine validation (pending→in_progress, pending→rejected, in_progress→resolved, in_progress→rejected, rejected→pending)
    - Create InvalidStatusTransitionException
    - Store photos in `tenants/{tenant_id}/reports/{report_id}/` path
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.5, 6.6, 6.7, 7.1, 7.2, 7.3, 7.4, 7.5_

  - [ ]* 4.7 Write property test for report state machine (Property 3)
    - **Property 3: Report State Machine Validity**
    - Verify only valid transitions succeed, all others throw InvalidStatusTransitionException
    - **Validates: Requirements 7.1, 7.2**

  - [ ]* 4.8 Write property test for report creation invariants (Property 11)
    - **Property 11: Report Creation Invariants**
    - Verify created reports always have status "pending"
    - Verify photos stored in correct tenant-scoped path
    - Verify map marker created with category "laporan" when coordinates provided
    - **Validates: Requirements 6.1, 6.2, 6.3**

  - [x] 4.9 Implement BudgetService
    - Create `app/Services/BudgetService.php` implementing BudgetServiceInterface
    - Implement getCurrentBudget, getPrograms, updateProgress, getTimeline, getSummary
    - Calculate balance = total_income - total_expense
    - Calculate completion_rate = average progress_percentage (rounded 2 decimals)
    - Validate year is 4-digit integer between 2000-2100
    - Constrain progress_percentage to [0, 100]
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7, 8.8_

  - [ ]* 4.10 Write property test for budget calculation consistency (Property 4)
    - **Property 4: Budget Calculation Consistency**
    - Verify balance always equals total_income minus total_expense
    - Verify completion_rate equals arithmetic mean of progress_percentage values
    - Verify progress_percentage values are in [0, 100]
    - **Validates: Requirements 8.2, 8.3, 8.6**

  - [x] 4.11 Implement UmkmService with WhatsApp link generation
    - Create `app/Services/UmkmService.php` implementing UmkmServiceInterface
    - Implement getByTenant (active UMKM + available products, paginated), create, update, getProducts, createProduct
    - Implement generateWhatsAppLink with phone normalization (remove non-numeric, replace leading 0 with 62)
    - Reject link generation if phone has fewer than 8 digits
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6_

  - [ ]* 4.12 Write property test for phone normalization (Property 5)
    - **Property 5: Phone Number Normalization**
    - Verify all non-numeric characters are removed
    - Verify leading "0" is replaced with "62"
    - Verify output contains only numeric digits
    - **Validates: Requirements 9.3, 9.4**

  - [ ]* 4.13 Write property test for WhatsApp link generation (Property 6)
    - **Property 6: WhatsApp Link Generation**
    - Verify link starts with `https://wa.me/`, contains normalized phone, includes product name and price
    - **Validates: Requirements 9.2**

  - [x] 4.14 Implement ChatbotService with FAQ matching
    - Create `app/Services/ChatbotService.php` implementing ChatbotServiceInterface
    - Implement processMessage with keyword scoring algorithm
    - Implement normalize() (lowercase, trim, remove non-alphanumeric except spaces)
    - Confidence threshold at 0.3; return fallback message below threshold
    - Increment hit_count on matched FAQ
    - Handle tie-breaking by highest hit_count
    - Handle empty/whitespace-only messages with fallback
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6, 10.7_

  - [ ]* 4.15 Write property test for chatbot confidence bounds (Property 7)
    - **Property 7: Chatbot Confidence Score Bounds and Threshold**
    - Verify confidence score is always in [0.0, 1.0]
    - Verify score >= 0.3 returns FAQ answer, score < 0.3 returns fallback
    - **Validates: Requirements 10.2, 10.3, 10.4**

  - [ ]* 4.16 Write property test for chatbot text normalization (Property 8)
    - **Property 8: Chatbot Text Normalization**
    - Verify output is lowercase, no leading/trailing whitespace, only alphanumeric + spaces
    - **Validates: Requirements 10.5**

- [x] 5. Checkpoint - Core services verification
  - Ensure all core domain services pass their unit tests and property tests. Ask the user if questions arise.

- [x] 6. Platform Services (Super Admin Operations)
  - [x] 6.1 Implement SubscriptionService
    - Create `app/Services/SubscriptionService.php` implementing SubscriptionServiceInterface
    - Implement plans(), setPlan() (with feature flag defaults), extend(), isExpired(), isExpiringSoon(), expiringList()
    - Invalidate tenant cache on plan change
    - _Requirements: 16.1, 16.2, 16.3, 16.4, 16.5_

  - [x] 6.2 Implement DomainService with DNS verification
    - Create `app/Services/DomainService.php` implementing DomainServiceInterface
    - Implement attach() (validate format + uniqueness), verify() (live DNS lookup for A/CNAME), detach(), listAll()
    - Create TenantDomain model events for cache invalidation
    - _Requirements: 15.1, 15.2, 15.3, 15.4, 15.5_

  - [x] 6.3 Implement BroadcastService
    - Create `app/Services/BroadcastService.php` implementing BroadcastServiceInterface
    - Implement compose() (draft), sendNow() (queue job), schedule(), targetRecipients(), history(), effectivenessSummary()
    - Create SendBroadcastJob for queued delivery
    - Support target types: all, regional, plan, specific
    - _Requirements: 21.1, 21.2, 21.3, 21.4, 21.5, 21.6, 21.7_

  - [x] 6.4 Implement StorageMonitor service
    - Create `app/Services/StorageMonitor.php` implementing StorageMonitorInterface
    - Implement tenantUsage() (sum files under tenants/{id}/), platformUsage(), quotaForPlan(), canUpload(), breakdown(), refreshCache()
    - Cache per-tenant usage for 30 minutes
    - Define quotas: free=500MB, starter=5GB, enterprise=50GB
    - Warn at 80%, block uploads at 100% (return 413)
    - _Requirements: 20.1, 20.2, 20.3, 20.4, 20.5, 20.6_

  - [x] 6.5 Implement SystemLogService
    - Create `app/Services/SystemLogService.php` implementing SystemLogServiceInterface
    - Implement record(), query() (with filters: level, tenant, user, date range, search), export() (CSV), purgeOlderThan()
    - Record events: login/logout, tenant CRUD, subscription changes, feature toggles, broadcasts, failed logins, exceptions
    - Retain 90+ days
    - _Requirements: 22.1, 22.2, 22.3, 22.4, 22.5, 22.6_

  - [x] 6.6 Implement BackupService
    - Create `app/Services/BackupService.php` implementing BackupServiceInterface
    - Implement createBackup() (queue mysqldump job), listBackups(), restore() (with confirmation), scheduleDaily(), pruneOldBackups()
    - Create BackupDatabaseJob for queued execution
    - Schedule daily at 02:00 WIB, retain last 30 backups
    - _Requirements: 23.1, 23.2, 23.3, 23.4_

- [x] 7. Data Validation Layer
  - [x] 7.1 Create Form Request classes for all entities
    - Create: StoreTenantRequest, UpdateTenantRequest, StoreUserRequest, StoreNewsRequest, StoreReportRequest, StoreMapMarkerRequest, StoreBudgetRequest, StoreUmkmRequest, StoreFaqRequest
    - Implement all validation rules from Requirements 25 (name, slug, domain, email, role, NIK, photos, coordinates, colors)
    - Return field-level error messages on failure
    - _Requirements: 25.1, 25.2, 25.3, 25.4, 25.5, 25.6_

  - [ ]* 7.2 Write property test for coordinate bounds validation (Property 12)
    - **Property 12: Input Validation - Coordinate Bounds**
    - Verify latitude outside [-90, 90] is rejected
    - Verify longitude outside [-180, 180] is rejected
    - Verify invalid hex color codes are rejected
    - **Validates: Requirements 11.5, 11.6**

  - [ ]* 7.3 Write property test for NIK validation (Property 13)
    - **Property 13: NIK Validation**
    - Verify NIK not exactly 16 digits is rejected
    - Verify duplicate NIK within same tenant is rejected
    - **Validates: Requirements 25.3**

  - [x] 7.4 Implement file upload validation and signed URL serving
    - Create upload validation: file type (jpg, jpeg, png, webp), max 5MB per file, max 5 photos per submission
    - Store files outside web root in tenant-scoped paths
    - Serve via signed URLs with 60-minute expiry
    - Return 403 for expired/invalid signed URLs
    - Validate MIME types server-side
    - _Requirements: 25.4, 27.5, 27.6, 27.7_

- [x] 8. Checkpoint - Services and validation verification
  - Ensure all platform services and validation logic pass tests. Ask the user if questions arise.

- [x] 9. Super Admin Console UI - Layout & Shared Components
  - [x] 9.1 Create Super Admin layout with dark sidebar and glass top navbar
    - Create `resources/views/layouts/super-admin.blade.php` with fixed sidebar (280px, gradient #050B14→#0A1322)
    - Implement three nav sections: MANAGEMENT, PLATFORM, SYSTEM with Material Symbols Outlined icons
    - Create floating glass top navbar with breadcrumb, search (⌘K), notifications, "Tambah Desa" CTA, profile avatar
    - Main content area: pt-28 px-8 pb-10 max-w-[1600px] mx-auto space-y-6, bg #f8f9ff
    - Include Sora + Inter font imports, design tokens as CSS variables
    - _Requirements: 12.1, 12.3, 12.4, 12.5, 12.6, 12.7, 12.8_

  - [x] 9.2 Create reusable Blade/Livewire UI components
    - Create components: premium-card, glass-panel, stat-card, status-badge, primary-button, data-table, modal, form-input
    - Implement design tokens: card shadows, hover transforms, border-radius 20px, emerald accent
    - Create fadeSlideUp animation with staggered delays
    - _Requirements: 12.5, 12.7_

  - [x] 9.3 Implement Super Admin route registration and access control
    - Register all super admin routes under /super-admin prefix with auth + role:super_admin middleware
    - Redirect non-super_admin users to login without revealing console existence
    - Remove Filament panel provider and dependencies (replace with custom Livewire)
    - _Requirements: 12.1, 12.2_

- [x] 10. Super Admin Console - Dashboard & Core Pages
  - [x] 10.1 Implement Super Admin Dashboard Livewire component
    - Create `app/Livewire/SuperAdmin/Dashboard.php` with 6-card statistics grid (Total Desa Aktif, Total Pengguna, Laporan Warga, Total UMKM, Pengunjung/Bulan, Penggunaan Storage)
    - Each stat card: value, trend indicator (% change with arrow), themed icon
    - Storage card: rose/red when >80%, progress bar, pulsing badge
    - Implement 30-second Livewire polling for auto-refresh
    - _Requirements: 13.1, 13.2, 13.8_

  - [x] 10.2 Implement Dashboard charts and panels
    - Create "Pertumbuhan & Traffic" line chart panel with Chart.js (emerald + blue series, period toggle)
    - Create "Kesehatan Sistem" panel (CPU, Memory, I/O with NORMAL/WARNING/CRITICAL badges)
    - Create "Siaran Cepat" panel (textarea + "Kirim Broadcast" button wired to BroadcastService)
    - Create "Tenant Terbaru" table (5 recent tenants with status badges, "Lihat Semua" link)
    - Create "Umpan Aktivitas" feed (last 10 events with relative timestamps)
    - _Requirements: 13.3, 13.4, 13.5, 13.6, 13.7_

  - [x] 10.3 Implement Tenant Management pages (list + detail + create)
    - Create `app/Livewire/SuperAdmin/TenantList.php` with paginated table (15/page), search, status badges
    - Create `app/Livewire/SuperAdmin/TenantDetail.php` with overview cards, activity feed, admin users, tabs (branding, domain, subscription, features)
    - Create tenant creation form with initial admin_desa user setup
    - Implement activate/deactivate with cache invalidation
    - _Requirements: 14.1, 14.2, 14.3, 14.4, 14.5, 14.6_

  - [x] 10.4 Implement Domain Management page
    - Create `app/Livewire/SuperAdmin/DomainManagement.php` with domain list table
    - Implement add domain form with format validation and uniqueness check
    - Implement DNS verification UI (show required records, "Verify DNS" button, live lookup)
    - Display SSL status and verification status badges
    - _Requirements: 15.1, 15.2, 15.3, 15.4, 15.5_

  - [x] 10.5 Implement Subscription Management page
    - Create `app/Livewire/SuperAdmin/SubscriptionList.php` with tenant subscription table
    - Display plan, expiry date, status badges (active/expired/expiring soon with amber/rose colors)
    - Implement extend subscription action with cache invalidation
    - Implement plan change action with feature flag defaults application
    - _Requirements: 16.1, 16.2, 16.3, 16.4, 16.5_

  - [x] 10.6 Implement Analytics page
    - Create `app/Livewire/SuperAdmin/Analytics.php` with platform-wide metrics
    - Line charts: total tenants, users, reports, UMKMs over time with period selector (7d, 30d, 90d, 1y)
    - Top 10 tenants by activity table
    - Geographic distribution bar chart (by provinsi)
    - Cache aggregated metrics for 15 minutes
    - _Requirements: 17.1, 17.2, 17.3, 17.4, 26.5_

  - [x] 10.7 Implement User Management page
    - Create `app/Livewire/SuperAdmin/UserList.php` with paginated user table (all tenants)
    - Columns: avatar, name, email, role, tenant, active status, action menu
    - Implement filters by role and tenant
    - Implement create user, deactivate user (invalidate sessions), password reset trigger
    - _Requirements: 18.1, 18.2, 18.3, 18.4, 18.5_

  - [x] 10.8 Implement Feature Flag Matrix page
    - Create `app/Livewire/SuperAdmin/FeatureMatrix.php` with tenants × features matrix
    - Toggle controls in each cell wired to FeatureFlagService
    - Display feature catalog: chatbot, marketplace_umkm, advanced_analytics, custom_domain, white_label_branding, api_access
    - Invalidate tenant cache on toggle
    - _Requirements: 19.1, 19.2, 19.3_

  - [x] 10.9 Implement Storage Monitor page
    - Create `app/Livewire/SuperAdmin/StorageMonitor.php` with platform-wide metrics
    - Horizontal bar chart of top 20 tenants by storage
    - Per-tenant detail view with category breakdown (reports, news_images, gallery, umkm, branding, other)
    - Warning indicators for tenants exceeding 80% quota
    - _Requirements: 20.1, 20.4, 20.6_

  - [x] 10.10 Implement Broadcast Composer page
    - Create `app/Livewire/SuperAdmin/BroadcastComposer.php` with composition form
    - Fields: title, target (all/regional/plan/specific), schedule mode (now/scheduled/draft), content rich-text, attachment
    - History table with status filter and date range filter
    - "Efektivitas Siaran" panel (total reach, avg read rate)
    - Mobile preview card
    - _Requirements: 21.1, 21.2, 21.3, 21.4, 21.5, 21.6, 21.7_

  - [x] 10.11 Implement System Logs page
    - Create `app/Livewire/SuperAdmin/SystemLogs.php` with paginated log table
    - Columns: timestamp, level, tenant, user, action, message
    - Filters: level, tenant, user, date range, search
    - Detail panel on click (full payload, stack trace)
    - Export CSV action
    - _Requirements: 22.1, 22.3, 22.4, 22.6_

  - [x] 10.12 Implement Backup & Security page
    - Create `app/Livewire/SuperAdmin/BackupSecurity.php`
    - Backup section: history list (timestamp, type, size, status), "Backup Sekarang" button with progress indicator
    - Restore with confirmation dialog (type platform name to confirm)
    - Security section: failed login attempts (last 24h grouped by IP), "Block IP" action, active sessions count
    - _Requirements: 23.1, 23.2, 23.4, 23.5, 23.6_

- [x] 11. Checkpoint - Super Admin Console verification
  - Ensure all Super Admin pages render correctly with consistent UI design system. Ask the user if questions arise.

- [x] 12. Admin Desa Dashboard
  - [x] 12.1 Create Admin Desa layout (variant of Super Admin)
    - Create `resources/views/layouts/admin-desa.blade.php` mirroring super admin layout
    - Sidebar: from-slate-900 to-slate-800 gradient (lighter than super admin)
    - Active nav accent uses tenant primary_color (CSS variable) instead of fixed emerald
    - Replace DesaEtam branding with tenant logo + tenant name
    - Nav sections: Dashboard, Berita, Galeri, Peta, Laporan, APBDes, UMKM, Fasilitas, Chatbot, Pengaturan
    - _Requirements: 24.3_

  - [x] 12.2 Implement Admin Desa Dashboard component
    - Create `app/Livewire/AdminDesa/Dashboard.php` with stat cards: total population, total UMKM, pending reports, total news
    - Display 5 most recent reports (title, category, status, reporter name)
    - All data scoped to current tenant only
    - _Requirements: 24.1, 24.2, 24.4_

  - [x] 12.3 Implement Admin Desa content management pages
    - Create Livewire components for: News CRUD, Gallery CRUD, Map Marker CRUD, Facility CRUD, UMKM CRUD, Budget management, FAQ/Chatbot management, Village Statistics management
    - Create Branding settings page (colors, logo, navbar_config, hero)
    - All pages use admin-desa layout with tenant-scoped data
    - _Requirements: 3.3, 4.1, 4.2, 4.7, 11.1, 11.2, 11.3, 11.4_

  - [x] 12.4 Implement Admin Desa report management
    - Create `app/Livewire/AdminDesa/ReportManagement.php` with report list (filterable by status)
    - Implement status transition buttons (only show valid transitions)
    - Admin note input on status change
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_

  - [x] 12.5 Register Admin Desa routes with tenant middleware
    - Register routes under /admin prefix with auth + role:admin_desa + identify.tenant middleware
    - Ensure EnsureTenantAccess middleware verifies user belongs to current tenant
    - _Requirements: 3.2, 24.4_

- [x] 13. Public Website Frontend
  - [x] 13.1 Create public website layout with dynamic branding
    - Create `resources/views/layouts/public.blade.php` with CSS custom properties (--primary-color, --secondary-color)
    - Dynamic navbar: show logo if set, else tenant name; render navbar_config links or defaults (Beranda, Berita, Peta, Laporan, UMKM, APBDes)
    - Max 10 navbar links, label max 50 chars
    - _Requirements: 11.1, 11.2, 11.3, 11.4_

  - [x] 13.2 Implement public pages: Home, News listing, News detail
    - Home page with hero section (hero_title, hero_video), village stats, recent news
    - News listing: published articles, paginated (10/page), ordered by published_at desc
    - News detail: full article with views_count increment, 404 for unpublished/missing
    - _Requirements: 4.3, 4.5, 4.6_

  - [x] 13.3 Implement public Interactive Map page with LeafletJS
    - Create map page with LeafletJS integration
    - Load markers via API endpoint (JSON), filter by category
    - Display marker popups with name, description, category icon
    - Auto-fit bounds to markers
    - _Requirements: 5.1, 5.2, 5.4, 5.5_

  - [x] 13.4 Implement public Report submission page
    - Create report form: title, description, category dropdown, photo upload (max 5), optional location picker (map click for lat/lng)
    - Authenticated warga only; show login redirect for unauthenticated
    - Display user's own reports with status tracking
    - _Requirements: 6.1, 6.2, 6.7, 3.5_

  - [x] 13.5 Implement public Budget (APBDes) page
    - Display budget summary: total income, expense, balance
    - Program list with progress bars and status
    - Chart.js visualization for income/expense breakdown
    - _Requirements: 8.1, 8.2, 8.3_

  - [x] 13.6 Implement public UMKM Marketplace page
    - Product grid: available products from active UMKMs, filterable by category
    - Product card with image, name, price, WhatsApp button
    - WhatsApp link generation on button click
    - _Requirements: 9.1, 9.2, 9.5, 9.6_

  - [x] 13.7 Implement public Chatbot widget
    - Create floating chatbot widget (bottom-right corner)
    - Message input (1-500 chars), send button
    - Display bot responses with confidence-based matching
    - Authenticated warga only
    - _Requirements: 10.1, 10.2, 10.3, 10.6_

  - [x] 13.8 Implement public Gallery and Facilities pages
    - Gallery: grid of published images with category filter, lightbox view
    - Facilities: list/map view of village facilities by type
    - _Requirements: 5.7_

- [x] 14. Checkpoint - All UI surfaces verification
  - Ensure Super Admin Console, Admin Desa Dashboard, and Public Website all render correctly with proper data scoping and branding. Ask the user if questions arise.

- [x] 15. Performance, Caching & Notifications
  - [x] 15.1 Implement caching strategy across all services
    - Tenant resolution cache: 1 hour by domain
    - Branding cache: 30 minutes per tenant
    - Dashboard stats cache: 15 minutes per tenant
    - Map markers cache: 10 minutes per tenant+category
    - Analytics aggregates cache: 15 minutes
    - Storage usage cache: 30 minutes per tenant
    - Implement cache invalidation on relevant model events
    - _Requirements: 26.1, 26.2, 26.3, 26.4, 26.5, 26.6, 26.7_

  - [x] 15.2 Implement pagination defaults and limits
    - Set default pagination to 20 items per page across all list endpoints
    - Cap maximum page size at 100 items
    - Apply to all paginated Livewire tables and API endpoints
    - _Requirements: 26.9, 26.10_

  - [x] 15.3 Implement notification system
    - Create NewReportNotification (notify admin_desa on new report)
    - Create ReportStatusChangedNotification (notify reporter on status change)
    - Create BroadcastNotification (deliver broadcast to target audience)
    - Wire notifications to appropriate service methods
    - _Requirements: 6.4, 7.4, 21.3_

- [x] 16. Database Seeder & Development Setup
  - [x] 16.1 Create comprehensive database seeder
    - Seed super_admin user, 3-5 sample tenants with varied plans
    - Seed admin_desa and warga users per tenant
    - Seed sample data: news, map markers, reports, budgets, UMKMs, FAQs, galleries, facilities, statistics
    - Seed sample broadcasts and system logs
    - _Requirements: All (development/testing support)_

  - [x] 16.2 Configure Docker Compose for local development
    - Update compose.yaml with MySQL 8.0, Redis, PHP-FPM, Nginx, Queue Worker containers
    - Configure environment variables for multi-tenant development
    - Add volume mounts for storage persistence
    - _Requirements: All (infrastructure)_

- [x] 17. Final Checkpoint - Full integration verification
  - Ensure all tests pass, all services are wired together, all UI surfaces work end-to-end with proper tenant isolation, caching, and security. Ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation at logical boundaries
- Property tests validate universal correctness properties from the design document
- Unit tests validate specific examples and edge cases
- The project already has a basic Tenant model, User model, and IdentifyTenant middleware — tasks build upon these
- Filament is currently installed but will be removed in task 9.3 in favor of custom Livewire components
- All Super Admin pages must follow the same UI standard as the Dashboard Utama reference (dark sidebar, glass panels, emerald accent)
- Admin Desa Dashboard mirrors the design language but uses tenant primary_color as accent

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2"] },
    { "id": 1, "tasks": ["1.3", "1.5"] },
    { "id": 2, "tasks": ["1.4", "1.7"] },
    { "id": 3, "tasks": ["1.6", "1.8", "2.1"] },
    { "id": 4, "tasks": ["2.2", "2.4", "2.5"] },
    { "id": 5, "tasks": ["2.3", "4.1", "4.2"] },
    { "id": 6, "tasks": ["4.3", "4.4", "4.6", "4.9", "4.11", "4.14"] },
    { "id": 7, "tasks": ["4.5", "4.7", "4.8", "4.10", "4.12", "4.15", "4.16"] },
    { "id": 8, "tasks": ["4.13", "6.1", "6.2", "6.3", "6.4", "6.5", "6.6"] },
    { "id": 9, "tasks": ["7.1", "7.4"] },
    { "id": 10, "tasks": ["7.2", "7.3", "9.1", "9.2"] },
    { "id": 11, "tasks": ["9.3", "12.1"] },
    { "id": 12, "tasks": ["10.1", "10.3", "12.2", "12.5"] },
    { "id": 13, "tasks": ["10.2", "10.4", "10.5", "10.7", "10.8", "12.3"] },
    { "id": 14, "tasks": ["10.6", "10.9", "10.10", "10.11", "10.12", "12.4"] },
    { "id": 15, "tasks": ["13.1"] },
    { "id": 16, "tasks": ["13.2", "13.3", "13.4", "13.5", "13.6", "13.7", "13.8"] },
    { "id": 17, "tasks": ["15.1", "15.2", "15.3"] },
    { "id": 18, "tasks": ["16.1", "16.2"] }
  ]
}
```
