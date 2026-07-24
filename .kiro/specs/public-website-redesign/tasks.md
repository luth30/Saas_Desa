# Implementation Plan: Public Website Redesign

## Overview

Transform the existing Smart Village public website into a cinematic, premium experience by extending the CSS design system, creating a reusable Blade component library, adding Alpine.js interaction modules, and redesigning all public page views. The implementation follows a dependency-ordered approach: foundation → layout → homepage → individual pages → chatbot → optimization.

**CRITICAL PHP 8.5 + Livewire 3.8 Compatibility Rules (apply to ALL tasks):**
- NEVER use `@php($var = ...)` inline syntax — use `@php $var = ...; @endphp` blocks
- NEVER use `<x-component>` Blade components with slots inside Livewire views — use inline HTML or `@include`
- NEVER use `@json()` or `@js()` in HTML attributes — use `{!! json_encode(...) !!}`
- NEVER use `@forelse` inside Blade component slots — use `@if` + `@foreach` + `@else`

## Tasks

- [x] 1. Foundation: CSS Design Tokens and Alpine.js Modules
  - [x] 1.1 Extend CSS design tokens in `resources/css/app.css`
    - Add `@theme` directive entries for public website tokens (gradients, glassmorphism, shadows, spacing)
    - Define CSS custom properties: `--primary-color`, `--secondary-color`, gradient combinations
    - Add keyframe animations: `fadeInUp`, `countUp`, `slideDown`, `bounceChevron`
    - Add utility classes: `.glass-panel`, `.premium-card`, `.scroll-reveal`, `.hover-lift`
    - Ensure Sora + Inter font imports with `font-display: swap`
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6_

  - [x] 1.2 Create Alpine.js counter module at `resources/js/public/counter.js`
    - Implement `Alpine.data('counter', ...)` with IntersectionObserver
    - Animate from 0 to target value over 2000ms with easing
    - Support `targetValue`, `duration`, and `prefix`/`suffix` props
    - Only trigger animation once when element enters viewport
    - _Requirements: 4.2_

  - [x] 1.3 Create Alpine.js scroll-reveal module at `resources/js/public/scroll-reveal.js`
    - Implement `Alpine.data('scrollReveal', ...)` with IntersectionObserver (threshold 0.1)
    - Add `revealed` class triggering CSS transitions (opacity, transform)
    - Support `delay` prop for staggered animations
    - _Requirements: 1.4_

  - [x] 1.4 Create Alpine.js lightbox module at `resources/js/public/lightbox.js`
    - Implement `Alpine.data('lightbox', ...)` for fullscreen image overlay
    - Support keyboard navigation (arrow keys, Escape to close)
    - Support touch swipe for mobile navigation
    - Preload adjacent images for smooth transitions
    - _Requirements: 8.4_

  - [x] 1.5 Create Alpine.js chatbot-panel module at `resources/js/public/chatbot-panel.js`
    - Implement `Alpine.data('chatbotPanel', ...)` for open/close state
    - Smooth slide-up animation on open, slide-down on close
    - Typing indicator animation state management
    - Close on outside click or close button
    - _Requirements: 11.2, 11.6, 11.7_

  - [x] 1.6 Create Alpine.js map-controller module at `resources/js/public/map-controller.js`
    - Implement `Alpine.data('mapController', ...)` for LeafletJS initialization
    - Load markers from `/api/map-markers` endpoint
    - Handle category filtering via Livewire event listener
    - Render modern styled popups with marker info
    - Use CartoDB Positron tile layer
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5_

  - [x] 1.7 Create barrel file at `resources/js/public/index.js` and register in `resources/js/app.js`
    - Import all Alpine.js modules from `resources/js/public/`
    - Register each with `Alpine.data()` before `Alpine.start()`
    - _Requirements: 1.4_

