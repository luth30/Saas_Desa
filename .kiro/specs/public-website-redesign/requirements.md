# Requirements Document

## Introduction

Complete visual and UX redesign of the public-facing website for the Smart Village SaaS platform. The redesign transforms the existing functional but basic public pages into a cinematic, premium, and modern experience inspired by Apple, Stripe, Linear, and Vercel design aesthetics. The platform is a Laravel 12 multi-tenant system where each tenant (village) has its own branded public website served via domain-based tenant resolution. All data is dynamically sourced from the active tenant's database using the `currentTenant()` helper. The tech stack is Laravel 12, Livewire 3, Tailwind CSS, and Alpine.js.

## Glossary

- **Public_Website**: The public-facing frontend of the Smart Village platform, accessible without authentication, served per tenant domain
- **Design_System**: The unified set of visual rules including typography (Sora + Inter), color gradients, glassmorphism, spacing, and motion patterns applied across all public pages
- **Tenant**: A village entity in the multi-tenant platform, resolved via domain, providing all dynamic data through `currentTenant()`
- **Navbar**: The sticky top navigation component with dynamic tenant branding, navigation links, and mobile responsive menu
- **Footer**: The bottom section component displaying tenant contact info, quick links, social media, and mini map
- **Hero_Section**: The fullscreen cinematic landing area with animated overlay, tenant hero image/video, title, and CTA
- **Statistics_Section**: The section displaying animated village statistics counters (population, UMKM, RT/RW, tourism)
- **Map_Section**: The interactive LeafletJS-based map displaying categorized markers (schools, facilities, tourism, UMKM, reports)
- **APBDes_Section**: The budget transparency section showing programs, progress, timeline, and expenditure visualization
- **UMKM_Section**: The marketplace section displaying local business products with category filtering and WhatsApp CTA
- **Wisata_Section**: The tourism section with cinematic gallery and travel-style UI for village tourism spots
- **Berita_Section**: The news section with modern card layout, category badges, and featured article highlighting
- **Report_Form**: The citizen reporting form with photo upload, location picker, category selection, and status tracking
- **Chatbot_Widget**: The floating assistant bubble providing FAQ-based responses from admin-configured data without requiring login
- **Glassmorphism**: A design technique using frosted-glass effect with backdrop blur, semi-transparent backgrounds, and subtle borders
- **Motion_UI**: Smooth CSS/JS animations including scroll-triggered reveals, hover transitions, and counter animations
- **Reusable_Component**: A Blade component designed for consistent reuse across multiple sections and pages

## Requirements

### Requirement 1: Design System Foundation

**User Story:** As a village resident visiting the public website, I want a visually cohesive and premium experience, so that the website feels modern and trustworthy.

#### Acceptance Criteria

1. THE Design_System SHALL use Sora font for headings and Inter font for body text loaded via Google Fonts with font-display swap
2. THE Design_System SHALL define CSS custom properties for tenant primary color, secondary color, and gradient combinations derived from `currentTenant()` branding fields
3. THE Design_System SHALL apply glassmorphism styling using backdrop-blur, semi-transparent backgrounds (bg-white/80 or bg-white/90), and subtle border (border-white/20) to elevated UI elements
4. THE Design_System SHALL implement smooth scroll behavior on the HTML element and scroll-triggered reveal animations using Intersection Observer API
5. THE Design_System SHALL use consistent spacing scale (Tailwind default), rounded-2xl for cards, and rounded-xl for buttons across all sections
6. THE Design_System SHALL provide hover animations with 200-300ms transition duration on all interactive elements including scale, shadow elevation, and color shifts
7. THE Design_System SHALL ensure all text meets WCAG 2.1 AA contrast ratio (4.5:1 for normal text, 3:1 for large text) against its background

### Requirement 2: Global Layout and Navbar

**User Story:** As a village resident, I want a sticky navigation bar with the village branding, so that I can easily navigate the website from any scroll position.

#### Acceptance Criteria

1. THE Navbar SHALL remain fixed at the top of the viewport with glassmorphism styling (backdrop-blur-lg, bg-white/90) and a subtle bottom border
2. THE Navbar SHALL display the tenant logo from `currentTenant()->logo` or fall back to the tenant name styled with the primary color
3. THE Navbar SHALL render navigation links from `currentTenant()->navbar_config` array, limited to a maximum of 10 items, with fallback to default links (Beranda, Berita, Peta, Laporan, UMKM, APBDes)
4. WHEN the viewport width is below 768px, THE Navbar SHALL collapse navigation links into a hamburger menu with smooth slide-down animation using Alpine.js transitions
5. THE Navbar SHALL display a login/register CTA button styled with the tenant primary color for unauthenticated visitors, and user name with logout option for authenticated users
6. WHEN the user scrolls down more than 50px, THE Navbar SHALL add a subtle shadow elevation to indicate separation from content

