# Design Document: Public Website Redesign

## Overview

This design transforms the existing functional public website of the Smart Village SaaS platform into a cinematic, premium, and modern experience. The redesign preserves the existing Laravel 12 + Livewire 3 + Tailwind CSS + Alpine.js architecture while introducing a comprehensive design system, reusable Blade component library, scroll-triggered animations, and tenant-aware dynamic branding.

The approach modifies existing Livewire components (Home, MapPage, BudgetPage, UmkmPage, ReportPage, GalleryPage, ChatbotWidget) and their corresponding Blade views, introduces a new `resources/views/components/public/` component library, extends the CSS design token system, and adds Alpine.js-powered interaction modules for animations, counters, and map interactions.

**Key Design Decisions:**
- **Modify existing components** rather than creating new ones — the Livewire component structure (Home, MapPage, etc.) is sound; only views and data loading need enhancement
- **Blade components for reusable UI** — stored in `resources/views/components/public/` following Laravel conventions, avoiding `<x-component>` with slots inside Livewire views (PHP 8.5 + Livewire 3.8 compatibility)
- **CSS custom properties for tenant branding** — already partially implemented in `layouts/public.blade.php`, extended with gradient and glassmorphism tokens
- **Alpine.js for client-side interactions** — counters, scroll reveals, lightbox, map controls — no additional JS frameworks
- **Tailwind CSS v4 with `@theme` directive** — leveraging the existing `@tailwindcss/vite` plugin setup

## Architecture

```mermaid
graph TB
    subgraph "Request Flow"
        A[Browser Request] --> B[IdentifyTenant Middleware]
        B --> C[currentTenant() bound]
        C --> D[Livewire Component]
    end

    subgraph "Livewire Components (app/Livewire/Public/)"
        D --> E[Home]
        D --> F[MapPage]
        D --> G[BudgetPage]
        D --> H[UmkmPage]
        D --> I[ReportPage]
        D --> J[GalleryPage]
        D --> K[ChatbotWidget]
    end

    subgraph "Services Layer"
        E --> L[TenantService]
        E --> M[NewsService]
        F --> N[MapService]
        G --> O[BudgetService]
        H --> P[UmkmService]
        I --> Q[ReportService]
        K --> R[ChatbotService]
    end

    subgraph "View Layer"
        E --> S[layouts/public.blade.php]
        S --> T[Blade Components - components/public/]
        S --> U[Livewire Views - livewire/public/]
    end

    subgraph "Client-Side"
        U --> V[Alpine.js Components]
        V --> W[Counter Animation]
        V --> X[Scroll Reveal]
        V --> Y[Map Controller]
        V --> Z[Lightbox]
        V --> AA[Chatbot Panel]
    end
```

### Layer Responsibilities

| Layer | Responsibility |
|-------|---------------|
| **Middleware** | Resolve tenant from domain, bind to container |
| **Livewire Components** | Load data from services, manage reactive state, pass to views |
| **Services** | Business logic, database queries, data transformation |
| **Layout (public.blade.php)** | Global structure: navbar, footer, chatbot, CSS variables, font loading |
| **Blade Components** | Reusable UI atoms/molecules with props (no slots in Livewire views) |
| **Alpine.js** | Client-side interactions: animations, counters, map, lightbox |
| **CSS (app.css)** | Design tokens via `@theme`, utility classes, keyframe animations |

## Components and Interfaces

### Livewire Components (Modified)

#### Home Component (`app/Livewire/Public/Home.php`)

```php
class Home extends Component
{
    public ?string $heroTitle = null;
    public ?string $heroVideo = null;
    public string $tenantName = '';
    public array $stats = [];
    public array $recentNews = [];
    public array $budgetSummary = [];
    public array $umkmHighlights = [];
    public array $tourismSpots = [];
    public ?float $latitude = null;
    public ?float $longitude = null;

    public function mount(): void
    {
        $tenant = currentTenant();
        // Load all homepage section data
        $this->loadHero($tenant);
        $this->loadStats($tenant);
        $this->loadRecentNews($tenant);
        $this->loadBudgetSummary($tenant);
        $this->loadUmkmHighlights($tenant);
        $this->loadTourismSpots($tenant);
        $this->latitude = (float) $tenant?->latitude;
        $this->longitude = (float) $tenant?->longitude;
    }
}
```

#### MapPage Component (`app/Livewire/Public/MapPage.php`)
No structural changes needed. The component already dispatches `category-changed` events. The view will be redesigned with floating filter panel and modern popups.