- [x] 2. Foundation: Blade Component Library
  - [x] 2.1 Create `resources/views/components/public/section-heading.blade.php`
    - Props: `$title`, `$subtitle`, `$align='center'`
    - Render Sora-font heading with optional subtitle and configurable alignment
    - Include scroll-reveal animation wrapper
    - _Requirements: 1.1, 14.1, 14.2_

  - [x] 2.2 Create `resources/views/components/public/stat-card.blade.php`
    - Props: `$icon`, `$value`, `$label`, `$delay=0`
    - Render glassmorphism card with Material Symbols icon, counter animation target, and label
    - Wire Alpine.js counter component with `x-data="counter"` and `:data-target` attribute
    - _Requirements: 4.3, 14.1, 14.2_

  - [x] 2.3 Create `resources/views/components/public/news-card.blade.php`
    - Props: `$title`, `$slug`, `$image`, `$category`, `$date`, `$excerpt`, `$featured=false`
    - Render card with image, category badge, title, excerpt, date
    - Featured variant: larger image, prominent title
    - Link to `/berita/{slug}`
    - _Requirements: 9.2, 9.3, 14.1, 14.2_

  - [x] 2.4 Create `resources/views/components/public/umkm-card.blade.php`
    - Props: `$name`, `$owner`, `$category`, `$logo`, `$description`, `$phone`
    - Render card with logo/placeholder, business info, category badge
    - WhatsApp CTA button generating `https://wa.me/{normalized_phone}` link
    - Phone normalization: strip spaces/dashes, convert leading 0 to 62, handle +62
    - _Requirements: 7.1, 7.3, 7.4, 14.1, 14.2_

  - [x] 2.5 Create `resources/views/components/public/timeline-item.blade.php`
    - Props: `$title`, `$date`, `$description`, `$status`
    - Render timeline node with vertical line connector, status indicator dot, and content
    - _Requirements: 6.3, 14.1, 14.2_

  - [x] 2.6 Create `resources/views/components/public/progress-bar.blade.php`
    - Props: `$percentage`, `$label`, `$color='green'`
    - Clamp percentage between 0 and 100 before rendering
    - Animate width from 0% to clamped value on viewport entry
    - _Requirements: 6.1, 6.2, 14.1, 14.2_

  - [x] 2.7 Create `resources/views/components/public/cta-button.blade.php`
    - Props: `$href`, `$label`, `$icon=null`, `$variant='primary'`
    - Render styled anchor/button with tenant primary color, hover animation
    - Support primary and secondary variants
    - _Requirements: 14.1, 14.2_

  - [x] 2.8 Create `resources/views/components/public/empty-state.blade.php`
    - Props: `$icon`, `$title`, `$message`
    - Render centered empty state with icon, heading, and descriptive message
    - Graceful fallback when no data is available for any section
    - _Requirements: 5.7, 6.6, 7.7, 8.6, 9.6, 13.6, 14.1, 14.5_

  - [x] 2.9 Create `resources/views/components/public/tourism-card.blade.php`
    - Props: `$image`, `$title`, `$description`
    - Render cinematic image card with overlay text, hover zoom effect
    - _Requirements: 8.2, 8.3, 14.1, 14.2_

  - [x] 2.10 Create `resources/views/components/public/category-pill.blade.php`
    - Props: `$label`, `$active=false`, `$value`
    - Render pill-shaped filter button with active/inactive states
    - Wire click event for Livewire category filtering
    - _Requirements: 7.2, 14.1, 14.2_

  - [x] 2.11 Create `resources/views/components/public/map-card.blade.php`
    - Props: `$name`, `$description`, `$category`, `$lat`, `$lng`
    - Render popup content for map markers with category badge and direction link
    - _Requirements: 5.4, 14.1, 14.2_

- [x] 3. Checkpoint - Foundation verification
  - Ensure all CSS tokens compile correctly via `docker compose exec -T laravel.test npm run build`
  - Ensure Alpine.js modules register without console errors
  - Ensure all Blade components render without errors when included with sample props
  - Ask the user if questions arise.

- [x] 4. Layout: Navbar and Footer Redesign
  - [x] 4.1 Redesign `resources/views/layouts/public.blade.php` - global enhancements
    - Add Sora + Inter Google Fonts preload and link tags
    - Extend inline `<style>` block with gradient and glassmorphism CSS custom properties from tenant branding
    - Add smooth scroll behavior to `<html>` element
    - Import Alpine.js public modules via Vite
    - _Requirements: 1.1, 1.2, 15.1, 15.2_

  - [x] 4.2 Redesign navbar section within `resources/views/layouts/public.blade.php`
    - Fixed positioning with glassmorphism (backdrop-blur-lg, bg-white/90)
    - Tenant logo from `currentTenant()->logo` with text fallback
    - Dynamic nav links from `currentTenant()->navbar_config` (max 10, fallback to 6 defaults)
    - Mobile hamburger menu with Alpine.js slide-down transition (below 768px)
    - Login/register CTA for guests; user name + logout for authenticated
    - Scroll shadow: add shadow class when scrolled > 50px via Alpine.js
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 15.2, 15.4_

  - [x] 4.3 Redesign footer section within `resources/views/layouts/public.blade.php`
    - Dark background (gray-900) with light text
    - Tenant contact info (phone, email, address) with icons
    - Quick navigation links (max 6)
    - Administrative region display (kecamatan, kabupaten, provinsi)
    - Mini embedded map with tenant coordinates
    - Social media links with platform icons
    - Copyright with current year, tenant name, "Didukung oleh DesaEtam"
    - Responsive layout across all viewports
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_

