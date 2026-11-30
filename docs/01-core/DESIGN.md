---
name: "NEXORA HR"
description: "People. Processes. Progress. — Enterprise HRIS & Leave Management Design System"
colors:
  cobalt-authority: "#1D4ED8"
  cobalt-bright: "#2563EB"
  cobalt-deep: "#1E40AF"
  cobalt-midnight: "#172554"
  cobalt-ice: "#EFF6FF"
  cobalt-border: "#BFDBFE"
  nexora-emblem-azure: "#0066EB"
  nexora-wordmark-navy: "#04132A"
  nexora-tagline-slate: "#1E3A5F"
  operational-teal: "#0D9488"
  operational-teal-deep: "#0F766E"
  operational-teal-tint: "#F0FDFA"
  operational-teal-border: "#99F6E4"
  approval-emerald: "#15803D"
  approval-emerald-deep: "#166534"
  approval-emerald-tint: "#F0FDF4"
  approval-emerald-border: "#BBF7D0"
  review-amber: "#B45309"
  review-amber-tint: "#FFFBEB"
  review-amber-border: "#FDE68A"
  alert-crimson: "#B91C1C"
  alert-crimson-deep: "#991B1B"
  alert-crimson-tint: "#FEF2F2"
  alert-crimson-border: "#FECACA"
  notice-cerulean: "#0369A1"
  notice-cerulean-tint: "#F0F9FF"
  notice-cerulean-border: "#BAE6FD"
  cool-alabaster-canvas: "#F8FAFC"
  pure-ledger-white: "#FFFFFF"
  soft-slate-tint: "#F1F5F9"
  row-stripe-white: "#FBFDFE"
  hairline-slate-border: "#E2E8F0"
  input-slate-border: "#CBD5E1"
  slate-border-hover: "#94A3B8"
  slate-neutral-text: "#475569"
  deep-slate-ink: "#0F172A"
  charcoal-reading-slate: "#334155"
  muted-graphite-slate: "#64748B"
  nocturnal-navy-canvas: "#0B132B"
  dark-page-canvas: "#0B1120"
  dark-header-navy: "#080E20"
  dark-deep-navy: "#050B14"
  dark-navy-surface: "#1C2541"
  dark-navy-hover: "#152238"
  dark-slate-hover: "#293548"
  dark-muted-surface: "#172033"
  dark-row-stripe: "#1B2538"
  elevated-midnight-slate: "#1E293B"
  dark-slate-border: "#334155"
  dark-cobalt-focus: "#3B82F6"
  dark-cobalt-hover: "#60A5FA"
  dark-azure-accent: "#38BDF8"
  dark-emerald-text: "#4ADE80"
  dark-emerald-border: "#047857"
  dark-amber-text: "#FBBF24"
  dark-crimson-text: "#F87171"
typography:
  display:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.02em"
    fontFeature: "tnum"
  h1:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "-0.02em"
  headline:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1.375rem"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "-0.015em"
  h2:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 600
    lineHeight: 1.3
  h3:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 600
    lineHeight: 1.35
  title:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.35
    letterSpacing: "-0.01em"
  body:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.5
  body-sm:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 400
    lineHeight: 1.45
  label:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.35
    letterSpacing: "0.04em"
  micro:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.6875rem"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "0.02em"
  mono:
    fontFamily: "ui-monospace, SFMono-Regular, Consolas, 'Liberation Mono', Menlo, monospace"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.4
    fontFeature: "tnum"
rounded:
  sm: "4px"
  md: "6px"
  lg: "8px"
  xl: "12px"
  full: "9999px"
spacing:
  space-1: "4px"
  space-2: "8px"
  space-3: "12px"
  space-4: "16px"
  space-5: "20px"
  space-6: "24px"
  space-8: "32px"
  space-10: "40px"