#### BudgetPage Component (`app/Livewire/Public/BudgetPage.php`)
No structural changes needed. Already loads summary, programs, and breakdown data. View redesigned with timeline, progress bars, and animated counters.

#### UmkmPage Component (`app/Livewire/Public/UmkmPage.php`)
No structural changes needed. Already supports category filtering and pagination. View redesigned with modern cards and WhatsApp CTA.

#### ReportPage Component (`app/Livewire/Public/ReportPage.php`)
No structural changes needed. Already handles file uploads, location picker, and form validation. View redesigned with modern civic-tech UI.

#### GalleryPage Component (`app/Livewire/Public/GalleryPage.php`)
Enhanced to serve as the Wisata (tourism) section with cinematic image presentation and lightbox.

#### ChatbotWidget Component (`app/Livewire/Public/ChatbotWidget.php`)
No structural changes needed. View redesigned with modern chat panel, typing indicator, and smooth animations.

### Blade Component Library (`resources/views/components/public/`)

All components use **props only** (no slots) to maintain Livewire 3.8 compatibility.

| Component | Props | Purpose |
|-----------|-------|---------|
| `section-heading.blade.php` | `$title`, `$subtitle`, `$align='center'` | Consistent section headers with Sora font |
| `stat-card.blade.php` | `$icon`, `$value`, `$label`, `$delay=0` | Animated statistic card with counter |
| `news-card.blade.php` | `$title`, `$slug`, `$image`, `$category`, `$date`, `$excerpt`, `$featured=false` | News article card |
| `umkm-card.blade.php` | `$name`, `$owner`, `$category`, `$logo`, `$description`, `$phone` | UMKM business card with WhatsApp CTA |
| `timeline-item.blade.php` | `$title`, `$date`, `$description`, `$status` | Budget timeline node |
| `progress-bar.blade.php` | `$percentage`, `$label`, `$color='green'` | Animated progress bar |
| `cta-button.blade.php` | `$href`, `$label`, `$icon=null`, `$variant='primary'` | Styled action button |
| `empty-state.blade.php` | `$icon`, `$title`, `$message` | Graceful empty state display |
| `map-card.blade.php` | `$name`, `$description`, `$category`, `$lat`, `$lng` | Map marker popup content |
| `tourism-card.blade.php` | `$image`, `$title`, `$description` | Cinematic tourism image card |
| `category-pill.blade.php` | `$label`, `$active=false`, `$value` | Filter category pill button |

### Alpine.js Components (`resources/js/public/`)

```
resources/js/public/
├── counter.js          # Animated number counting with IntersectionObserver
├── scroll-reveal.js    # Scroll-triggered fade/slide animations
├── map-controller.js   # LeafletJS map initialization and marker management
├── lightbox.js         # Image gallery lightbox with swipe navigation
├── chatbot-panel.js    # Chat panel open/close with typing indicator
└── index.js            # Barrel file registering all Alpine.data() components
```

#### Counter Component (`counter.js`)
```javascript
// Alpine.data('counter', () => ({...}))
// Uses IntersectionObserver to trigger counting animation
// Props: targetValue, duration (default 2000ms), easing
// Animates from 0 to targetValue when element enters viewport
```

#### Scroll Reveal Component (`scroll-reveal.js`)
```javascript
// Alpine.data('scrollReveal', () => ({...}))
// Uses IntersectionObserver with threshold 0.1
// Adds 'revealed' class triggering CSS transitions
// Supports delay prop for staggered animations
```

#### Map Controller Component (`map-controller.js`)
```javascript
// Alpine.data('mapController', () => ({...}))
// Initializes LeafletJS with CartoDB Positron tiles
// Loads markers from /api/map-markers endpoint
// Handles category filtering via Livewire event listener
// Renders modern styled popups
```

#### Lightbox Component (`lightbox.js`)
```javascript
// Alpine.data('lightbox', () => ({...}))
// Opens fullscreen overlay with image
// Supports keyboard navigation (arrow keys, Escape)
// Touch swipe support for mobile
// Preloads adjacent images
```

## Data Models

No database schema changes are required. The redesign consumes existing models through their established service interfaces.

### Data Flow Diagram