### Requirement 3: Hero Section

**User Story:** As a village resident, I want an immersive fullscreen hero when I land on the homepage, so that I immediately feel the identity and pride of my village.

#### Acceptance Criteria

1. THE Hero_Section SHALL occupy 100vh (full viewport height) with the tenant hero image or video as background sourced from `currentTenant()->hero_video` or `currentTenant()->hero_title`
2. WHEN a hero video URL is available, THE Hero_Section SHALL render an autoplaying, muted, looping background video with an overlay gradient (dark-to-transparent from bottom)
3. WHEN only a hero image is available, THE Hero_Section SHALL display the image as a cover background with a parallax-like subtle scale effect on scroll
4. THE Hero_Section SHALL display the tenant hero title as a large heading (text-5xl to text-7xl responsive) with Sora font and white color over the overlay
5. THE Hero_Section SHALL include a primary CTA button ("Jelajahi Desa" or equivalent) that smooth-scrolls to the next section
6. THE Hero_Section SHALL display a scroll-down indicator animation (bouncing chevron or mouse icon) at the bottom center of the viewport
7. THE Hero_Section SHALL include floating statistic preview cards (2-3 key stats) positioned at the bottom with glassmorphism styling that animate in on page load

### Requirement 4: Statistics Section

**User Story:** As a village resident, I want to see key village statistics presented attractively, so that I can quickly understand the scale and activity of my village.

#### Acceptance Criteria

1. THE Statistics_Section SHALL display village statistics (total population, total families, total RT, total RW, total UMKM) sourced from the VillageStatistic model for the current tenant
2. WHEN the Statistics_Section enters the viewport, THE Statistics_Section SHALL animate each statistic value from zero to its actual value using a counting animation over 2 seconds with easing
3. THE Statistics_Section SHALL render each statistic as a card with an icon (Material Symbols), the animated number value, and a descriptive label
4. THE Statistics_Section SHALL arrange cards in a responsive grid (2 columns on mobile, 3 on tablet, 5 on desktop) with consistent gap spacing
5. WHEN a user hovers over a statistic card, THE Statistics_Section SHALL apply a subtle scale-up (scale-105) and shadow elevation transition

### Requirement 5: Interactive Map Section

**User Story:** As a village resident, I want to explore an interactive map of my village, so that I can find locations of schools, facilities, tourism spots, and businesses.

#### Acceptance Criteria

1. THE Map_Section SHALL render a LeafletJS map centered on the tenant coordinates from `currentTenant()->latitude` and `currentTenant()->longitude` with an appropriate zoom level
2. THE Map_Section SHALL load map markers from the `/api/map-markers` endpoint and display them with category-specific icons and colors
3. THE Map_Section SHALL provide a floating category filter panel allowing users to toggle visibility of marker categories (sekolah, fasilitas umum, wisata, UMKM, laporan)
4. WHEN a user clicks a map marker, THE Map_Section SHALL display a modern styled popup with the marker name, description, category badge, and a direction link
5. THE Map_Section SHALL use a clean, modern map tile style (CartoDB Positron or similar light theme) that complements the overall design system
6. THE Map_Section SHALL display a floating legend showing active categories with their respective icons and colors
7. IF the map fails to load or no markers are available, THEN THE Map_Section SHALL display a graceful empty state with an illustration and descriptive message

### Requirement 6: APBDes Transparency Section

**User Story:** As a village resident, I want to see how the village budget is being spent, so that I can hold the village government accountable for financial transparency.

#### Acceptance Criteria

1. THE APBDes_Section SHALL display budget programs from the Budget and BudgetProgram models for the current tenant, showing program name, allocated amount, spent amount, and progress percentage
2. THE APBDes_Section SHALL render each budget program with a visual progress bar showing percentage completion, color-coded by status (green for on-track, yellow for behind, red for over-budget)
3. THE APBDes_Section SHALL include a timeline visualization showing budget activities in chronological order with modern timeline UI (vertical line with nodes)
4. WHEN the APBDes_Section enters the viewport, THE APBDes_Section SHALL animate progress bars from 0% to their actual values and animate total budget figures using counting animation
5. THE APBDes_Section SHALL display a summary card showing total budget, total spent, total remaining, and overall completion percentage with infographic styling
6. IF no budget data is available for the current tenant, THEN THE APBDes_Section SHALL display an informative empty state indicating budget data is not yet published

### Requirement 7: UMKM Marketplace Section

