# Requirements Document

## Introduction

**DesaEtam** adalah platform Smart Village SaaS multi-tenant berbasis Laravel yang memungkinkan banyak desa beroperasi dalam satu engine aplikasi. Platform ini menyediakan tiga layer pengalaman: (1) Super Admin Console untuk operator platform mengelola seluruh ekosistem desa, (2) Admin Desa Dashboard untuk perangkat desa mengelola konten dan data desa mereka, dan (3) Public Website cinematic untuk warga mengakses informasi dan layanan desa.

Arsitektur menggunakan pendekatan single-database dengan `tenant_id` sebagai discriminator. Super Admin Console dibangun menggunakan custom Livewire components dengan desain premium (dark sidebar gradient, glass panels, emerald accent) sesuai UI reference yang tersedia di `.kiro/specs/smart-village-platform/platform/references/`. Admin Desa Dashboard menggunakan Livewire dengan tema yang lebih ringan, dan public website menggunakan frontend cinematic modern dengan dynamic branding per tenant.

Fitur utama mencakup: manajemen tenant desa, manajemen domain, sistem langganan, analitik platform, manajemen user, manajemen fitur per tenant, monitoring storage, siaran pengumuman global, log sistem, backup & keamanan, dashboard real-time, peta interaktif (LeafletJS), chatbot desa, transparansi APBDes, pelaporan warga, marketplace UMKM, dan dynamic branding.

## Glossary

- **Platform**: Aplikasi DesaEtam SaaS secara keseluruhan
- **Tenant**: Satu desa yang terdaftar dalam platform, memiliki domain, branding, dan data terisolasi
- **Super_Admin**: Pengguna dengan akses penuh ke seluruh platform dan semua tenant melalui Super Admin Console
- **Admin_Desa**: Pengguna yang mengelola satu tenant (desa) tertentu melalui Admin Desa Dashboard
- **Warga**: Pengguna publik yang terdaftar pada satu tenant, memiliki akses terbatas
- **Super_Admin_Console**: UI custom Livewire-based untuk super admin (bukan Filament), dibangun mengikuti UI reference DesaEtam dengan dark sidebar gradient dan glass panels
- **Admin_Desa_Dashboard**: UI Livewire-based untuk admin desa dengan tema yang lebih ringan dan modern
- **Tenant_Resolver**: Middleware yang mengidentifikasi tenant berdasarkan domain request
- **BelongsToTenant_Trait**: Trait Eloquent yang secara otomatis membatasi query ke tenant aktif
- **Report_State_Machine**: Sistem transisi status laporan (pending → in_progress → resolved/rejected)
- **Chatbot_Engine**: Sistem FAQ-based yang mencocokkan pesan warga dengan jawaban tersimpan
- **Budget_Service**: Layanan yang mengelola data APBDes dan kalkulasi anggaran
- **UMKM_Marketplace**: Katalog produk UMKM desa dengan integrasi WhatsApp
- **Map_Service**: Layanan yang menyediakan data geospasial untuk peta interaktif LeafletJS
- **Branding_Config**: Konfigurasi visual per tenant (warna, logo, navbar, hero section)
- **Broadcast_Service**: Layanan pengiriman pengumuman dari Super_Admin ke seluruh tenant atau segmen tenant
- **Feature_Flag_Service**: Layanan untuk mengaktifkan/menonaktifkan fitur per tenant berdasarkan paket langganan
- **Storage_Monitor**: Layanan yang melacak penggunaan storage per tenant dan menampilkan peringatan kapasitas
- **System_Log**: Catatan event sistem (login, perubahan data, error) yang dapat di-query oleh Super_Admin
- **Subscription_Plan**: Paket langganan tenant (free, starter, enterprise) yang menentukan fitur dan kuota

## Requirements

### Requirement 1: Multi-Tenant Resolution

**User Story:** As a visitor, I want to access a village website via its unique domain, so that I see content specific to that village.

#### Acceptance Criteria