```mermaid
flowchart LR
    subgraph "Models"
        T[Tenant]
        N[News]
        VS[VillageStatistic]
        MM[MapMarker]
        B[Budget]
        BP[BudgetProgram]
        U[Umkm]
        UP[UmkmProduct]
        G[Gallery]
        R[Report]
        RP[ReportPhoto]
        F[Faq]
    end

    subgraph "Services"
        TS[TenantService]
        NS[NewsService]
        MS[MapService]
        BS[BudgetService]
        US[UmkmService]
        CS[ChatbotService]
        RS[ReportService]
    end

    subgraph "Livewire Components"
        H[Home]
        MP[MapPage]
        BPg[BudgetPage]
        UPg[UmkmPage]
        RPg[ReportPage]
        GPg[GalleryPage]
        CW[ChatbotWidget]
    end

    T --> TS --> H
    N --> NS --> H
    VS --> H
    MM --> MS --> MP
    B --> BS --> BPg
    BP --> BS
    U --> US --> UPg
    UP --> US
    G --> GPg
    R --> RS --> RPg
    RP --> RS
    F --> CS --> CW
```

### Key Data Structures Passed to Views

**Home Component → View:**
```php
[
    'heroTitle' => string,
    'heroVideo' => ?string,
    'tenantName' => string,
    'stats' => [['label' => string, 'value' => int, 'icon' => string], ...],
    'recentNews' => [['title', 'slug', 'excerpt', 'featured_image', 'category', 'published_at'], ...],
    'budgetSummary' => ['total_budget' => int, 'total_spent' => int, 'completion' => float],
    'umkmHighlights' => [['name', 'category', 'logo', 'product_count'], ...],
    'tourismSpots' => [['title', 'image', 'description'], ...],
    'latitude' => ?float,
    'longitude' => ?float,
]
```

**BudgetPage Component → View:**
```php
[
    'summary' => ['total_budget' => int, 'total_spent' => int, 'total_remaining' => int, 'completion_percentage' => float],
    'programs' => Collection<BudgetProgram>,
    'availableYears' => int[],
    'incomeBreakdown' => array,
    'expenseBreakdown' => array,
]
```

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Navbar link count invariant

*For any* tenant with a `navbar_config` array of N items (where N ranges from 0 to an arbitrarily large number), the rendered navbar SHALL display at most 10 links (the first 10 items from the array), and when the array is empty or null, SHALL fall back to the 6 default navigation links.

**Validates: Requirements 2.3, 15.4**

### Property 2: CSS custom property derivation from tenant branding

*For any* tenant with `primary_color` and `secondary_color` fields set to valid CSS color values, the rendered HTML `<style>` block SHALL contain CSS custom properties `--primary-color` and `--secondary-color` whose values exactly match the tenant's stored color values.

**Validates: Requirements 1.2, 15.1**

### Property 3: Statistics counter target accuracy

*For any* VillageStatistic record with non-negative integer field values (total_population, total_families, total_rt, total_rw, total_umkm), the counter animation target attribute passed to the Alpine.js counter component SHALL equal the exact source data value — no rounding, truncation, or transformation.

**Validates: Requirements 4.2**

### Property 4: News ordering invariant

*For any* set of published news articles for a tenant (regardless of count), the Berita section SHALL display at most 6 articles in strictly descending `published_at` order, with the chronologically most recent article always rendered as the featured (first) card.

**Validates: Requirements 9.1, 9.2**

### Property 5: UMKM WhatsApp link format

*For any* UMKM entry with a phone number string (in any common Indonesian format: with/without +62 prefix, with/without leading 0, with/without spaces or dashes), the generated WhatsApp deep link SHALL match the pattern `https://wa.me/{digits}` where `{digits}` is a string of only numeric characters starting with the country code `62`.

**Validates: Requirements 7.4**

### Property 6: Budget progress bar bounds

*For any* BudgetProgram with an allocated amount > 0 and any spent amount (including values exceeding the allocation), the rendered progress bar percentage SHALL be clamped between 0 and 100 inclusive. When allocated is 0, the progress SHALL display as 0%.

**Validates: Requirements 6.2**

### Property 7: Empty state graceful rendering

*For any* section type (news, UMKM, budget, tourism/gallery, map markers) where the tenant has zero data entries for that section, the rendered output SHALL contain a non-empty empty-state component (with icon, title, and message) rather than an empty container, blank space, or PHP error.

**Validates: Requirements 5.7, 6.6, 7.7, 8.6, 9.6, 13.6**

### Property 8: Map marker category filter consistency