components:
  button-primary:
    backgroundColor: "{colors.cobalt-authority}"
    textColor: "{colors.pure-ledger-white}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "9px 16px"
  button-primary-hover:
    backgroundColor: "{colors.cobalt-deep}"
    textColor: "{colors.pure-ledger-white}"
  button-secondary:
    backgroundColor: "{colors.pure-ledger-white}"
    textColor: "{colors.deep-slate-ink}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "9px 16px"
  button-secondary-hover:
    backgroundColor: "{colors.soft-slate-tint}"
    textColor: "{colors.deep-slate-ink}"
  button-danger:
    backgroundColor: "{colors.alert-crimson}"
    textColor: "{colors.pure-ledger-white}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "9px 16px"
  card-surface:
    backgroundColor: "{colors.pure-ledger-white}"
    textColor: "{colors.charcoal-reading-slate}"
    rounded: "{rounded.xl}"
    padding: "20px 24px"
  summary-strip-cell:
    backgroundColor: "{colors.pure-ledger-white}"
    textColor: "{colors.deep-slate-ink}"
    padding: "20px 24px"
  filter-pill-active:
    backgroundColor: "{colors.cobalt-authority}"
    textColor: "{colors.pure-ledger-white}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "6px 14px"
  filter-pill-inactive:
    backgroundColor: "{colors.soft-slate-tint}"
    textColor: "{colors.charcoal-reading-slate}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "6px 14px"
  notification-row-unread:
    backgroundColor: "{colors.cobalt-ice}"
    textColor: "{colors.deep-slate-ink}"
    padding: "16px 24px"
  modal-dialog:
    backgroundColor: "{colors.pure-ledger-white}"
    textColor: "{colors.charcoal-reading-slate}"
    rounded: "{rounded.xl}"
    padding: "24px"
  input-control:
    backgroundColor: "{colors.pure-ledger-white}"
    textColor: "{colors.deep-slate-ink}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "9px 12px"
  nav-item-active:
    backgroundColor: "{colors.cobalt-ice}"
    textColor: "{colors.cobalt-authority}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "9px 12px"
  status-badge-success:
    backgroundColor: "{colors.approval-emerald-tint}"
    textColor: "{colors.approval-emerald}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "3px 10px"
  status-badge-warning:
    backgroundColor: "{colors.review-amber-tint}"
    textColor: "{colors.review-amber}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "3px 10px"
  status-badge-danger:
    backgroundColor: "{colors.alert-crimson-tint}"
    textColor: "{colors.alert-crimson}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "3px 10px"
  kpi-overview-card:
    backgroundColor: "{colors.pure-ledger-white}"
    textColor: "{colors.deep-slate-ink}"
    rounded: "{rounded.lg}"
    padding: "20px"
  leave-category-card:
    backgroundColor: "{colors.cool-alabaster-canvas}"
    textColor: "{colors.deep-slate-ink}"
    rounded: "{rounded.lg}"
    padding: "20px"
---

# HRIS-SYSTEM — Modern & Responsive UI/UX Design Guidelines (NEXORA HR)

**Design Philosophy:** Clean, Modern, Professional, Mobile-First, Responsive, Adaptive, Consistent, Accessible, and User-Centered.
**Creative North Star:** **"The Executive Ledger"** — Authoritative, calm, high-trust operational clarity where every employee record, leave entitlement, and approval state reads with financial-grade precision across desktop, tablet, and mobile devices.

NEXORA HR rejects generic AI-generated dashboard patterns: glowing neon gradients, glassmorphism, `4px` colored side-tab borders (`border-left` stripes on cards, notification items, or toasts), decorative emoji icons, uppercase eyebrow kickers above headings, and nested 3-stat sub-boxes inside cards are prohibited across the platform.

---

## 1. Core & Responsive Design Principles

### 1.1 Core UI/UX Principles

Every interface must follow these principles:

1. **Simplicity** – Remove unnecessary elements, excessive decoration, and redundant information.
2. **Consistency** – Use the same typography, colors, spacing, components, and interaction patterns throughout the system.
3. **Clarity** – Make important information easy to understand and locate. Every metric or profile attribute appears once per view; every screen exposes one unmistakable primary action.
4. **Efficiency** – Minimize unnecessary clicks and steps when completing tasks.
5. **Accessibility** – Ensure the interface is usable with keyboards, mouse, touch, assistive technologies, and different visual needs (WCAG 2.2 AA by default).
6. **Responsiveness** – Support desktop, tablet, and mobile devices seamlessly.
7. **Feedback** – Every meaningful user action must provide clear feedback.
8. **Data Accuracy** – Never display fabricated statistics, statuses, timestamps, or records. Every feature and claim must correspond to live shipped capabilities and real data.

### 1.2 Core Responsive Design Principles

Every page and component must also satisfy these responsive engineering standards:

1. **Mobile-First Development** – Design for smaller screens first, then progressively enhance the layout for larger screens.
2. **Fluid Layouts** – Use flexible CSS Grid and Flexbox layouts that adapt continuously to available screen space.
3. **Content Prioritization** – Display the most important information first and progressively reveal secondary information.
4. **Consistent Experience** – Maintain the same visual identity, role workflows, and functionality across devices.
5. **Touch-Friendly Interactions** – Ensure buttons, menus, and controls are comfortable to use on touchscreens (`>= 44 × 44` CSS px).
6. **Accessible Navigation** – Support keyboard, mouse, touch, and assistive technologies at every viewport.
7. **Performance Optimization** – Avoid unnecessarily large assets, excessive rendering, and expensive interactions.
8. **No Horizontal Overflow** – Prevent unintended horizontal scrolling across the entire application.

---

## 2. Visual Design System

### 2.1 Color Palette

Use a restrained, professional color palette paired with semantic design tokens across Light Mode (`:root` / `[data-theme="light"]`) and Dark Mode (`[data-theme="dark"]`):