1. WHEN an HTTP request arrives, THE Tenant_Resolver SHALL extract the domain from the request Host header and look up the tenant record using an exact, case-insensitive match against the `domain` column
2. WHEN the domain matches an active tenant (`is_active` is true and `subscription_expires_at` is null or in the future), THE Tenant_Resolver SHALL bind the tenant instance to the application container as `currentTenant` and proceed with the request
3. WHEN the domain does not match any tenant record, THE Tenant_Resolver SHALL return a 404 HTTP response with the message "Desa tidak ditemukan"
4. WHEN the domain matches a tenant with `is_active` set to false, THE Tenant_Resolver SHALL return a 503 HTTP response with a message indicating the village website is under maintenance
5. WHEN the domain matches a tenant whose `subscription_expires_at` is in the past, THE Tenant_Resolver SHALL return a 503 HTTP response with a message indicating the subscription has expired
6. WHEN a tenant is resolved successfully, THE Tenant_Resolver SHALL cache the tenant record for 1 hour using the domain as the cache key, and subsequent requests for the same domain within that period SHALL be served from cache without querying the database
7. WHEN a tenant record is updated or deactivated, THE Platform SHALL invalidate the cached entry for that tenant's domain within 5 seconds
8. WHILE a Super_Admin is accessing the Super_Admin_Console at the platform's primary domain, THE Tenant_Resolver SHALL bypass tenant resolution and route directly to the console

### Requirement 2: Tenant Data Isolation

**User Story:** As a platform operator, I want all tenant data to be strictly isolated, so that no village can access another village's data.

#### Acceptance Criteria

1. WHILE a tenant context is active, THE BelongsToTenant_Trait SHALL append a `WHERE tenant_id = ?` clause to all SELECT, UPDATE, and DELETE queries on scoped models
2. WHEN a new record is created on a scoped model and a tenant context is active, THE BelongsToTenant_Trait SHALL automatically set the `tenant_id` to the current tenant's ID
3. IF a record creation is attempted on a scoped model without an active tenant context and without an explicitly provided `tenant_id`, THEN THE BelongsToTenant_Trait SHALL prevent the operation and raise an exception
4. THE BelongsToTenant_Trait SHALL provide a `withoutTenantScope()` method that removes the tenant global scope from the query, allowing cross-tenant data access for Super_Admin operations
5. THE Platform SHALL store tenant-specific files in a path prefixed with `tenants/{tenant_id}/`
6. THE Platform SHALL prefix all cache keys with `tenant:{tenant_id}:` to prevent cross-tenant cache collisions

### Requirement 3: Role-Based Authorization

**User Story:** As a platform operator, I want role-based access control, so that each user type can only perform actions appropriate to their role.

#### Acceptance Criteria

1. WHEN a Super_Admin requests any action on any tenant, THE Platform SHALL grant access unconditionally
2. WHEN an Admin_Desa requests an action on a tenant other than their own, THE Platform SHALL deny access and return an HTTP 403 response
3. WHEN an Admin_Desa requests a permitted action on their own tenant, THE Platform SHALL grant access, where permitted actions are: managing news, gallery, reports, budget, UMKM, facilities, map markers, statistics, chatbot FAQs, branding, and viewing tenant users
4. WHEN a Warga requests a management action (create, update, or delete) on any resource other than reports, THE Platform SHALL deny access and return an HTTP 403 response
5. WHEN a Warga requests to view published content (news, gallery, budget, UMKM, facilities, map, statistics) or submit a report or use the chatbot, THE Platform SHALL grant access
6. THE Platform SHALL support exactly three roles: super_admin, admin_desa, and warga
7. IF an unauthenticated user requests a protected action, THEN THE Platform SHALL deny access and redirect to the login page
8. WHEN the Platform denies access to an authenticated user, THE Platform SHALL return an HTTP 403 response without revealing details about the requested resource

### Requirement 4: News & Content Management

**User Story:** As an Admin_Desa, I want to manage news articles for my village, so that residents can stay informed about village activities.

#### Acceptance Criteria

1. WHEN an Admin_Desa creates a news article with a title and content, THE Platform SHALL store it with the current tenant's ID, author ID, a slug auto-generated from the title, and status `is_published = false`
2. WHEN an Admin_Desa publishes a news article, THE Platform SHALL set `is_published` to true and record the `published_at` timestamp
3. WHEN a visitor requests the news listing, THE Platform SHALL return only published articles for the current tenant, ordered by `published_at` descending, paginated with a default of 10 items per page
4. THE Platform SHALL enforce a unique constraint on the combination of `tenant_id` and `slug` for news articles
5. WHEN a visitor views a published news article belonging to the current tenant, THE Platform SHALL increment the `views_count` for that article
6. IF a visitor requests a news article that does not exist or is not published for the current tenant, THEN THE Platform SHALL return a 404 HTTP response
7. WHEN an Admin_Desa unpublishes a news article, THE Platform SHALL set `is_published` to false and clear the `published_at` timestamp

### Requirement 5: Interactive Map

**User Story:** As a visitor, I want to view an interactive map of the village, so that I can find locations of facilities, UMKM, and reported issues.

#### Acceptance Criteria