*For any* set of map markers with mixed categories and any single category filter selection, the set of visible markers after filtering SHALL be exactly the subset of all markers whose category field matches the selected filter — no markers from other categories shall remain visible, and no matching markers shall be hidden.

**Validates: Requirements 5.3**

### Property 9: Chatbot fallback response

*For any* user message string (of valid length ≤ 500 characters) that does not match any FAQ entry in the tenant's FAQ database, the chatbot SHALL respond with a non-empty, non-null fallback message string that does not contain error codes or stack traces.

**Validates: Requirements 11.5**

### Property 10: Graceful degradation with missing optional data

*For any* combination of null/missing optional tenant fields (hero_video, logo, social media links, navbar_config), the public website layout SHALL render without throwing exceptions, without producing broken HTML (unclosed tags, missing attributes), and without displaying raw null/empty values to the user.

**Validates: Requirements 14.5, 15.5**

## Error Handling

### Component-Level Error Handling

| Scenario | Handling Strategy |
|----------|------------------|
| `currentTenant()` returns null | Render minimal layout with generic branding, no data sections |
| Service throws exception | Catch in Livewire component, render empty-state component for that section |
| Image URL returns 404 | CSS fallback background with icon placeholder (no broken image) |
| Map tile server unavailable | Display graceful error overlay on map container with retry button |
| File upload exceeds size limit | Livewire validation shows inline error, preserves form state |
| API endpoint `/api/map-markers` fails | Alpine.js catches fetch error, shows empty state in map |
| Hero video fails to load | `<video>` `onerror` handler falls back to gradient background |
| Google Fonts fails to load | `font-display: swap` ensures text remains visible with system font |

### Validation Rules (Report Form)

```php
[
    'title' => 'required|string|max:255',
    'description' => 'required|string|max:2000',
    'category' => 'required|in:infrastruktur,lingkungan,sosial,keamanan,lainnya',
    'photos' => 'array|max:3',
    'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
    'latitude' => 'nullable|numeric|between:-90,90',
    'longitude' => 'nullable|numeric|between:-180,180',
]
```

### Graceful Degradation

- **No JavaScript**: Core content remains readable (server-rendered HTML). Animations and counters show final values without animation.
- **Slow connection**: Lazy-loaded images show skeleton placeholders. Critical CSS is inlined.
- **Missing tenant data**: Each section independently checks for data availability and renders empty-state when absent.

## Testing Strategy

### Unit Tests (Example-Based)

Unit tests cover specific scenarios, edge cases, and integration points that don't benefit from randomized input generation:

| Test Area | What to Verify |
|-----------|---------------|
| Hero section conditional rendering | Video renders when hero_video set; image fallback when only title set |
| Navbar auth state | Login CTA for guests; user name + logout for authenticated users |
| Footer data binding | Contact info, administrative region, copyright with current year |
| Report form validation | Required fields, file size limits (max 2MB), max 3 photos, coordinate bounds |
| Component prop handling | Each Blade component renders correctly with various prop combinations |
| News card link generation | Each card links to correct `/berita/{slug}` URL |
| Budget summary arithmetic | Total remaining = total budget - total spent; completion percentage correct |
| Tourism card structure | Image, overlay text, title, and description all present |

### Property-Based Tests

Property-based testing is applicable to this feature for the pure logic functions (link generation, data transformation, progress calculation, counter animation targets, rendering with randomized data).

