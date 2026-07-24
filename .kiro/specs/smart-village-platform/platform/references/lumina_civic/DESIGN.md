---
name: Lumina Civic
colors:
  surface: '#f8f9ff'
  surface-dim: '#cbdbf5'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eff4ff'
  surface-container: '#e5eeff'
  surface-container-high: '#dce9ff'
  surface-container-highest: '#d3e4fe'
  on-surface: '#0b1c30'
  on-surface-variant: '#3e4a3d'
  inverse-surface: '#213145'
  inverse-on-surface: '#eaf1ff'
  outline: '#6e7b6c'
  outline-variant: '#bdcaba'
  surface-tint: '#006e2d'
  primary: '#006b2c'
  on-primary: '#ffffff'
  primary-container: '#00873a'
  on-primary-container: '#f7fff2'
  inverse-primary: '#62df7d'
  secondary: '#565e74'
  on-secondary: '#ffffff'
  secondary-container: '#dae2fd'
  on-secondary-container: '#5c647a'
  tertiary: '#535f58'
  on-tertiary: '#ffffff'
  tertiary-container: '#6b7770'
  on-tertiary-container: '#f5fff7'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#7ffc97'
  primary-fixed-dim: '#62df7d'
  on-primary-fixed: '#002109'
  on-primary-fixed-variant: '#005320'
  secondary-fixed: '#dae2fd'
  secondary-fixed-dim: '#bec6e0'
  on-secondary-fixed: '#131b2e'
  on-secondary-fixed-variant: '#3f465c'
  tertiary-fixed: '#d9e6dd'
  tertiary-fixed-dim: '#bdcac1'
  on-tertiary-fixed: '#131e19'
  on-tertiary-fixed-variant: '#3e4943'
  background: '#f8f9ff'
  on-background: '#0b1c30'
  surface-variant: '#d3e4fe'
typography:
  display-lg:
    fontFamily: Sora
    fontSize: 48px
    fontWeight: '700'
    lineHeight: '1.1'
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Sora
    fontSize: 32px
    fontWeight: '600'
    lineHeight: '1.2'
    letterSpacing: -0.01em
  headline-lg-mobile:
    fontFamily: Sora
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.2'
  headline-md:
    fontFamily: Sora
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.3'
  headline-sm:
    fontFamily: Sora
    fontSize: 18px
    fontWeight: '600'
    lineHeight: '1.4'
  body-lg:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '400'
    lineHeight: '1.6'
  body-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: '1.6'
  body-sm:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: '1.5'
  label-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '600'
    lineHeight: '1'
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '500'
    lineHeight: '1'
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  base: 8px
  container-padding: 32px
  gutter: 24px
  sidebar-width: 280px
  max-content-width: 1440px
---

## Brand & Style

The design system is engineered for a premium Smart Village Super Admin platform, balancing the authority of civic governance with the agility of high-growth technology. The brand personality is **visionary, dependable, and sophisticated**, designed to evoke a sense of "technological stewardship" over community infrastructure.

The aesthetic fuses **Modern Corporate** reliability with **Lightweight Glassmorphism**. It draws inspiration from industry-leading developer tools, utilizing high-contrast transitions between a focused navigation environment and an expansive, airy content workspace. The visual language prioritizes clarity and data density without sacrificing the elegance of a luxury digital product.

## Colors

The palette is anchored by **Modern Emerald Green**, symbolizing growth and sustainable infrastructure. This is complemented by a deep **Slate Navy** for structural elements and a sophisticated neutral scale.

- **Primary Emerald:** Used for primary actions, success states, and brand-defining accents.
- **Secondary Navy:** Reserved for the high-contrast sidebar and deep text hierarchies.
- **Tertiary Mint:** A soft background wash used to distinguish subtle UI sections or active states.
- **Surface Strategy:** The dashboard utilizes a dual-surface approach. The navigation (sidebar) uses a dark "Obsidian" theme to create focus, while the main workspace uses a "Pure Light" theme with subtle greys (#F8FAFC) to minimize cognitive load during long sessions.

## Typography

This design system utilizes a dual-font strategy to differentiate between branding and utility. 

**Sora** is the display typeface, chosen for its geometric, futuristic character. It is used exclusively for headlines and key data points to provide a distinct "smart city" identity. 

**Inter** is the workhorse for all body copy, labels, and interface elements. It ensures maximum legibility for complex data tables and administrative controls. High-value data metrics should use a medium weight in Sora to stand out as primary information units.

## Layout & Spacing

The layout follows a **Fixed-Fluid hybrid grid**. The sidebar remains fixed at 280px to maintain navigation consistency, while the main content area utilizes a fluid 12-column grid system with a maximum width cap of 1440px to prevent excessive line lengths on ultra-wide monitors.

Spacing is governed by a **linear 8px scale**. Generous whitespace (32px container padding) is used to separate high-level modules, while tighter 16px or 24px gutters are used within data-heavy cards. 

**Breakpoints:**
- **Desktop (1440px+):** Full 12-column visibility.
- **Tablet (768px - 1024px):** Sidebar collapses to an icon-only rail; grid shifts to 6 columns.
- **Mobile (<768px):** Sidebar moves to a bottom-sheet or hamburger menu; margins reduce to 16px.

## Elevation & Depth

Depth is conveyed through **Tonal Layering** and **Deep Ambient Shadows**. 

1.  **The Canvas:** The bottom-most layer, #F8FAFC.
2.  **The Surface (Cards):** Pure white (#FFFFFF) with a 1px border (#E2E8F0) and a very soft, multi-layered shadow (0 10px 15px -3px rgba(0,0,0,0.05)).
3.  **The Float (Overlays/Modals):** These use **Glassmorphism**. A semi-transparent white (rgba(255,255,255,0.8)) with a 12px backdrop-blur and a slightly more pronounced shadow.
4.  **The Focus (Sidebar):** Deep Navy (#020617) creates a stark visual separation, acting as a "frame" for the content.

Shadows should be "tinted" with a hint of the secondary Navy color to maintain a professional, cohesive look, avoiding muddy grey-blacks.

## Shapes

The design system adopts a **"Large Softness"** philosophy. Standard UI components (buttons, inputs) use a 12px (0.75rem) radius. Large containers and dashboard cards use a **24px radius** to evoke a friendly, modern consumer-electronics feel.

Small interactive elements like tags or chips should use a fully pill-shaped (100px) radius to distinguish them from structural cards.

## Components

### Buttons
- **Primary:** Emerald to Green gradient (#16a34a to #22c55e) with white text. High-radius (12px).
- **Secondary:** Transparent with a 1px slate-200 border. Subtle hover lift effect.
- **Ghost:** No border, emerald text. Used for low-priority actions.

### Cards
Cards are the primary data containers. They must feature a 24px corner radius, a 1px #F1F5F9 border, and a subtle "Deep Ambient" shadow. Headers within cards should have a divider line only if the card contains a complex data table.

### Input Fields
Inputs use a light-grey background (#F1F5F9) that transitions to white with an emerald border on focus. Icons should be used within the input (leading position) to provide visual context for civic data (e.g., GPS icons for location, user icons for residents).

### Data Visualizations
Charts should utilize the primary Emerald Green as the main data line, with secondary accents in soft violet or amber for comparison. Gradients should be used under area charts to maintain the futuristic "Lumina" aesthetic.

### Status Indicators
- **Active/Online:** Solid Emerald circle with a subtle pulse animation.
- **Alert:** Amber with soft glow.
- **Critical:** Rose with high-contrast text.