1. WHEN a visitor requests map markers, THE Map_Service SHALL return only markers with `is_active` set to true belonging to the current tenant
2. WHEN a visitor filters markers by a valid category, THE Map_Service SHALL return only active markers matching the specified category for the current tenant
3. IF a visitor filters markers by a category not in the supported list, THEN THE Map_Service SHALL return an empty collection with no error
4. WHEN map markers are returned, THE Map_Service SHALL include id, name, description, category, latitude, longitude, icon, color, and metadata for each marker
5. WHEN map markers are returned containing at least one marker, THE Map_Service SHALL calculate and include the geographic bounds as the minimum latitude, maximum latitude, minimum longitude, and maximum longitude across all returned markers
6. WHEN no active markers exist for the current tenant and requested category, THE Map_Service SHALL return an empty collection and null geographic bounds
7. THE Platform SHALL support marker categories: rt_rw, sekolah, fasilitas, wisata, umkm, and laporan

### Requirement 6: Citizen Reports (Pelaporan Warga)

**User Story:** As a Warga, I want to submit reports about village issues, so that the village administration can address them.

#### Acceptance Criteria

1. WHEN a Warga submits a report with title, description, and category, THE Platform SHALL create a report record with status "pending", associating it with the reporter's user ID and the current tenant ID
2. WHEN a report includes photo attachments, THE Platform SHALL accept a maximum of 5 photos per report and store each photo in `tenants/{tenant_id}/reports/{report_id}/` with its original filename and file size recorded
3. WHEN a report includes latitude and longitude coordinates, THE Platform SHALL create a map marker with category "laporan" at those coordinates, linking the marker to the report via metadata containing the report ID and status "pending"
4. WHEN a report is created successfully, THE Platform SHALL send a notification to all Admin_Desa users of the tenant indicating the report title, category, and reporter name
5. WHEN a report is created, THE Platform SHALL execute the record creation, photo storage, and map marker creation within a single database transaction
6. IF any step in report creation fails, THEN THE Platform SHALL roll back the entire transaction, remove any stored photo files, and return an error response indicating the report was not created
7. WHEN a report is created successfully, THE Platform SHALL return the created report record including its generated ID and status to the submitting Warga

### Requirement 7: Report Status Management

**User Story:** As an Admin_Desa, I want to manage report statuses, so that citizens can track the progress of their reports.

#### Acceptance Criteria

1. THE Report_State_Machine SHALL allow only these transitions: pending→in_progress, pending→rejected, in_progress→resolved, in_progress→rejected, rejected→pending
2. IF an Admin_Desa attempts a status transition not listed in criterion 1, THEN THE Report_State_Machine SHALL reject the operation, preserve the report's current status unchanged, and return an error indicating the transition from the current status to the requested status is not allowed
3. WHEN a report status changes to "resolved", THE Platform SHALL set the `resolved_at` timestamp to the current time, overwriting any previously stored value
4. WHEN a report status changes, THE Platform SHALL send a notification to the reporter that includes the report title and the new status
5. WHEN an Admin_Desa transitions a report status and provides an admin note, THE Platform SHALL store the note on the report record, replacing any previous admin note

### Requirement 8: Budget Transparency (APBDes)

**User Story:** As a visitor, I want to view the village budget information, so that I can understand how village funds are allocated and spent.

#### Acceptance Criteria

1. WHEN a visitor requests the budget summary for a given year, THE Budget_Service SHALL return total_income, total_expense, balance, program_count, and completion_rate
2. THE Budget_Service SHALL calculate balance as total_income minus total_expense
3. THE Budget_Service SHALL calculate completion_rate as the average progress_percentage of all programs for that year, rounded to 2 decimal places
4. IF no programs exist for the requested tenant and year, THEN THE Budget_Service SHALL return a completion_rate of 0
5. WHEN no budget record exists for the requested tenant and year, THE Budget_Service SHALL return a summary with total_income as 0, total_expense as 0, balance as 0, program_count as 0, and completion_rate as 0
6. THE Platform SHALL enforce a unique constraint on the combination of `tenant_id` and `year` for budget records
7. THE Platform SHALL constrain `progress_percentage` values to the range 0 to 100
8. IF the requested year is not a valid 4-digit integer between 2000 and 2100, THEN THE Budget_Service SHALL reject the request with a validation error indicating an invalid year

### Requirement 9: UMKM Marketplace

**User Story:** As a visitor, I want to browse village UMKM products, so that I can discover and purchase local goods via WhatsApp.

#### Acceptance Criteria