- **Primary (Cobalt Authority):** `#1D4ED8` light / `#3B82F6` dark (`#1E40AF` / `#60A5FA` hover, `#172554` active, `#EFF6FF` / `rgba(59, 130, 246, 0.14)` subtle tint) for primary actions, active navigation highlights, selected filter pills, progress bars, and `:focus-visible` outlines (`4.5:1+` contrast). Brand lockup pairs **Nexora Wordmark Navy** (`#04132A` light / `#F8FAFC` dark) with **Nexora Emblem Azure** (`#0066EB` light / `#38BDF8` dark).
- **Secondary (Slate Neutrals & Operational Teal):**
  - Surfaces & borders: **Cool Alabaster Canvas** (`#F8FAFC` light / `#0B132B`–`#0B1120` dark), **Pure Ledger White** (`#FFFFFF` light / `#1E293B` dark), **Soft Slate Tint** (`#F1F5F9` light / `#0F172A` dark), **Hairline Slate Border** (`#E2E8F0` light / `#334155` dark), **Input Slate Border** (`#CBD5E1` light / `#475569` dark).
  - Text ink: **Deep Slate Ink** (`#0F172A` light / `#F8FAFC` dark, `14.2:1`), **Charcoal Reading Slate** (`#334155` light / `#CBD5E1` dark, `7.6:1`), **Muted Graphite Slate** (`#64748B` light / `#94A3B8` dark, `4.6:1`).
  - Secondary operational accent: **Operational Teal** (`#0D9488`) for employee/HR portal differentiation and secondary analytical series.
- **Success (Approval Emerald):** `#15803D` on `#F0FDF4` light / `#4ADE80` on `rgba(6, 78, 59, 0.55)` dark for completed, approved, and active states.
- **Warning (Review Amber):** `#B45309` on `#FFFBEB` light / `#FBBF24` on `rgba(69, 26, 3, 0.55)` dark for pending, low-balance (`>= 75%` used), and attention-required states.
- **Danger (Alert Crimson):** `#B91C1C` on `#FEF2F2` light / `#F87171` on `rgba(69, 10, 10, 0.55)` dark for rejected, exhausted (`0` remaining), destructive, and critical error states.
- **Information (Notice Cerulean):** `#0369A1` on `#F0F9FF` light / `#38BDF8` on `rgba(8, 47, 73, 0.55)` dark for informational messages, policy notices, and system alerts.

Rules:
- Avoid excessive gradients and avoid using multiple bright colors in one section.
- Maintain sufficient text/background contrast in both themes (no hardcoded dark-only or light-only text colors).
- Use semantic colors consistently — never as decorative card themes or random icon backgrounds.
- Do not communicate status through color alone; pair color with a dot/icon and clear text label.

### 2.2 Typography & Responsive Scaling

Use a modern, readable zero-latency sans-serif font stack without unnecessary external font CDN dependencies:
- **Display & UI Font:** `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` (or the native System UI Sans stack).
- **Monospace / Reference Font:** `ui-monospace, SFMono-Regular, Consolas, "Liberation Mono", Menlo, monospace` for employee codes (`EMP001`) and request IDs (`#10`).

Establish consistent typography levels and use fluid CSS `clamp()` where appropriate:

```css
.page-title {
    font-size: clamp(1.5rem, 2vw + 1rem, 2rem);
    line-height: 1.25;
}

.section-title {
    font-size: clamp(1.125rem, 1.5vw, 1.375rem);
    line-height: 1.4;
}

.body-text {
    font-size: 0.9375rem;
    line-height: 1.6;
}
```

Typography scale reference:
- **Page title / Metric numeral:** `24–30px` (`1.5rem`–`1.875rem`, `700` weight, `1.2`–`1.3` line-height, `-0.015em` tracking, `text-wrap: balance`).
- **Section heading:** `18–22px` (`1.125rem`–`1.375rem`, `700` weight, `1.3`–`1.4` line-height).
- **Card heading:** `15–18px` (`0.9375rem`–`1.125rem`, `600`–`700` weight, `1.35` line-height).
- **Body text:** `14–16px` (`0.875rem`–`1rem`, `400`–`500` weight, `1.5`–`1.6` line-height, `text-wrap: pretty`, prose constrained to `60ch–70ch`).
- **Supporting text:** `12–14px` (`0.75rem`–`0.875rem`, `400`–`600` weight, `1.35`–`1.5` line-height).
- **Form labels:** `13–14px` (`0.8125rem`–`0.875rem`, `600` weight).

Rules:
- Maintain readable font sizes and line heights on mobile; prevent headings from overflowing and allow long titles to wrap cleanly.
- Avoid excessively small descriptions and avoid excessive text truncation (use ellipsis only when the full information remains accessible).
- Use font weight to establish hierarchy; avoid unnecessary uppercase text (reserve uppercase strictly for compact table `<th>` headers and summary strip labels; never place uppercase eyebrow kickers above page headings, hero headlines, or card titles).
- Do not use multiple font families without a clear reason.
- **Tabular Numerals:** Always apply `font-variant-numeric: tabular-nums` (`.tabular-nums`) to leave balances, working-day counts, percentages, dates, phone numbers, and reference IDs.
- **Prose Alignment:** Keep operational labels, checklists, and table cells left-aligned; on public entry cards where justified prose is explicitly specified (e.g., landing card summaries), use `text-align: justify; text-justify: inter-word`.

### 2.3 Spacing Scale

Use a consistent spacing scale based on `4px` increments:

- `4px`: Compact inline spacing.
- `8px`: Related elements.
- `12px`: Form controls and small groups.
- `16px`: Standard component spacing.
- `24px`: Section spacing.
- `32px`: Major content separation.
- `48px`: Large layout separation.