**Library:** [Pest PHP](https://pestphp.com/) with Faker-generated datasets. Each property test uses a loop of 100+ iterations with randomized inputs via `fake()` to approximate property-based testing behavior.

**Configuration:**
- Minimum 100 iterations per property test
- Each test tagged with comment: `// Feature: public-website-redesign, Property {N}: {description}`

**Properties to implement:**

| # | Property | Test File |
|---|----------|-----------|
| 1 | Navbar link count invariant | `NavbarLinkCountTest.php` |
| 2 | CSS custom property derivation | `CssCustomPropertyTest.php` |
| 3 | Statistics counter target accuracy | `StatisticsCounterTest.php` |
| 4 | News ordering invariant | `NewsOrderingTest.php` |
| 5 | WhatsApp link format | `WhatsAppLinkFormatTest.php` |
| 6 | Budget progress bar bounds | `BudgetProgressClampTest.php` |
| 7 | Empty state graceful rendering | `EmptyStateRenderTest.php` |
| 8 | Map marker category filter | `MapCategoryFilterTest.php` |
| 9 | Chatbot fallback response | `ChatbotFallbackTest.php` |
| 10 | Graceful degradation with missing data | `GracefulDegradationTest.php` |

### Integration Tests

| Test | Scope |
|------|-------|
| Homepage full render | Livewire test: mount Home component with tenant, verify all sections render |
| Map markers API | HTTP test: GET `/api/map-markers` returns correct JSON structure |
| Report submission | Livewire test: submit form, verify Report model created with photos |
| Chatbot interaction | Livewire test: send message, verify response from ChatbotService |
| Mobile responsive menu | Browser test: verify hamburger menu appears at < 768px |
| Scroll shadow on navbar | Browser test: scroll > 50px, verify shadow class added |
| Lightbox navigation | Browser test: open gallery, navigate with arrows/swipe |

### Visual/Manual Testing

- Responsive breakpoints: 320px, 375px, 768px, 1024px, 1440px, 2560px
- Lighthouse Performance audit targeting score ≥ 70 on mobile
- WCAG 2.1 AA contrast ratio verification for all text/background combinations
- Animation smoothness on low-end devices (throttled CPU in DevTools)
- Glassmorphism rendering across browsers (Chrome, Firefox, Safari)

## File Structure

```
resources/
├── css/
│   └── app.css                          # Extended with public website design tokens
├── js/
│   ├── app.js                           # Imports public/index.js
│   └── public/
│       ├── index.js                     # Registers Alpine.data() components
│       ├── counter.js                   # Animated counter component
│       ├── scroll-reveal.js             # IntersectionObserver scroll animations
│       ├── map-controller.js            # LeafletJS map initialization
│       ├── lightbox.js                  # Image gallery lightbox
│       └── chatbot-panel.js             # Chat panel interactions
├── views/
│   ├── layouts/
│   │   └── public.blade.php            # Enhanced: Sora font, extended CSS vars, smooth scroll
│   ├── components/
│   │   └── public/
│   │       ├── section-heading.blade.php
│   │       ├── stat-card.blade.php
│   │       ├── news-card.blade.php
│   │       ├── umkm-card.blade.php
│   │       ├── timeline-item.blade.php
│   │       ├── progress-bar.blade.php
│   │       ├── cta-button.blade.php
│   │       ├── empty-state.blade.php
│   │       ├── map-card.blade.php
│   │       ├── tourism-card.blade.php
│   │       └── category-pill.blade.php
│   └── livewire/
│       └── public/
│           ├── home.blade.php           # Redesigned: all homepage sections
│           ├── map-page.blade.php       # Redesigned: floating filters, modern popups
│           ├── budget-page.blade.php    # Redesigned: timeline, progress, infographic
│           ├── umkm-page.blade.php      # Redesigned: modern cards, category pills
│           ├── report-page.blade.php    # Redesigned: civic-tech form UI
│           ├── gallery-page.blade.php   # Redesigned: cinematic tourism gallery
│           ├── news-list.blade.php      # Redesigned: featured + grid layout
│           ├── news-detail.blade.php    # Redesigned: article reading experience
│           └── chatbot-widget.blade.php # Redesigned: modern chat panel
app/
├── Livewire/
│   └── Public/
│       └── Home.php                     # Enhanced: loads budget, UMKM, tourism data
tests/
├── Feature/
│   └── Public/
│       ├── HomePageTest.php
│       ├── MapPageTest.php
│       ├── BudgetPageTest.php
│       ├── UmkmPageTest.php
│       ├── ReportPageTest.php
│       ├── GalleryPageTest.php
│       └── ChatbotWidgetTest.php
└── Unit/
    └── Public/
        ├── NavbarLinkCountTest.php
        ├── WhatsAppLinkFormatTest.php
        ├── BudgetProgressClampTest.php
        ├── NewsOrderingTest.php
        └── EmptyStateRenderTest.php
```

### Naming Conventions

| Item | Convention | Example |
|------|-----------|---------|
| Blade components | kebab-case | `section-heading.blade.php` |
| Alpine.js data | camelCase | `Alpine.data('scrollReveal', ...)` |
| CSS custom properties | kebab-case with `--` prefix | `--primary-color` |
| CSS utility classes | kebab-case | `.glass-panel`, `.premium-card` |
| Livewire component classes | PascalCase | `Home`, `MapPage` |
| Livewire views | kebab-case | `home.blade.php`, `map-page.blade.php` |
| Test files | PascalCase with Test suffix | `HomePageTest.php` |
| JS modules | camelCase | `counter.js`, `scrollReveal.js` |