- [x] 5. Homepage: Modify Home Component and Redesign View
  - [x] 5.1 Enhance `app/Livewire/Public/Home.php` component
    - Add properties: `$heroTitle`, `$heroVideo`, `$stats`, `$budgetSummary`, `$umkmHighlights`, `$tourismSpots`
    - Implement `loadHero()`, `loadStats()`, `loadBudgetSummary()`, `loadUmkmHighlights()`, `loadTourismSpots()` methods
    - Load data from existing services (TenantService, NewsService, BudgetService, UmkmService)
    - Ensure `$recentNews` loads 6 most recent published articles ordered by `published_at` desc
    - _Requirements: 3.1, 4.1, 6.5, 7.1, 8.1, 9.1, 15.3_

  - [x] 5.2 Redesign `resources/views/livewire/public/home.blade.php` - Hero section
    - Full viewport height (100vh) with video/image background
    - Autoplaying muted looping video when `$heroVideo` is set; image fallback with parallax
    - Dark gradient overlay (bottom-to-transparent)
    - Large Sora heading (text-5xl to text-7xl responsive) with white text
    - Primary CTA button smooth-scrolling to next section
    - Scroll-down indicator animation (bouncing chevron)
    - Floating glassmorphism stat preview cards at bottom (2-3 key stats)
    - Video `onerror` fallback to gradient background
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7_

  - [x] 5.3 Redesign `resources/views/livewire/public/home.blade.php` - Statistics section
    - Include stat-card components in responsive grid (2col mobile, 3col tablet, 5col desktop)
    - Wire counter animations with IntersectionObserver trigger
    - Hover scale-105 and shadow elevation on cards
    - Use `@include('components.public.stat-card', [...])` pattern (NOT `<x-component>` with slots)
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5_

  - [x] 5.4 Redesign `resources/views/livewire/public/home.blade.php` - News preview section
    - Display 6 most recent articles: first as featured card, rest in grid
    - Include news-card components with proper props
    - "Lihat Semua Berita" CTA linking to `/berita`
    - Empty state when no news available
    - _Requirements: 9.1, 9.2, 9.3, 9.5, 9.6_

  - [x] 5.5 Redesign `resources/views/livewire/public/home.blade.php` - Map preview section
    - Embed LeafletJS map with tenant coordinates using map-controller Alpine component
    - Load markers from API
    - "Lihat Peta Lengkap" CTA linking to `/peta`
    - _Requirements: 5.1, 5.2, 5.5_

  - [x] 5.6 Redesign `resources/views/livewire/public/home.blade.php` - Budget preview section
    - Summary card with total budget, spent, remaining, completion percentage
    - Animated counters for budget figures
    - Progress bar for overall completion
    - "Lihat Detail APBDes" CTA linking to `/apbdes`
    - Empty state when no budget data
    - _Requirements: 6.1, 6.4, 6.5, 6.6_

  - [x] 5.7 Redesign `resources/views/livewire/public/home.blade.php` - UMKM preview section
    - Display highlighted UMKM entries as modern cards
    - Category badges and WhatsApp CTA
    - "Lihat Semua UMKM" CTA linking to `/umkm`
    - Empty state when no UMKM data
    - _Requirements: 7.1, 7.3, 7.4, 7.7_

  - [x] 5.8 Redesign `resources/views/livewire/public/home.blade.php` - Tourism/Wisata section
    - Cinematic tourism cards with overlay text and hover zoom
    - Masonry or asymmetric grid layout
    - Lightbox integration via Alpine.js
    - Empty state when no tourism data
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6_

- [x] 6. Checkpoint - Homepage verification
  - Ensure Home component mounts without errors: `docker compose exec -T laravel.test php artisan test --filter=Home`
  - Verify all homepage sections render with sample tenant data
  - Ensure all animations and interactions work (counter, scroll-reveal, lightbox)
  - Ask the user if questions arise.