Avoid excessive empty space, inconsistent card heights, and unnecessarily large padding.

---

## 3. Responsive Layout Architecture & Navigation

### 3.1 Responsive Breakpoint Standards

Use a consistent breakpoint system throughout the application. These are design reference points, not rigid device definitions — components must adapt continuously between breakpoints.

| Device Category | Viewport Width | Layout Behavior |
|---|---:|---|
| Small Mobile | `320–374px` | Single-column, compact layout |
| Mobile | `375–767px` | Single-column, touch-optimized |
| Tablet | `768–1023px` | Adaptive navigation and flexible grids |
| Laptop | `1024–1279px` | Desktop layout with optimized spacing |
| Desktop | `1280–1535px` | Full application layout |
| Large Desktop | `1536px+` | Expanded content area with controlled maximum width |

Suggested CSS breakpoints: `320px` (Small Mobile), `480px` (Mobile), `768px` (Tablet), `1024px` (Laptop), `1280px` (Desktop), `1536px` (Large Desktop).

### 3.2 Application Shell, Page Structure & Main Content Container

Maintain a consistent application shell (`.app-shell`) with sidebar navigation, sticky top header (`.app-header`, `64px` height), breadcrumb navigation, fluid main content container (`.page-content`, `max-width: 1360px` on desktop), page-specific actions, and responsive navigation.

Every page should follow a predictable hierarchy:

1. Breadcrumb navigation.
2. Page title and concise description.
3. Primary action, when applicable.
4. Key information or summary (e.g., 4-column `.emp-kpi-grid` or unified `.emp-summary-strip`).
5. Main content.
6. Supporting information and secondary actions.

Do not repeat the same information in multiple sections unless there is a clear usability reason.

**Main Content Container Rules:**
- Use fluid widths and a controlled maximum content width (`max-width: 1360px` for operational dashboards); avoid fixed-width containers.
- Prevent content from touching viewport edges and allow sections to stack naturally on smaller screens.

| Screen | Horizontal Padding |
|---|---:|
| Small Mobile (`320–374px`) | `12–16px` |
| Mobile (`375–767px`) | `16px` |
| Tablet (`768–1023px`) | `20–24px` |
| Desktop (`1024–1535px`) | `24–32px` |
| Large Desktop (`1536px+`) | `32px` |

### 3.3 Responsive Navigation

**Desktop (`>= 1024px`)**
- Persistent sidebar (`260px` expanded ↔ `72px` collapsed icon rail via `#sidebarToggle`, `.sidebar-header` brand lockup).
- Full navigation labels, consistent icons, clear active navigation state, and expandable navigation groups where appropriate.
- Header actions visible; main content uses available horizontal space.

**Tablet (`768–1023px`)**
- Collapsible sidebar and compact navigation options.
- Flexible content columns and reduced horizontal spacing.
- Preserve access to frequently used features.

**Mobile (`< 768px`)**
- Sidebar becomes an off-canvas navigation drawer (`transform: translateX(-100%)` when closed) or compact navigation; never display desktop navigation in a compressed form.
- Header contains clear open/close navigation triggers; close the drawer after navigation when appropriate.
- Prevent background interaction (`inert` on closed drawers and background content when open), support `Escape` key and keyboard navigation, and restore focus to the trigger button.
- Preserve access to important actions (Sign In, Help & Support, primary workflow actions) across all screen sizes.

Navigation must remain consistent between Admin, HR, and Employee interfaces while respecting server-enforced permissions.

---

## 4. Responsive Grid, Cards, and Modals

### 4.1 Responsive Grid & Card System

Use CSS Grid and Flexbox instead of fixed positioning, paired with NEXORA HR's **Structural Hairline & Whisper Elevation** model (`1px solid` slate borders + subtle ambient shadows).

**Grid Behavior:**
- **Mobile (`< 768px`):** `1` column.
- **Tablet (`768–1023px`):** `2` columns when content permits (e.g., `2×2` summary strips; asymmetric workspace grids stack to `1` column when narrow).
- **Desktop (`1024–1535px`):** `2–4` columns depending on content (e.g., 4-column `.emp-kpi-grid` / `.emp-summary-strip`, 3-column `.emp-category-grid`, asymmetric `.emp-workspace-grid`).
- **Large Desktop (`1536px+`):** Expand columns only when additional columns improve readability.

**Geometry & Elevation Tokens:**
- **Radii:** `4px` (`--radius-sm`) for micro badges & `8px` progress tracks; `6px` (`--radius-md`) for buttons, inputs, & nav items; `8px` (`--radius-lg`) for inner panels, entitlement cards, & icon badges; `12px` (`--radius-xl`) for primary `.card`, `.emp-summary-strip`, & modals; `9999px` (`--radius-full`) for status pills, filter pills, & avatars.
- **Shadows:** `--shadow-xs` (`0 1px 2px 0 rgba(15, 23, 42, 0.05)`) at rest; `--shadow-sm` on interactive hover lift; `--shadow-lg` for floating popovers/notification panels; `--shadow-xl` exclusively for modal dialogs.