1. WHEN a visitor browses UMKM products, THE Platform SHALL return only products that have `is_available` set to true, from UMKMs that have `is_active` set to true, belonging to the current tenant, ordered by creation date descending
2. WHEN a visitor requests a WhatsApp link for a product, THE UMKM_Marketplace SHALL generate a valid `https://wa.me/{normalized_phone}?text={url_encoded_message}` URL where the message contains the product name and price
3. WHEN generating a WhatsApp link, THE UMKM_Marketplace SHALL normalize phone numbers by first removing all non-numeric characters, then replacing a leading "0" with "62", and leaving numbers already starting with "62" unchanged
4. IF the UMKM's phone number is empty or contains fewer than 8 digits after removing non-numeric characters, THEN THE UMKM_Marketplace SHALL not generate a WhatsApp link for that product
5. THE Platform SHALL support UMKM categories: makanan, kerajinan, jasa, pertanian, and lainnya
6. WHEN a visitor filters UMKM products by category, THE Platform SHALL return only products from UMKMs matching the specified category

### Requirement 10: Village Chatbot

**User Story:** As a Warga, I want to ask questions to a village chatbot, so that I can get quick answers about village services and information.

#### Acceptance Criteria

1. WHEN a Warga sends a message of 1 to 500 characters, THE Chatbot_Engine SHALL score all active FAQs for the tenant by matching message words against FAQ keywords and question words
2. WHEN the best matching FAQ has a confidence score at or above the threshold (0.3), THE Chatbot_Engine SHALL return that FAQ's answer and increment its hit_count by 1
3. WHEN no FAQ matches with confidence at or above the threshold, or the tenant has no active FAQs, THE Chatbot_Engine SHALL return a fallback message directing the user to contact the village office
4. THE Chatbot_Engine SHALL produce confidence scores in the range 0.0 to 1.0
5. WHEN processing a message, THE Chatbot_Engine SHALL normalize input by converting to lowercase, trimming whitespace, and removing non-alphanumeric characters except spaces
6. IF a Warga sends an empty message or a message containing only whitespace, THEN THE Chatbot_Engine SHALL return the fallback message without performing FAQ matching
7. IF two or more FAQs share the same highest confidence score at or above the threshold, THEN THE Chatbot_Engine SHALL return the FAQ with the highest hit_count among the tied results

### Requirement 11: Dynamic Branding

**User Story:** As an Admin_Desa, I want to customize the visual appearance of my village website, so that it reflects the village's identity.

#### Acceptance Criteria

1. WHEN a tenant's public website is rendered, THE Platform SHALL apply the tenant's primary_color as CSS custom property `--primary-color` and secondary_color as CSS custom property `--secondary-color` on the root element
2. IF a tenant has a non-null logo value, THEN THE Platform SHALL display the logo image in the navigation bar; IF the logo value is null, THEN THE Platform SHALL display the tenant name as text in the navigation bar instead
3. IF a tenant has a non-null navbar_config, THEN THE Platform SHALL render navigation links in the order specified by the navbar_config JSON array, where each entry contains a `label` (string, max 50 characters) and a `url` (valid relative or absolute URL), up to a maximum of 10 links
4. IF a tenant has no navbar_config defined (null), THEN THE Platform SHALL render a default navigation bar containing links to: Beranda, Berita, Peta, Laporan, UMKM, and APBDes
5. THE Platform SHALL validate that primary_color and secondary_color are valid 7-character hexadecimal color codes matching the pattern `#` followed by exactly 6 hexadecimal digits (0-9, A-F, a-f)
6. IF primary_color or secondary_color fails validation, THEN THE Platform SHALL reject the input and return an error message indicating the color must be a valid hex color code
7. THE Platform SHALL validate that latitude is between -90 and 90, and longitude is between -180 and 180

### Requirement 12: Super Admin Console UI Standard

**User Story:** As a Super_Admin, I want a centralized, premium-styled console with consistent UI across all pages, so that I can manage the entire platform efficiently and the experience feels cohesive.

#### Acceptance Criteria