- [x] 7. Individual Pages: Map, Budget, UMKM
  - [x] 7.1 Redesign `resources/views/livewire/public/map-page.blade.php`
    - Full-width map with floating glassmorphism filter panel
    - Category filter pills for toggling marker visibility
    - Modern styled popups using map-card component markup
    - Floating legend showing active categories with icons
    - Graceful empty state when no markers available
    - Map error overlay with retry button
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 5.7_

  - [x] 7.2 Redesign `resources/views/livewire/public/budget-page.blade.php`
    - Summary infographic card with animated counters (total budget, spent, remaining)
    - Program list with progress bars (color-coded: green/yellow/red by status)
    - Timeline visualization with vertical line and nodes
    - Animated progress bars on viewport entry
    - Year filter if multiple years available
    - Empty state when no budget data
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.5, 6.6_

  - [x] 7.3 Redesign `resources/views/livewire/public/umkm-page.blade.php`
    - Category filter pills (horizontal scrollable)
    - Modern UMKM cards in responsive grid (1/2/3 columns)
    - WhatsApp CTA with normalized phone link
    - Product sub-grid or expandable section per UMKM
    - Hover scale animation on cards
    - Pagination support (existing Livewire pagination)
    - Empty state when no UMKM entries
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7_

- [x] 8. Individual Pages: Gallery/Tourism, News, Report
  - [x] 8.1 Redesign `resources/views/livewire/public/gallery-page.blade.php`
    - Cinematic tourism gallery with masonry/asymmetric grid
    - Tourism cards with overlay text and hover zoom
    - Lightbox integration with keyboard and swipe navigation
    - Empty state when no gallery entries
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6_

  - [x] 8.2 Redesign `resources/views/livewire/public/news-list.blade.php`
    - Featured article (most recent) with large card
    - Remaining articles in responsive grid
    - Category badges and publication dates
    - Pagination for full news listing
    - Empty state when no news
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6_

  - [x] 8.3 Redesign `resources/views/livewire/public/news-detail.blade.php`
    - Modern article reading experience with proper typography
    - Featured image header, category badge, date, author
    - Content with proper prose styling
    - Back to news list navigation
    - _Requirements: 9.4_

  - [x] 8.4 Redesign `resources/views/livewire/public/report-page.blade.php`
    - Modern civic-tech form UI with clear sections
    - Photo upload with preview thumbnails (max 3, max 2MB each)
    - LeafletJS mini-map location picker
    - Category dropdown with styled options
    - Inline validation error display (without clearing form)
    - Success confirmation with tracking reference
    - Status tracking section for previously submitted reports
    - No authentication required; collect reporter name and optional phone
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6, 10.7_

- [x] 9. Chatbot Widget Redesign
  - [x] 9.1 Redesign `resources/views/livewire/public/chatbot-widget.blade.php`
    - Floating bubble icon fixed at bottom-right on all pages
    - Modern chat panel with slide-up animation on open
    - Text input field with send button
    - Message bubbles (user and bot) with distinct styling
    - Typing indicator animation while processing
    - Friendly fallback message when no FAQ match found
    - Close on outside click or close button with slide-down animation
    - No authentication required
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6, 11.7_

- [x] 10. Checkpoint - All pages verification
  - Ensure all page views render without PHP errors: `docker compose exec -T laravel.test php artisan view:cache`
  - Verify Livewire components mount correctly
  - Ensure no broken references to components or Alpine modules
  - Ask the user if questions arise.

- [x] 11. Performance Optimization and Responsive Polish
  - [x] 11.1 Implement lazy loading and responsive images
    - Add `loading="lazy"` to all non-critical images
    - Implement responsive `srcset` for gallery and news images where applicable
    - Ensure touch targets are minimum 44x44px on mobile
    - Stack grids to single column below 768px
    - Adjust typography scale for mobile readability
    - _Requirements: 13.1, 13.2, 13.3, 13.4_

  - [x] 11.2 Optimize font loading and critical CSS
    - Preload Sora and Inter fonts with `<link rel="preload">`
    - Ensure `font-display: swap` on all font declarations
    - Defer non-critical JavaScript
    - _Requirements: 13.2, 13.5_