**Card Rules:**
- Flexible width and height with consistent border radius, padding (`16px 24px` headers, `24px` bodies on desktop, compact on mobile, `0` for full-bleed tables/lists), and elevation.
- Keep card content concise, display each metric or profile field once per screen, ensure proper text wrapping, and prevent clipped content.
- Avoid excessive card nesting, avoid placing every individual field inside a separate card, avoid unnecessarily tall cards, and avoid forcing identical heights when content differs significantly (`align-items: start` on grids containing expandable disclosures).
- Use subtle `1px solid` hairline borders and whisper shadows — never thick colored `border-left` side-tab stripes.

**Dashboard Preview Limit:**
- Display a maximum of **three recent records** by default.
- Provide a clear **"View All"** action.
- Use dedicated pages for complete datasets and compact layouts on mobile.
- Avoid forcing desktop-sized tables into small dashboard cards.

### 4.2 Responsive Modals and Dialogs

Modals (`role="dialog"`, `aria-modal="true"`, `aria-labelledby`) must adapt cleanly to the viewport:

- **Desktop:** Centered dialog with appropriate maximum width and clear separation between content and actions.
- **Tablet:** Flexible width with appropriate height constraints.
- **Mobile:** Full-width or near-full-screen dialog when appropriate, respecting device safe areas (`env(safe-area-inset-*)`), keeping primary actions accessible, and allowing modal body content to scroll independently.
- **Interaction & Focus:** Prevent background scrolling and interaction (`inert`) when open, support `Escape` dismissal where appropriate, and restore focus to the triggering element on close.
- For complex multi-field forms, use a dedicated page or drawer instead of an oversized modal.

---

## 5. Dropdown and Expandable Content Standard

**All supplementary descriptions should use a collapsible dropdown/accordion-style interaction where appropriate.**

This applies to:
- Help and Support descriptions.
- Feature explanations.
- Policy descriptions and leave type details.
- Instructions, form guidance, and frequently asked questions.
- Additional employee or record information.
- Supporting explanations inside forms and cards.

### 5.1 Default Appearance

Show the essential information first. Keep supplementary descriptions **collapsed by default** unless they are essential to completing the task.

Example:

**Forgot Password**
`[Reset Password]`

`[+]` How does password recovery work?

When expanded, display the full explanation.

### 5.2 Interaction & Mobile Rules

- Prefer native HTML `<details>` and `<summary>` disclosures (non-exclusive — omit `name` when users should be able to compare sibling cards side by side; never nest heading tags inside `<summary>`).
- Use a chevron indicator (`::before` or inline SVG rotating `-90deg` closed → `0deg` open, or `0deg` → `180deg`) to communicate expand/collapse clearly.
- Clicking the entire heading or its designated trigger must toggle the content.
- Animate expansion subtly (e.g., `::details-content` with `interpolate-size: allow-keywords` and `transition-behavior: allow-discrete`, gated under `@media (prefers-reduced-motion: no-preference)`).
- Maintain clear visual separation between the trigger/heading and expanded content.
- Support full keyboard navigation (`Tab`, `Enter`, `Space`) and accessible expanded/collapsed state (`<details>` natively; `aria-expanded` + `aria-controls` on custom triggers).
- Ensure content wraps naturally on mobile with zero clipped descriptions or horizontal overflow, and behave consistently across all modules.

### 5.3 Dropdown vs. Accordion

Use the correct component for the interaction:

| Component | Appropriate Use |
|---|---|
| Select dropdown | Choosing one or more options |
| Accordion | Expanding supplementary information |
| Disclosure | Showing or hiding additional details |
| Menu dropdown | Displaying navigation or action options |
| Combobox | Searching and selecting from options |

Do not use a `<select>` dropdown to display paragraphs of descriptive content.

### 5.4 Content Visibility

Do not hide critical information inside collapsed sections. Important warnings, required instructions, current statuses, and essential form validation messages must remain visible.

---

## 6. Buttons, Actions, and Touch Targets

Establish three primary button categories (`6px` radius / `--radius-md`, `600` weight, `8px` icon-to-label gap):

- **Primary (`.btn-primary`):** Main page action (solid Cobalt Authority `#1D4ED8` light / `#3B82F6` dark with `#FFFFFF` text) — e.g., Save, Submit Request, Reset Password.
- **Secondary (`.btn-secondary`):** Supporting action (neutral surface with `1px solid` slate border) — e.g., Cancel, View Details, Open Guide.
- **Destructive (`.btn-danger` / `.btn-outline-danger`):** Irreversible or sensitive actions (Alert Crimson `#B91C1C` light / `#F87171` dark) — e.g., Delete, Deactivate, Revoke, Cancel Request.

**Responsive Button Behavior:**

| Screen | Recommended Layout |
|---|---|
| Mobile | Full-width or stacked actions |
| Tablet | Flexible or grouped actions |
| Desktop | Inline actions where space permits |