1. THE Platform SHALL provide a custom Livewire-based Super_Admin_Console accessible at the path `/super-admin`, separate from the public website and Admin_Desa_Dashboard
2. WHEN a non-Super_Admin user attempts to access `/super-admin`, THE Platform SHALL redirect the user to the login page without revealing the existence of the console
3. THE Super_Admin_Console SHALL render a fixed left sidebar with width 280px containing the DesaEtam logo with emerald accent on "Etam", and three navigation sections: MANAGEMENT (Tenant Desa, Manajemen Domain, Langganan), PLATFORM (Analitik, Manajemen User, Manajemen Fitur, Monitoring Storage), and SYSTEM (Siaran Pengumuman, Log Sistem, Backup & Keamanan, Pengaturan)
4. THE Super_Admin_Console SHALL apply a dark sidebar gradient (linear-gradient from #050B14 to #0A1322) with emerald-500 (#10b981) accent color for active navigation items and hover states
5. THE Super_Admin_Console SHALL apply a light content area background (#f8f9ff) using premium card styling (white background, 20px border radius, subtle shadow, hover lift transform) and glass panels (backdrop-blur, semi-transparent white background) for major content sections
6. THE Super_Admin_Console SHALL render a fixed top navbar with breadcrumb display, search input with ⌘K shortcut hint, notifications bell, "Tambah Desa" primary CTA button, and user profile avatar
7. WHEN any page within the Super_Admin_Console is rendered, THE page SHALL extend a shared layout that enforces consistent sidebar, top navbar, color tokens, typography (Sora for headlines, Inter for body), and component styling so that all pages other than the main dashboard follow the same standard as the "Dashboard Utama Super Admin" reference
8. THE Super_Admin_Console SHALL use Material Symbols Outlined icons throughout for consistency

### Requirement 13: Super Admin Dashboard

**User Story:** As a Super_Admin, I want a real-time overview dashboard, so that I can monitor the health and activity of the entire platform at a glance.

#### Acceptance Criteria

1. WHEN a Super_Admin opens the dashboard, THE Platform SHALL display a 6-card statistics grid showing: Total Desa Aktif, Total Pengguna, Laporan Warga, Total UMKM, Pengunjung/Bulan, and Penggunaan Storage, each with current value, trend indicator (percent change with up/down arrow), and themed icon
2. WHEN the storage usage exceeds 80% of allocated capacity, THE Platform SHALL render the storage card with rose/red color, a progress bar showing capacity percentage, and a pulsing capacity badge
3. WHEN a Super_Admin opens the dashboard, THE Platform SHALL display a "Pertumbuhan & Traffic" line chart panel with two series (Pertumbuhan Desa in emerald, Traffic Pengunjung in blue) and a period toggle (Minggu, Bulan, Tahun)
4. WHEN a Super_Admin opens the dashboard, THE Platform SHALL display a "Kesehatan Sistem" panel showing CPU, Memory (RAM), and I/O Network usage with a NORMAL/WARNING/CRITICAL status badge based on thresholds
5. WHEN a Super_Admin opens the dashboard, THE Platform SHALL display a "Siaran Cepat" panel with a textarea for typing an announcement and a "Kirim Broadcast" button that submits to Broadcast_Service
6. WHEN a Super_Admin opens the dashboard, THE Platform SHALL display a "Tenant Terbaru" table showing the 5 most recently registered tenants with name, region, domain, status badge, and an action menu, plus a "Lihat Semua" link to the full tenant list
7. WHEN a Super_Admin opens the dashboard, THE Platform SHALL display an "Umpan Aktivitas" feed showing the last 10 platform events (new tenant registrations, storage warnings, system updates) ordered by timestamp descending with relative time labels
8. THE dashboard SHALL refresh statistics and activity feed automatically every 30 seconds via Livewire polling without requiring full page reload

### Requirement 14: Tenant Management (Super Admin)

**User Story:** As a Super_Admin, I want to manage all tenants from a single console, so that I can onboard, configure, and maintain village accounts across the platform.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Tenant Desa", THE Platform SHALL display a paginated table of all tenants with columns: name with avatar/initial, domain, region (kabupaten/provinsi), subscription plan, active status badge, and an action menu, paginated at 15 records per page
2. WHEN a Super_Admin clicks "Tambah Desa", THE Platform SHALL open a form to create a new tenant with fields: name, slug, domain, primary_color, secondary_color, kabupaten, provinsi, subscription_plan, and admin_desa user (email, name) for the initial admin
3. IF a Super_Admin attempts to create or update a tenant with a domain or slug that already exists, THEN THE Platform SHALL reject the operation and display a validation error indicating the duplicate field
4. WHEN a Super_Admin opens a tenant detail page, THE Platform SHALL display: tenant overview cards (population, UMKM count, report count, news count, storage usage), recent activity feed for that tenant, list of admin_desa users, and tabs for editing branding, domain, subscription, and feature flags
5. WHEN a Super_Admin clicks "Activate" or "Deactivate" on a tenant, THE Platform SHALL toggle the `is_active` field and invalidate the tenant's domain cache within 5 seconds
6. WHEN a Super_Admin searches in the tenant list using the top navbar search, THE Platform SHALL filter tenants by name, slug, or domain with case-insensitive partial match

### Requirement 15: Domain Management (Super Admin)

**User Story:** As a Super_Admin, I want to manage tenant domains, so that I can configure custom domains and DNS settings per tenant.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Manajemen Domain", THE Platform SHALL display a list of all tenant domains with columns: domain, tenant name, SSL status, DNS verification status, and an action menu
2. WHEN a Super_Admin adds a custom domain to a tenant, THE Platform SHALL validate the domain format and check for uniqueness across all tenants
3. WHEN a Super_Admin verifies a domain, THE Platform SHALL display required DNS records (A or CNAME) and a "Verify DNS" button that performs a live DNS lookup
4. WHEN a domain DNS verification succeeds, THE Platform SHALL mark the domain as verified and display a green status badge
5. IF a domain DNS verification fails, THEN THE Platform SHALL display a clear error message indicating which DNS record is missing or incorrect

### Requirement 16: Subscription Management (Super Admin)

**User Story:** As a Super_Admin, I want to manage tenant subscriptions, so that I can control feature access and billing per tenant.

#### Acceptance Criteria

1. THE Platform SHALL support exactly three subscription plans: free, starter, and enterprise
2. WHEN a Super_Admin opens "Langganan", THE Platform SHALL display a list of all tenant subscriptions with columns: tenant name, plan, expiry date, status (active/expired/expiring soon), and an action menu
3. WHEN a Super_Admin extends a tenant's subscription, THE Platform SHALL update the `subscription_expires_at` timestamp and clear the tenant cache
4. WHEN a tenant's subscription is within 7 days of expiring, THE Platform SHALL display the tenant's row with an amber "Expiring Soon" badge
5. WHEN a tenant's `subscription_expires_at` is in the past, THE Platform SHALL display the tenant's row with a rose "Expired" badge and the public website SHALL return a 503 response per Requirement 1.5

### Requirement 17: Platform Analytics (Super Admin)

**User Story:** As a Super_Admin, I want to view platform-wide analytics, so that I can understand growth trends and platform health.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Analitik", THE Platform SHALL display platform-wide metrics: total tenants over time, total users over time, total reports over time, and total UMKMs over time, each as a line chart with selectable period (7d, 30d, 90d, 1y)
2. WHEN a Super_Admin views analytics, THE Platform SHALL display top 10 tenants by activity (visitor count, report count, UMKM count) in the selected period
3. WHEN a Super_Admin views analytics, THE Platform SHALL display geographic distribution of tenants by provinsi as a horizontal bar chart
4. THE analytics page SHALL cache aggregated metrics for 15 minutes to reduce database load

### Requirement 18: User Management (Super Admin)

**User Story:** As a Super_Admin, I want to manage all users across all tenants, so that I can support tenant administrators and resolve account issues.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Manajemen User", THE Platform SHALL display a paginated list of all users across all tenants with columns: avatar, name, email, role, tenant (or "Platform" for super_admin), active status, and an action menu
2. WHEN a Super_Admin filters users by role or tenant, THE Platform SHALL apply the filter using a query parameter and refresh the table
3. WHEN a Super_Admin creates a new user, THE Platform SHALL allow specifying role (super_admin, admin_desa, warga) and tenant (required for admin_desa and warga, null for super_admin)
4. WHEN a Super_Admin deactivates a user, THE Platform SHALL set `is_active` to false and immediately invalidate any active sessions for that user
5. WHEN a Super_Admin triggers a password reset for a user, THE Platform SHALL send a password reset email to that user's email address

### Requirement 19: Feature Flag Management (Super Admin)

**User Story:** As a Super_Admin, I want to enable or disable specific features per tenant, so that I can control feature rollout and tier-based access.

#### Acceptance Criteria

1. THE Platform SHALL support feature flags for: chatbot, marketplace_umkm, advanced_analytics, custom_domain, white_label_branding, and api_access
2. WHEN a Super_Admin opens "Manajemen Fitur", THE Platform SHALL display a matrix of tenants (rows) × features (columns) with toggle controls in each cell
3. WHEN a Super_Admin toggles a feature for a tenant, THE Feature_Flag_Service SHALL update the `features_enabled` JSON column on the tenant record and invalidate the tenant cache
4. WHEN code checks if a feature is enabled for a tenant via `Tenant::hasFeature(string $feature)`, THE Feature_Flag_Service SHALL return true only if the feature key is present and set to true in the `features_enabled` JSON
5. THE Platform SHALL apply default feature flags based on subscription_plan: free has [chatbot]; starter has [chatbot, marketplace_umkm, advanced_analytics]; enterprise has all features
6. IF a Warga or Admin_Desa attempts to use a feature that is disabled for their tenant, THEN THE Platform SHALL return an HTTP 403 response with message "Fitur ini tidak tersedia pada paket langganan desa Anda"

### Requirement 20: Storage Monitoring (Super Admin)

**User Story:** As a Super_Admin, I want to monitor storage usage per tenant and platform-wide, so that I can prevent capacity issues and identify abuse.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Monitoring Storage", THE Platform SHALL display platform-wide storage metrics: total used, total allocated, percentage used, and a horizontal bar chart of top 20 tenants by storage consumption
2. THE Storage_Monitor SHALL calculate per-tenant storage usage by summing the file sizes of all files under `tenants/{tenant_id}/` and cache the result for 30 minutes
3. THE Platform SHALL apply per-tenant storage quotas based on subscription_plan: free = 500MB, starter = 5GB, enterprise = 50GB
4. WHEN a tenant exceeds 80% of its quota, THE Storage_Monitor SHALL display a warning indicator on the tenant row and on the platform dashboard storage card
5. IF a tenant exceeds 100% of its quota, THEN THE Platform SHALL prevent new file uploads from that tenant and return an HTTP 413 response with a quota-exceeded message
6. WHEN a Super_Admin selects a tenant in the storage monitor, THE Platform SHALL display a breakdown of that tenant's storage by category (reports, news_images, gallery, umkm, branding, other)

### Requirement 21: Broadcast Announcements (Super Admin)

**User Story:** As a Super_Admin, I want to send announcements to tenant administrators or all users, so that I can communicate platform-wide news, maintenance windows, and urgent notices.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Siaran Pengumuman", THE Platform SHALL display a broadcast composition form (title, target, schedule mode, content rich-text, attachment) and a history table of past broadcasts
2. THE Broadcast_Service SHALL support these target options: Semua Desa (all tenants), Regional (filtered by provinsi), Subscription Plan (filtered by plan), and Specific Tenants (multi-select)
3. WHEN a Super_Admin selects "Kirim Sekarang", THE Broadcast_Service SHALL queue a notification job that delivers the announcement to all matching tenant administrators within 5 minutes
4. WHEN a Super_Admin selects "Terjadwal" and provides a future timestamp, THE Broadcast_Service SHALL store the broadcast with status "scheduled" and a scheduled job SHALL deliver it at the specified time
5. WHEN a Super_Admin saves without sending, THE Broadcast_Service SHALL store the broadcast with status "draft" and exclude it from delivery
6. THE broadcast history table SHALL show columns: title, target segment, sent timestamp, status (Terkirim, Terjadwal, Draft), and an action menu, with status filter and date range filter
7. THE broadcast composition form SHALL display an "Efektivitas Siaran" panel showing total reach and average read rate for the current month, plus a mobile preview card showing how the notification will appear

### Requirement 22: System Logs (Super Admin)

**User Story:** As a Super_Admin, I want to view system logs, so that I can audit platform activity and diagnose issues.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Log Sistem", THE Platform SHALL display a paginated, searchable log table with columns: timestamp, level (debug/info/warning/error/critical), tenant (or "Platform"), user, action, and message
2. THE System_Log SHALL record at minimum these events: user login/logout, tenant create/update/delete, subscription changes, feature flag toggles, broadcast sends, failed login attempts, and uncaught exceptions
3. WHEN a Super_Admin filters logs by level, tenant, user, or date range, THE Platform SHALL apply filters via query parameters and refresh the table
4. WHEN a Super_Admin clicks a log entry, THE Platform SHALL display a detail panel showing the full event payload and stack trace if applicable
5. THE Platform SHALL retain logs for at least 90 days; logs older than 90 days MAY be archived or deleted
6. THE Platform SHALL allow exporting filtered logs as CSV

### Requirement 23: Backup & Security (Super Admin)

**User Story:** As a Super_Admin, I want to manage backups and security settings, so that I can protect platform data and respond to security events.

#### Acceptance Criteria

1. WHEN a Super_Admin opens "Backup & Keamanan", THE Platform SHALL display a backup history list (timestamp, type, size, status) and a security overview (failed login attempts in last 24h, blocked IPs, active sessions)
2. WHEN a Super_Admin triggers "Backup Sekarang", THE Platform SHALL queue a database backup job and display a progress indicator
3. THE Platform SHALL run automatic daily database backups at 02:00 WIB and retain the last 30 daily backups
4. WHEN a Super_Admin restores a backup, THE Platform SHALL display a confirmation dialog warning about data overwrite and require typing the platform name to confirm
5. WHEN a Super_Admin views the security overview, THE Platform SHALL display the count of failed login attempts in the last 24 hours grouped by IP, with a "Block IP" action for suspicious entries
6. WHEN a Super_Admin blocks an IP, THE Platform SHALL reject all incoming requests from that IP with HTTP 403 until the block is removed

### Requirement 24: Admin Desa Dashboard

**User Story:** As an Admin_Desa, I want a real-time dashboard, so that I can monitor village activity and manage content efficiently.

#### Acceptance Criteria

1. WHEN an Admin_Desa accesses the dashboard, THE Platform SHALL display total population, total UMKM, pending reports count, and total news count for their tenant
2. WHEN an Admin_Desa accesses the dashboard, THE Platform SHALL display the 5 most recent reports ordered by creation date descending, showing title, category, status, and reporter name
3. THE Platform SHALL build the Admin_Desa_Dashboard using Livewire components with a layout that mirrors the Super_Admin_Console design language (premium cards, glass panels, consistent typography) but uses the tenant's primary_color as the dashboard accent
4. WHILE an Admin_Desa is authenticated, THE Platform SHALL scope all dashboard data to their tenant only

### Requirement 25: Data Validation

**User Story:** As a platform operator, I want all input data to be validated, so that the system maintains data integrity.

#### Acceptance Criteria

1. WHEN a tenant is created or updated, THE Platform SHALL validate: name (required, max 255 characters), slug (required, unique, alpha_dash, max 100 characters), domain (required, unique, valid hostname containing only alphanumeric characters, hyphens, and dots, with each label between 1 and 63 characters)
2. WHEN a user is created, THE Platform SHALL validate: email (required, unique, valid email format), role (required, one of super_admin/admin_desa/warga), tenant_id (required for admin_desa and warga, null for super_admin)
3. WHEN a NIK is provided during user creation or update, THE Platform SHALL validate it as exactly 16 numeric digits and unique within the tenant
4. WHEN photos are uploaded, THE Platform SHALL validate: file type (jpg, jpeg, png, webp), file size (maximum 5MB per file), and maximum 5 photos per submission
5. WHEN report data is submitted, THE Platform SHALL validate: title (required, max 255 characters), description (required, max 5000 characters), category (required, one of infrastruktur, kebersihan, keamanan, lainnya)
6. IF any validation rule fails, THEN THE Platform SHALL reject the request, return field-level error messages identifying each failed rule, and preserve the submitted data for correction

### Requirement 26: Performance & Caching

**User Story:** As a platform operator, I want the system to perform efficiently under load, so that all village websites respond quickly.

#### Acceptance Criteria

1. THE Platform SHALL cache tenant resolution results by domain for 1 hour
2. THE Platform SHALL cache branding data per tenant for 30 minutes
3. THE Platform SHALL cache dashboard statistics per tenant for 15 minutes
4. THE Platform SHALL cache map markers per tenant and category for 10 minutes
5. THE Platform SHALL cache platform-wide analytics aggregates for 15 minutes
6. THE Platform SHALL cache per-tenant storage usage for 30 minutes
7. WHEN tenant data, branding configuration, dashboard-affecting records, or map markers are created, updated, or deleted, THE Platform SHALL invalidate the corresponding cache entries for that tenant
8. THE Platform SHALL use database indexes on: tenants(domain), users(tenant_id, role), news(tenant_id, is_published, published_at), reports(tenant_id, status), map_markers(tenant_id, category), system_logs(tenant_id, level, created_at), broadcasts(status, scheduled_at)
9. THE Platform SHALL paginate all list endpoints with a default of 20 items per page and a maximum of 100 items per page
10. WHEN a client requests a page size exceeding 100, THE Platform SHALL cap the page size at 100

### Requirement 27: Security

**User Story:** As a platform operator, I want the system to be secure, so that tenant data is protected from unauthorized access and common attacks.

#### Acceptance Criteria

1. THE Platform SHALL hash all passwords using bcrypt with a cost factor of 12
2. THE Platform SHALL enforce CSRF protection on all form submissions
3. THE Platform SHALL rate-limit login attempts to 5 per minute per IP address
4. IF a login attempt exceeds the rate limit, THEN THE Platform SHALL reject the request with an HTTP 429 response and an error message indicating the number of seconds remaining until the next attempt is allowed
5. THE Platform SHALL validate file MIME types server-side for all uploads, accepting only the types defined in the upload validation rules
6. THE Platform SHALL store uploaded files outside the web root and serve them via signed URLs that expire after 60 minutes
7. IF a request is made with an expired or invalid signed URL, THEN THE Platform SHALL return an HTTP 403 response
8. THE Platform SHALL use Blade auto-escaping to prevent XSS in all rendered output
9. THE Platform SHALL use Eloquent parameterized queries to prevent SQL injection
10. THE Platform SHALL log all failed login attempts to the System_Log with level "warning" including IP address, attempted email, and timestamp