**User Story:** As a village resident or visitor, I want to browse local businesses and their products, so that I can support the village economy and contact sellers directly.

#### Acceptance Criteria

1. THE UMKM_Section SHALL display active UMKM entries from the Umkm model for the current tenant, showing business name, owner name, category, logo, and description
2. THE UMKM_Section SHALL provide a category filter (horizontal scrollable pills or dropdown) allowing users to filter UMKM by category
3. THE UMKM_Section SHALL render each UMKM as a modern card with rounded corners, hover scale animation, category badge, and business logo or placeholder
4. WHEN a user clicks or taps the WhatsApp CTA on an UMKM card, THE UMKM_Section SHALL open a WhatsApp deep link (wa.me/{phone}) pre-filled with a greeting message referencing the business name
5. THE UMKM_Section SHALL display products belonging to each UMKM with product image, name, and price in a sub-grid or expandable section
6. THE UMKM_Section SHALL arrange cards in a responsive grid (1 column on mobile, 2 on tablet, 3 on desktop) with consistent spacing
7. IF no active UMKM entries exist for the current tenant, THEN THE UMKM_Section SHALL display an encouraging empty state message

### Requirement 8: Wisata Desa Section

**User Story:** As a visitor or potential tourist, I want to explore village tourism spots with beautiful imagery, so that I am inspired to visit the village.

#### Acceptance Criteria

1. THE Wisata_Section SHALL display tourism-related gallery entries from the Gallery model for the current tenant with cinematic image presentation
2. THE Wisata_Section SHALL render each tourism spot as a large image card with overlay text showing the location name and brief description in a travel-magazine style
3. WHEN a user hovers over a tourism card, THE Wisata_Section SHALL apply a smooth zoom-in effect on the image and increase overlay visibility with a transition duration of 300ms
4. THE Wisata_Section SHALL provide an immersive gallery lightbox that opens when a tourism image is clicked, allowing navigation between images with swipe or arrow controls
5. THE Wisata_Section SHALL arrange tourism cards in a masonry or asymmetric grid layout that creates visual interest and breaks monotony
6. IF no tourism gallery entries exist for the current tenant, THEN THE Wisata_Section SHALL display an inviting empty state with placeholder imagery

### Requirement 9: Berita Desa Section

**User Story:** As a village resident, I want to read the latest village news in an attractive layout, so that I stay informed about village activities and announcements.

#### Acceptance Criteria

1. THE Berita_Section SHALL display the 6 most recent published news articles from the News model for the current tenant, ordered by published_at descending
2. THE Berita_Section SHALL render the first (most recent) article as a featured card with larger image, prominent title, excerpt, category badge, and publication date
3. THE Berita_Section SHALL render remaining articles as smaller cards in a responsive grid (1 column mobile, 2 tablet, 3 desktop) with thumbnail, title, category badge, and date
4. WHEN a user clicks a news card, THE Berita_Section SHALL navigate to the news detail page at `/berita/{slug}`
5. THE Berita_Section SHALL display a "Lihat Semua Berita" link/button that navigates to the full news listing page at `/berita`
6. IF no published news articles exist for the current tenant, THEN THE Berita_Section SHALL display an informative empty state

### Requirement 10: Pelaporan Warga (Citizen Report Form)

**User Story:** As a village resident, I want to submit reports about issues in my village with photos and location, so that the village government can address problems efficiently.

#### Acceptance Criteria

1. THE Report_Form SHALL provide input fields for: report title, description (textarea), category selection (dropdown), and reporter name
2. THE Report_Form SHALL provide a photo upload component supporting multiple images (maximum 3) with preview thumbnails, file size validation (maximum 2MB per image), and accepted formats (JPG, PNG, WebP)
3. THE Report_Form SHALL provide a location picker using a LeafletJS mini-map where the user can tap/click to place a pin, with the selected latitude and longitude stored in hidden fields
4. WHEN the user submits a valid report, THE Report_Form SHALL store the report via the Report model, upload photos via the ReportPhoto model, and display a success confirmation with a tracking reference
5. IF the form submission fails validation, THEN THE Report_Form SHALL display inline error messages below each invalid field without clearing the form data
6. THE Report_Form SHALL display a status tracking section where users can view the status of previously submitted reports (pending, in-progress, resolved) by entering their tracking reference or viewing their own reports when authenticated
7. THE Report_Form SHALL function without requiring user authentication, collecting reporter name and optional phone number for follow-up

### Requirement 11: Chatbot Assistant Widget

**User Story:** As a village resident, I want to ask quick questions about village information, so that I can get answers without navigating through multiple pages.

#### Acceptance Criteria