Rules:
- Enforce a minimum touch target of **`44 × 44` CSS pixels** on touchscreens (`@media (pointer: coarse)`), with sufficient spacing between adjacent actions — without making desktop buttons excessively large just to match mobile sizing.
- Avoid placing destructive actions beside primary actions without adequate visual separation.
- Use clear action labels (avoid ambiguous labels like "Click Here") and provide accessible names (`aria-label`) on all icon-only buttons.
- Include hover, focus (`2px solid` outline with `2px` offset), active, disabled, and loading states.
- Prevent accidental duplicate submissions and require confirmation via an accessible dialog for destructive operations.
- **One Primary Action Rule:** Do not use multiple competing primary buttons in one action group.

---

## 7. Responsive Forms and Input Fields

All forms must prioritize clarity, touch ergonomics, and error prevention (`6px` radius, `9px 12px` padding, `1px solid` slate border, Cobalt Authority focus border with soft focus ring).

**Responsive Layout:**
- **Desktop:** Use two-column layouts when fields are logically related; keep labels and controls consistently aligned with clean spacing.
- **Tablet:** Reduce columns when available width becomes insufficient while maintaining readable input widths.
- **Mobile:** Use a single-column layout by default, keep labels visible above controls, make controls comfortably touchable (`>= 44px`), prevent horizontal scrolling, use appropriate mobile keyboard types (`email`, `tel`, `number`, `search`, `date`), and stack action buttons cleanly.

**Requirements & Validation Rules:**
- Visible labels (`<label for="...">` explicitly associated with every control), clear required-field indicators, logical grouping, and helpful placeholders only when necessary.
- Ensure date, time, file, and select controls work reliably on mobile devices.
- Inline validation using `:user-invalid` and `[aria-invalid="true"]` (never bare `:invalid` painting untouched fields red) paired with live announcements (`role="alert"` or `aria-live="polite"`, such as `.emp-calc-box`).
- Always validate on the server, not only in the browser; preserve valid user input after validation errors; prevent duplicate submissions; explain how to correct invalid fields; never expose SQL errors, stack traces, or sensitive system details.

---

## 8. Responsive Tables, Large Datasets, and Analytics

### 8.1 Responsive Tables and Large Datasets

Tables (`.data-table`: full-width ledger layout, `12px` uppercase column headers, `14px 20px` desktop cell padding, `1px solid` dividers, right-aligned actions, `.tabular-nums` on numeric/date/ID cells) must adapt deliberately across viewports. **Do not simply reduce table font sizes until all columns fit.**

**Adaptive Strategies:**
- **Desktop:** Full data table with search (`.emp-search-box`), filtering (`.emp-filter-pill` tablists with counts), sorting, pagination, appropriate column widths, and row-level actions.
- **Tablet:** Hide or reposition low-priority columns where appropriate, keep key identifiers and actions accessible, and use horizontal scrolling only when necessary.
- **Mobile:** Choose the presentation best suited to the dataset:
  1. **Compact record cards** where card presentation improves scannability.
  2. **Priority-column tables** for structured side-by-side comparisons.
  3. **Horizontally scrollable table containers** when tabular relationships must be preserved without breaking page viewport width.

Requirements:
- Preserve all important information and make secondary details accessible through record detail views or disclosures.
- Avoid excessive columns and unnecessary action buttons; keep filter controls usable on narrow screens.
- For large datasets, use **server-side pagination, filtering, and sorting** (never load the entire dataset into the browser) and preserve filters/pagination during navigation where appropriate.
- Always implement clear empty, loading, and error states.

### 8.2 Responsive Charts and Analytics

Charts must remain readable across all screen sizes:
- Use flexible chart containers, responsive legends, readable labels, and appropriate axis scaling.
- Ensure tooltips work with both touch and pointer interactions.
- Avoid overcrowded labels and never shrink charts to the point that information becomes unreadable.
- Provide accessible summaries or tabular alternatives for important analytical data.

---

## 9. Status, Notifications, and Responsive Feedback

Use consistent dual-channel status indicators (`.badge`: `9999px` pill, `12px` `600` weight, `1px solid` semantic border, `6px` `.badge-dot` or stroke SVG icon + clear label) throughout the application:
- Standard labels: `Pending`, `Approved`, `Rejected`, `Cancelled`, `Active`, `Inactive`, `Resolved`.

**Notification & Feedback Requirements (`.emp-notif-item`, `.rt-panel`, toasts, banners):**
- Clear title, concise description, relevant tabular timestamp, read/unread state (Cobalt Ice `.is-unread` tint + `8px` unread dot + inline `Mark Read`), and appropriate destination when clicked.
- Use temporary toast notifications for routine short-lived feedback and persistent alerts for important unresolved issues.
- Adapt cleanly to narrow screens: never cover primary navigation or critical controls, wrap text cleanly with zero overflow, provide clear dismissal controls, and support screen readers (`role="status"` / `role="alert"`).

---

## 10. Loading, Empty, and Error States

Every data-driven component must account for all four states across desktop, tablet, and mobile:

- **Loading:** Skeleton screens for content loading, progress indicators for longer operations, and reserved dimensions/aspect ratios to prevent cumulative layout shifts (CLS).
- **Empty (`.empty-state`):** Centered container with muted stroke SVG icon (`36px`–`40px`), clear `16px` title, concise explanation (`<= 45ch`) of why no records are displayed, and a relevant next action button — never blank tables without explanation.
- **Error:** User-friendly explanation of what happened and a recovery action (retry, reset filters, contact support) — never SQL errors, stack traces, or internal implementation details.
- **Success:** Confirm the completed action, explain the result when necessary, and update relevant interface data immediately.