- [x] 12. Testing
  - [ ]* 12.1 Write property test: Navbar link count invariant
    - **Property 1: Navbar link count invariant**
    - **Validates: Requirements 2.3, 15.4**
    - Test file: `tests/Unit/Public/NavbarLinkCountTest.php`
    - Generate random navbar_config arrays (0 to 50 items), verify rendered output shows max 10 links, empty/null falls back to 6 defaults

  - [ ]* 12.2 Write property test: CSS custom property derivation
    - **Property 2: CSS custom property derivation from tenant branding**
    - **Validates: Requirements 1.2, 15.1**
    - Test file: `tests/Unit/Public/CssCustomPropertyTest.php`
    - Generate random valid CSS color values, verify rendered style block contains exact matching custom properties

  - [ ]* 12.3 Write property test: Statistics counter target accuracy
    - **Property 3: Statistics counter target accuracy**
    - **Validates: Requirements 4.2**
    - Test file: `tests/Unit/Public/StatisticsCounterTest.php`
    - Generate random non-negative integers for stat fields, verify counter target attributes match exact source values

  - [ ]* 12.4 Write property test: News ordering invariant
    - **Property 4: News ordering invariant**
    - **Validates: Requirements 9.1, 9.2**
    - Test file: `tests/Unit/Public/NewsOrderingTest.php`
    - Generate random sets of news articles with various published_at dates, verify max 6 displayed in strictly descending order with most recent as featured

  - [ ]* 12.5 Write property test: UMKM WhatsApp link format
    - **Property 5: UMKM WhatsApp link format**
    - **Validates: Requirements 7.4**
    - Test file: `tests/Unit/Public/WhatsAppLinkFormatTest.php`
    - Generate random Indonesian phone formats (+62xxx, 08xxx, 62xxx, with spaces/dashes), verify output matches `https://wa.me/62{digits}`

  - [ ]* 12.6 Write property test: Budget progress bar bounds
    - **Property 6: Budget progress bar bounds**
    - **Validates: Requirements 6.2**
    - Test file: `tests/Unit/Public/BudgetProgressClampTest.php`
    - Generate random allocated (including 0) and spent amounts (including over-allocation), verify percentage clamped 0-100

  - [ ]* 12.7 Write property test: Empty state graceful rendering
    - **Property 7: Empty state graceful rendering**
    - **Validates: Requirements 5.7, 6.6, 7.7, 8.6, 9.6, 13.6**
    - Test file: `tests/Unit/Public/EmptyStateRenderTest.php`
    - For each section type with zero data, verify empty-state component renders with non-empty icon, title, and message

  - [ ]* 12.8 Write property test: Map marker category filter consistency
    - **Property 8: Map marker category filter consistency**
    - **Validates: Requirements 5.3**
    - Test file: `tests/Unit/Public/MapCategoryFilterTest.php`
    - Generate random marker sets with mixed categories, apply single filter, verify visible set is exact matching subset

  - [ ]* 12.9 Write property test: Chatbot fallback response
    - **Property 9: Chatbot fallback response**
    - **Validates: Requirements 11.5**
    - Test file: `tests/Unit/Public/ChatbotFallbackTest.php`
    - Generate random message strings (≤500 chars) not matching any FAQ, verify non-empty non-null fallback without error codes

  - [ ]* 12.10 Write property test: Graceful degradation with missing data
    - **Property 10: Graceful degradation with missing data**
    - **Validates: Requirements 14.5, 15.5**
    - Test file: `tests/Unit/Public/GracefulDegradationTest.php`
    - Generate random combinations of null optional tenant fields, verify no exceptions, no broken HTML, no raw null display

- [x] 13. Final Checkpoint
  - Run full test suite: `docker compose exec -T laravel.test php artisan test`
  - Verify Vite build succeeds: `docker compose exec -T laravel.test npm run build`
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- Property tests validate universal correctness properties from the design document
- All Blade component includes in Livewire views MUST use `@include()` syntax, NOT `<x-component>` with slots
- Use `@php ... @endphp` blocks instead of `@php(...)` inline syntax throughout
- Use `{!! json_encode(...) !!}` instead of `@json()` or `@js()` in HTML attributes
- Docker commands: `docker compose exec -T laravel.test` prefix for all artisan/npm commands

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1"] },
    { "id": 1, "tasks": ["1.2", "1.3", "1.4", "1.5", "1.6"] },
    { "id": 2, "tasks": ["1.7", "2.1", "2.5", "2.6", "2.7", "2.8", "2.9", "2.10", "2.11"] },
    { "id": 3, "tasks": ["2.2", "2.3", "2.4", "4.1"] },
    { "id": 4, "tasks": ["4.2", "4.3"] },
    { "id": 5, "tasks": ["5.1"] },
    { "id": 6, "tasks": ["5.2", "5.3", "5.4", "5.5", "5.6", "5.7", "5.8"] },
    { "id": 7, "tasks": ["7.1", "7.2", "7.3"] },
    { "id": 8, "tasks": ["8.1", "8.2", "8.3", "8.4"] },
    { "id": 9, "tasks": ["9.1"] },
    { "id": 10, "tasks": ["11.1", "11.2"] },
    { "id": 11, "tasks": ["12.1", "12.2", "12.3", "12.4", "12.5", "12.6", "12.7", "12.8", "12.9", "12.10"] }
  ]
}
```