1. THE Chatbot_Widget SHALL display as a floating bubble icon fixed at the bottom-right corner of the viewport on all public pages
2. WHEN the user clicks the chatbot bubble, THE Chatbot_Widget SHALL expand into a modern chat interface panel with smooth slide-up animation
3. THE Chatbot_Widget SHALL accept text input from the user and respond with answers sourced from the FAQ entries configured by the village admin (Faq model)
4. THE Chatbot_Widget SHALL function without requiring user authentication or login
5. WHEN the chatbot cannot find a matching FAQ answer, THE Chatbot_Widget SHALL respond with a friendly fallback message suggesting the user contact the village office directly
6. THE Chatbot_Widget SHALL display a typing indicator animation while processing the user query before showing the response
7. WHEN the user clicks outside the chat panel or clicks a close button, THE Chatbot_Widget SHALL collapse back to the floating bubble with smooth animation

### Requirement 12: Footer Section

**User Story:** As a village resident, I want to find village contact information and quick navigation links at the bottom of every page, so that I can reach the village office or navigate to other sections easily.

#### Acceptance Criteria

1. THE Footer SHALL display tenant contact information (phone, email, address) sourced from `currentTenant()` with appropriate icons
2. THE Footer SHALL display quick navigation links mirroring the navbar links (maximum 6 items) for easy access
3. THE Footer SHALL display the village administrative region (kecamatan, kabupaten, provinsi) from tenant data
4. THE Footer SHALL include a mini embedded map showing the village location using the tenant latitude and longitude coordinates
5. THE Footer SHALL display social media links from tenant configuration with recognizable platform icons
6. THE Footer SHALL include a copyright notice with the current year, tenant name, and platform attribution ("Didukung oleh DesaEtam")
7. THE Footer SHALL use a dark background (gray-900) with light text and maintain responsive layout across all viewport sizes

### Requirement 13: Responsive Design and Performance

**User Story:** As a village resident accessing the website from a mobile phone, I want the website to load quickly and display correctly on my device, so that I have a good experience regardless of my device.

#### Acceptance Criteria

1. THE Public_Website SHALL render correctly and maintain usability across viewport widths from 320px (mobile) to 2560px (ultrawide desktop)
2. THE Public_Website SHALL achieve a Lighthouse Performance score of 70 or above on mobile by implementing lazy loading for images, deferred non-critical scripts, and optimized asset delivery
3. THE Public_Website SHALL implement responsive images using srcset or appropriate sizing to serve appropriately sized images for each viewport
4. WHILE the viewport width is below 768px, THE Public_Website SHALL stack grid layouts into single columns, increase touch target sizes to minimum 44x44px, and adjust typography scale for readability
5. THE Public_Website SHALL preload critical fonts (Sora and Inter) and use font-display swap to prevent invisible text during font loading
6. IF a section has no data to display, THEN THE Public_Website SHALL render a styled empty state component rather than showing a blank or broken layout

### Requirement 14: Reusable Component Architecture

**User Story:** As a developer maintaining the platform, I want a library of reusable Blade components, so that I can build consistent UI across all public pages without code duplication.

#### Acceptance Criteria

1. THE Public_Website SHALL implement reusable Blade components for: section-title, statistic-card, news-card, umkm-card, timeline-item, cta-button, empty-state, and map-card
2. THE Reusable_Component library SHALL accept props for dynamic content (title, value, icon, image, link) and optional props for variant styling
3. THE Reusable_Component library SHALL maintain consistent design system tokens (spacing, border-radius, shadows, transitions) across all components
4. THE Reusable_Component library SHALL be stored in `resources/views/components/public/` directory following Laravel Blade component conventions
5. WHEN a component is rendered without required data props, THE Reusable_Component SHALL gracefully handle the missing data by showing a placeholder or hiding itself without causing errors

### Requirement 15: Tenant-Aware Dynamic Branding

**User Story:** As a village admin who has configured branding settings, I want the public website to automatically reflect my village's branding, so that the website feels uniquely ours.

#### Acceptance Criteria

1. THE Public_Website SHALL apply the tenant primary color and secondary color from `currentTenant()` to all branded elements (buttons, links, accents, gradients) via CSS custom properties
2. THE Public_Website SHALL display the tenant logo in the navbar and footer, falling back to a styled text representation of the tenant name when no logo is uploaded
3. THE Public_Website SHALL use the tenant hero_title and hero_video fields to populate the hero section content dynamically
4. THE Public_Website SHALL adapt navigation menu items based on the tenant navbar_config JSON field, respecting the configured labels and URLs
5. IF a tenant has not configured optional branding fields (hero_video, logo, social media), THEN THE Public_Website SHALL render appropriate defaults or hide the unconfigured elements gracefully without visual breakage