---

## 11. Light and Dark Mode (All Viewports)

**Light mode must be the default for first-time users.**

Requirements:
- Provide a clear theme toggle across both public and authenticated surfaces.
- Persist the user's theme preference (`localStorage` key `nexora_theme`, synced across tabs via the `storage` event) and apply it synchronously in `<head>` to prevent FOUC.
- Apply `[data-theme="light"]` / `[data-theme="dark"]` consistently with synchronized `<meta name="color-scheme">` and CSS `color-scheme`.
- Use semantic design tokens instead of hardcoded colors and maintain WCAG 2.2 AA contrast at every breakpoint.
- Dark mode must be a complete, calibrated design variant — not an inverted light theme — and **changing the viewport size or orientation must never break the currently selected theme**.
- Every component must support both themes responsively: forms, tables, modals, dropdowns, accordions/disclosures, notifications, charts, tooltips, and sidebar/navigation.

---

## 12. Accessibility Standards

Target **WCAG 2.2 AA** across all viewports and input modalities:

- Semantic HTML (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`, `<details>`/`<summary>`, `<dl>`, `<table>`) with logical heading hierarchy and concise `<nav>` `aria-label` values (e.g., `Primary`, `Mobile`).
- Full keyboard navigation across controls, drawers, modals, dropdowns, accordions, and table filters, with visible `:focus-visible` outlines (`2px solid` Cobalt Authority, `2px` offset).
- Proper form labels, `aria-describedby`, `aria-invalid`, and live region announcements (`role="alert"` / `aria-live="polite"`).
- Accessible modals and drawers (`role="dialog"`, `aria-modal="true"`, `inert` on closed drawers/background content, `Escape` dismissal, focus restoration).
- Sufficient color contrast (`>= 4.5:1` normal text, `>= 3:1` large text and UI components) and zero reliance on color alone.
- Alternative text for meaningful images (`alt=""` + `aria-hidden="true"` on decorative icons/SVGs) and uniform `24×24` (`2px` stroke) inline SVGs via `icon()` — never emoji characters (`📊`, `👤`, `⚖️`, `📅`, `🔔`, `🌙`, `☀️`, `⏳`).
- Reduced-motion support (`@media (prefers-reduced-motion: no-preference)`).
- **Browser Zoom & Text Resizing:** Test layouts at **200% zoom** and ensure all content remains usable without unnecessary horizontal scrolling.

---

## 13. Motion, Interaction, and Performance Optimization

### 13.1 Subtle, Purposeful Motion
- Use `150–250ms` transitions (e.g., `cubic-bezier(0.22, 1, 0.36, 1)`) for hover feedback, sidebar collapse, modal transitions, and smooth accordion/disclosure expansion.
- Throttle scroll handlers via `requestAnimationFrame` (no duplicate scroll listeners or layout thrashing).
- Avoid excessive bouncing, unnecessary animated backgrounds, distracting transitions, animations that delay user actions, hiding content at `opacity: 0` before scrolling, or global `animation-duration: 0.01ms !important` overrides.
- Gate spatial animations inside `@media (prefers-reduced-motion: no-preference)`.

### 13.2 Performance & Rendering Optimization
- Optimize and appropriately size images (explicit `width`/`height`, `decoding="async"`, `loading="lazy"` for below-the-fold images only; keep hero canvases CSS-native with no heavy hero raster background).
- Load only the CSS and JavaScript required by the current page and avoid unnecessary client-side JavaScript.
- Use efficient CSS Grid/Flexbox layouts and prevent cumulative layout shifts (CLS).
- Reserve `content-visibility: auto` strictly for large lists/feeds — never on above-the-fold or compact sections.
- For data-intensive HRIS modules, prioritize efficient **server-side pagination, filtering, and query processing** over purely client-side optimizations; avoid rendering excessively large datasets in the DOM.

---

## 14. HRIS-Specific Design Consistency

Apply both the visual and responsive standards consistently across all public and authenticated modules while preserving role-specific workflows and authorization across every device:

- **Public Landing & Entry Surface (Persuade Mode):** CSS-native Light/Dark hero canvas, unified Executive Ledger tokens, collapsed-by-default role capability dropdowns (`app/views/home/index.php`), and Login Gateway portal descriptions (`app/views/auth/login.php`).
- **Authentication and Account Recovery:** Role-scoped login gateway, clean credential modals (`Need login help? Help & Support`), Email OTP verification, and Help & Support Hub (`/auth/help`, `/auth/forgot-password`, `/auth/otp-help`, `/auth/support/report`, `/auth/support/track`).
- **HR Dashboard & Admin Governance.**
- **Employee Dashboard** (4-card `.emp-kpi-grid`, 3-card `.emp-category-grid`, asymmetric `.emp-workspace-grid` respecting the 3-record preview limit).
- **Employee Management.**
- **Department Management.**
- **Position Management.**
- **Leave Management** (including live working-day calculator `.emp-calc-box` and accessible cancellation modal `#cancelLeaveModal`).
- **Leave Balances** (unified 4-cell `.emp-summary-strip` and distilled `.emp-entitlement-card` grid).
- **Leave History.**
- **Notifications** (real-time WebSocket `.rt-panel` and inbox `.emp-notif-item`).
- **Help and Support** (authenticated employee/HR ticket triage and confidential complaint isolation).
- **Reports and Analytics.**
- **Activity Logs and Audit Trails.**
- **DSA Laboratory.**

Never expose developer-facing controls (such as raw `JSON API View` buttons or internal type codes) on standard Employee Workspace screens.

---

## 15. Security and UX Integration

UI improvements must never replace backend security:

- Hide unavailable actions based on permissions, but always enforce RBAC authorization server-side.
- Never trust client-side role checks or hidden form fields.
- Protect state-changing forms and actions with CSRF tokens and server-side validation.
- Do not expose private employee information or confidential support notes through interface previews.
- Confirm sensitive and destructive operations explicitly.
- Avoid exposing internal identifiers, database errors, or confidential data unnecessarily.
- Do not reveal whether an account exists during password recovery or pre-login support requests.
- Keep security-related errors informative without disclosing sensitive implementation details.

---

## 16. Quality Assurance & Responsive Testing Matrix

### 16.1 Responsive Testing Matrix

Every major page must be verified across the following viewport profiles (using actual devices when possible, not only browser DevTools):

| Device Profile | Resolution |
|---|---|
| Small Mobile | `320 × 568` |
| Standard Mobile | `375 × 812` |
| Large Mobile | `430 × 932` |
| Small Tablet | `768 × 1024` |
| Large Tablet | `1024 × 1366` |
| Laptop | `1366 × 768` |
| Desktop | `1440 × 900` |
| Large Desktop | `1920 × 1080` |

Also verify:
- Portrait and landscape orientations.
- Browser zoom at **200%**.
- Light and Dark themes.
- Keyboard navigation and touch interactions.
- Long text, edge-case strings, and unusually large datasets.
- Loading, empty, and error states.
- Mobile drawer and modal behavior.

### 16.2 Design & Responsive Acceptance Criteria

A page or component is not complete until it passes every check:

- [ ] No unintended horizontal overflow at any supported viewport width or 200% zoom.
- [ ] No clipped, overlapping, or truncated-without-access content.
- [ ] Consistent typography, tabular numerals, and `4px`-increment spacing.
- [ ] Correct component hierarchy (no eyebrow kickers, no side-tab `border-left` stripes, no emojis, no duplicate step numbering, one primary action per group).
- [ ] Navigation works smoothly at every breakpoint (persistent desktop sidebar, collapsible tablet, off-canvas mobile drawer).
- [ ] Cards, grids, and dashboard previews (max 3 records) adapt appropriately across viewports.
- [ ] Buttons and inputs are touch-friendly (`>= 44 × 44` CSS px on touch) and forms remain usable on mobile.
- [ ] Tables have an appropriate small-screen presentation without shrinking font sizes to unreadable levels.
- [ ] Dropdowns, accordions, and disclosures work cleanly (supplementary descriptions collapsed by default, critical info always visible, natural mobile wrapping).
- [ ] Modals fit within the viewport with safe-area support, internal scrolling, and focus restoration.
- [ ] Charts and analytics remain readable with accessible summaries or tabular alternatives.
- [ ] Light mode default and complete Dark mode parity with WCAG 2.2 AA contrast across all viewports.
- [ ] Keyboard navigation (`Tab`, `Enter`, `Space`, `Escape`), visible `:focus-visible` outlines, `inert` backdrops, and screen-reader labels verified.
- [ ] Loading, empty, success, and error states are responsive and clear.
- [ ] No redundant information, fabricated records, or lost functionality on smaller screens.
- [ ] Correct role-based visibility backed by server-side authorization.

---

## 17. Final Implementation Standard

Every new page, module, component, and redesigned feature must follow this guideline. Do not redesign the entire application unnecessarily when implementing an individual feature.

**Development Workflow Requirements:**

1. Inspect the existing page, stylesheets, and components before modifying them.
2. Reuse the established design tokens (YAML frontmatter + CSS variables), components, and layout patterns.
3. Implement mobile-first responsive layouts.
4. Use CSS Grid, Flexbox, fluid sizing (`clamp()`), and appropriate media queries.
5. Avoid hardcoded dimensions that prevent adaptation.
6. Preserve existing business logic, server-side authorization, and data integrity.
7. Test all relevant viewport sizes from the Responsive Testing Matrix.
8. Verify accessibility (WCAG 2.2 AA, keyboard, 200% zoom) and both Light and Dark themes.
9. Fix responsive and visual issues before marking the feature complete.
10. **Do not claim responsive implementation is complete without actual testing evidence.**

Prioritize usability, clarity, accessibility, maintainability, and consistency over decorative effects.

**Final Goal:** Deliver a cohesive, professionally designed enterprise HRIS application that feels natural and fully functional on desktop, tablet, and mobile devices — not a collection of unrelated pages or a desktop interface squeezed onto a smaller screen.
