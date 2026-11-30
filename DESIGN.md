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

# HRIS-SYSTEM — Modern UI/UX Design Guidelines (NEXORA HR)

**Design Philosophy:** Clean, Modern, Professional, Consistent, Accessible, and User-Centered.
**Creative North Star:** **"The Executive Ledger"** — Authoritative, calm, high-trust operational clarity where every employee record, leave entitlement, and approval state reads with financial-grade precision.

NEXORA HR rejects generic AI-generated dashboard patterns: glowing neon gradients, glassmorphism, `4px` colored side-tab borders (`border-left` stripes on cards, notification items, or toasts), decorative emoji icons, uppercase eyebrow kickers above headings, and nested 3-stat sub-boxes inside cards are prohibited across the platform.

---

## 1. Core Design Principles

Every interface must follow these principles:

1. **Simplicity** – Remove unnecessary elements, excessive decoration, and redundant information.
2. **Consistency** – Use the same typography, colors, spacing, components, and interaction patterns throughout the system.
3. **Clarity** – Make important information easy to understand and locate. Every metric or profile attribute appears once per view; every screen exposes one unmistakable primary action.
4. **Efficiency** – Minimize unnecessary clicks and steps when completing tasks.
5. **Accessibility** – Ensure the interface is usable with keyboards, assistive technologies, and different visual needs (WCAG 2.2 AA by default).
6. **Responsiveness** – Support desktop, tablet, and mobile devices seamlessly.
7. **Feedback** – Every meaningful user action must provide clear feedback.
8. **Data Accuracy** – Never display fabricated statistics, statuses, timestamps, or records. Every feature and claim must correspond to live shipped capabilities and real data.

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
- Avoid excessive gradients.
- Avoid using multiple bright colors in one section.
- Maintain sufficient text/background contrast in both themes (no hardcoded dark-only or light-only text colors).
- Use semantic colors consistently — never as decorative card themes or random icon backgrounds.
- Do not communicate status through color alone; pair color with a dot/icon and clear text label.

### 2.2 Typography

Use a modern, readable zero-latency sans-serif font stack without unnecessary external font CDN dependencies:
- **Display & UI Font:** `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` (or the native System UI Sans stack).
- **Monospace / Reference Font:** `ui-monospace, SFMono-Regular, Consolas, "Liberation Mono", Menlo, monospace` for employee codes (`EMP001`) and request IDs (`#10`).

Establish consistent typography levels:
- **Page title / Metric numeral:** `24–30px` (`1.5rem`–`1.875rem`, `700` weight, `1.2`–`1.3` line-height, `-0.015em` tracking, `text-wrap: balance`).
- **Section heading:** `18–22px` (`1.125rem`–`1.375rem`, `700` weight, `1.3` line-height).
- **Card heading:** `15–18px` (`0.9375rem`–`1.125rem`, `600`–`700` weight, `1.35` line-height).
- **Body text:** `14–16px` (`0.875rem`–`1rem`, `400`–`500` weight, `1.5` line-height, `text-wrap: pretty`, prose constrained to `60ch–70ch`).
- **Supporting text:** `12–14px` (`0.75rem`–`0.875rem`, `400`–`600` weight, `1.35`–`1.5` line-height).
- **Form labels:** `13–14px` (`0.8125rem`–`0.875rem`, `600` weight).

Rules:
- Maintain readable line height.
- Avoid excessively small descriptions.
- Use font weight to establish hierarchy.
- Avoid unnecessary uppercase text (reserve uppercase strictly for compact table `<th>` headers and summary strip labels; never place uppercase eyebrow kickers above page headings, hero headlines, or card titles).
- Do not use multiple font families without a clear reason.
- **Tabular Numerals:** Always apply `font-variant-numeric: tabular-nums` (`.tabular-nums`) to leave balances, working-day counts, percentages, dates, phone numbers, and reference IDs.
- **Prose Alignment:** Keep operational labels, checklists, and table cells left-aligned; on public entry cards where justified prose is explicitly specified (e.g., landing card summaries), use `text-align: justify; text-justify: inter-word`.

### 2.3 Spacing and Layout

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

## 3. Layout and Navigation

### 3.1 Dashboard Layout

Use a consistent application shell (`.app-shell`, `max-width: 1360px` fluid `.page-content` with `24px`–`32px` padding):

- Persistent sidebar navigation (`260px` expanded / `72px` collapsed icon rail via `#sidebarToggle`, `.sidebar-header` brand lockup).
- Sticky top navigation/header (`.app-header`, `64px` height).
- Breadcrumb navigation.
- Main content area.
- Page-specific actions.
- Responsive navigation behavior.

Admin, HR, and Employee interfaces must have appropriate navigation and server-enforced permissions.

### 3.2 Page Structure

Every page should follow a predictable hierarchy:

1. Breadcrumb navigation.
2. Page title and concise description.
3. Primary action, when applicable.
4. Key information or summary (e.g., 4-column `.emp-kpi-grid` or unified `.emp-summary-strip`).
5. Main content.
6. Supporting information and secondary actions.

Do not repeat the same information in multiple sections unless there is a clear usability reason.

### 3.3 Responsive Navigation

- **Desktop (`>= 1024px`):** Expandable/collapsible sidebar (`260px` ↔ `72px` rail), 4-column summary strips, and asymmetric 2-column workspace grids (`.emp-workspace-grid`, `.emp-profile-grid`, `.emp-apply-grid`).
- **Tablet (`< 1024px`):** Collapsible sidebar; summary strips wrap cleanly to `2×2`; 2-column operational grids stack to a single column.
- **Mobile (`< 768px`):** Off-canvas slide-over drawer (`inert` when closed, focus restored on `Escape`) or compact navigation; toolbars stack cleanly with full-width search inputs and `44px` minimum touch targets on `@media (pointer: coarse)`.
- Preserve access to important actions (such as Sign In, Help & Support, and primary workflow actions) across all screen sizes.

---

## 4. Cards and Information Presentation

Cards should be used when they improve information grouping, following a **Structural Hairline & Whisper Elevation** model (`1px solid` slate borders reinforced by subtle ambient shadows).

### Geometry & Elevation Tokens
- **Radii:** `4px` (`--radius-sm`) for micro badges & `8px` progress tracks; `6px` (`--radius-md`) for buttons, inputs, & nav items; `8px` (`--radius-lg`) for inner panels, entitlement cards, & icon badges; `12px` (`--radius-xl`) for primary `.card`, `.emp-summary-strip`, & modals; `9999px` (`--radius-full`) for status pills, filter pills, & avatars.
- **Shadows:** `--shadow-xs` (`0 1px 2px 0 rgba(15, 23, 42, 0.05)`) at rest; `--shadow-sm` on interactive hover lift; `--shadow-lg` for floating popovers/notification panels; `--shadow-xl` exclusively for modal dialogs.

Rules:
- Use consistent border radius, padding (`16px 24px` headers, `24px` bodies, `0` for full-bleed tables/lists), and elevation.
- Keep card content concise and display each metric or profile field once per screen.
- Avoid excessive card nesting and avoid placing every individual field inside a separate card.
- Use subtle `1px solid` hairline borders and whisper shadows — never thick colored `border-left` side-tab stripes.
- Maintain consistent alignment across sibling cards (`align-items: start` on grids containing independently expandable disclosures so opening one card never stretches siblings).

### Dashboard Preview Limit

For dashboard preview sections:

- Display a maximum of **three recent records** by default.
- Provide a clear **"View All"** action.
- Use dedicated pages for complete datasets.
- Avoid displaying large tables inside dashboard cards.

---

## 5. Dropdown and Expandable Content Standard

**All supplementary descriptions should use a collapsible dropdown/accordion-style interaction where appropriate.**

This applies to:
- Help and Support descriptions.
- Feature explanations.
- Policy descriptions.
- Leave type details.
- Instructions and guidance.
- Additional record information.
- Supporting explanations inside forms and cards.

### 5.1 Default Appearance

Show the essential information first.

Keep supplementary descriptions **collapsed by default** unless they are essential to completing the task.

Example:

**Forgot Password**
`[Reset Password]`

`[+]` How does password recovery work?

When expanded, display the full explanation.

### 5.2 Interaction Rules

- Prefer native HTML `<details>` and `<summary>` disclosures (non-exclusive — omit `name` when users should be able to compare sibling cards side by side; never nest heading tags inside `<summary>`).
- Use a chevron indicator (`::before` or inline SVG rotating `-90deg` closed → `0deg` open, or `0deg` → `180deg`) to communicate expand/collapse clearly.
- Clicking the heading or its associated trigger must toggle the content.
- Animate expansion subtly (e.g., `::details-content` with `interpolate-size: allow-keywords` and `transition-behavior: allow-discrete`, gated under `@media (prefers-reduced-motion: no-preference)`).
- Maintain clear visual separation between the trigger/heading and expanded content.
- Support full keyboard navigation (`Tab`, `Enter`, `Space`).
- Provide accessible expanded/collapsed state information (`<details>` handles this natively; custom triggers must manage `aria-expanded` and `aria-controls`).
- Ensure expanded content does not overflow its container.
- Use consistent behavior across all modules.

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

Do not hide critical information inside collapsed sections.

Important warnings, required instructions, current statuses, and essential form validation messages must remain visible.

---

## 6. Buttons and Actions

Establish three primary button categories (`6px` radius / `--radius-md`, `600` weight, `8px` icon-to-label gap):

**Primary (`.btn-primary`)**
- Main page action (solid Cobalt Authority `#1D4ED8` light / `#3B82F6` dark with `#FFFFFF` text).
- Examples: Save, Submit Request, Reset Password.

**Secondary (`.btn-secondary`)**
- Supporting action (neutral surface with `1px solid` slate border).
- Examples: Cancel, View Details, Open Guide.

**Destructive (`.btn-danger` / `.btn-outline-danger`)**
- Irreversible or sensitive actions (Alert Crimson `#B91C1C` light / `#F87171` dark).
- Examples: Delete, Deactivate, Revoke, Cancel Request.

Rules:
- Use clear action labels.
- Avoid ambiguous labels such as "Click Here."
- Include hover, focus (`2px solid` outline with `2px` offset), active, disabled, and loading states.
- Prevent accidental duplicate submissions (disable/lock submit controls during in-flight requests).
- Require confirmation via an accessible dialog (`role="dialog"`, `aria-modal="true"`) for destructive operations.
- **One Primary Action Rule:** Do not use multiple competing primary buttons in one action group.

---

## 7. Forms and Input Fields

All forms must prioritize clarity and error prevention (`6px` radius, `9px 12px` padding, `1px solid` slate border, Cobalt Authority focus border with soft focus ring).

Requirements:
- Visible labels (`<label for="...">` explicitly associated with every control).
- Appropriate input types (`email`, `password`, `date`, `search`, `tel`, `number`) and `autocomplete` attributes.
- Helpful placeholders only when necessary (never as a replacement for labels).
- Inline validation using `:user-invalid` and `[aria-invalid="true"]` (never bare `:invalid` painting untouched fields red) paired with live announcements (`role="alert"` or `aria-live="polite"`, such as the working-day calculator `.emp-calc-box`).
- Clear required-field indicators.
- Logical grouping of related fields.
- Appropriate date and time controls.
- Clear success and error messages.

Validation rules:
- Always validate on the server, not only in the browser.
- Preserve valid input after validation errors (never wipe an entire form on a single field error).
- Explain how to correct an invalid field.
- Never expose sensitive system errors, SQL exceptions, or stack traces to users.

---

## 8. Tables and Data Management

Use consistent, professional data tables (`.data-table`: full-width ledger layout, `12px` uppercase column headers on subtle slate surface, `14px 20px` cell padding, `1px solid` row dividers, subtle row hover, right-aligned action columns, `.tabular-nums` on numeric/date/ID cells).

Requirements:
- Search (e.g., `.emp-search-box`).
- Filtering (e.g., segmented `.emp-filter-pill` tablists with inline `.emp-filter-count` badges).
- Sorting.
- Pagination.
- Clear column headings.
- Row-level actions.
- Empty states.
- Loading states.
- Error states.

For large datasets:
- Use server-side pagination, filtering, and sorting.
- Avoid loading the entire dataset into the browser.
- Preserve filters and pagination when navigating where appropriate.
- Provide a responsive mobile presentation (stacked cards or clean horizontal scroll containers without breaking page viewport).

Avoid excessive columns and unnecessary action buttons.

---

## 9. Status and Notification Design

Use consistent dual-channel status indicators (`.badge`: `9999px` pill, `12px` `600` weight, `1px solid` semantic border, `6px` `.badge-dot` or stroke SVG icon + clear label) throughout the application.

Standard status labels:
- Pending.
- Approved.
- Rejected.
- Cancelled.
- Active.
- Inactive.
- Resolved.

Notification requirements (`.emp-notif-item` & `.rt-panel`):
- Clear title.
- Concise description.
- Relevant tabular timestamp.
- Read/unread state (Cobalt Ice `.is-unread` tint + `8px` Cobalt unread dot + inline `Mark Read` action).
- Appropriate destination when clicked.

Use toast notifications for short-lived feedback and persistent alerts for important information requiring attention.

---

## 10. Loading, Empty, and Error States

Every data-driven component must account for these four states:

**Loading**
- Skeleton screens for content loading.
- Progress indicators for longer operations.
- Avoid unnecessary layout shifts (reserve dimensions / aspect ratios).

**Empty (`.empty-state`)**
- Centered container with a muted stroke SVG icon (`36px`–`40px`), clear `16px` title, and concise explanation (`<= 45ch`) of why no records are displayed.
- Provide a relevant next action button when the user can resolve the empty state directly.
- Do not display blank tables without explanation.

**Error**
- Explain what happened in user-friendly language.
- Provide a recovery action (retry, reset filters, or contact support) when possible.
- Avoid exposing SQL errors, stack traces, and internal implementation details.

**Success**
- Confirm the completed action.
- Explain the result when necessary.
- Update relevant interface data immediately.

---

## 11. Light and Dark Mode

**Light mode must be the default for first-time users.**

Requirements:
- Provide a clear theme toggle across both public and authenticated surfaces.
- Persist the user's theme preference (`localStorage` key `nexora_theme`, synced across tabs via the `storage` event).
- Apply the selected theme consistently across every module via `[data-theme="light"]` / `[data-theme="dark"]` and synchronized `<meta name="color-scheme">` / CSS `color-scheme`.
- Prevent theme flashing (FOUC) during page initialization by applying the saved theme synchronously in `<head>`.
- Use semantic design tokens instead of hardcoded colors.
- Ensure sufficient WCAG 2.2 AA contrast in both themes.

Every component must support both themes, including:
- Forms.
- Tables.
- Modals.
- Dropdowns.
- Accordions and disclosures.
- Notifications.
- Charts.
- Tooltips.
- Sidebar and navigation.

Dark mode must be a complete, thoughtfully calibrated design variant — not simply an inverted light theme.

---

## 12. Accessibility Standards

Follow **WCAG 2.2 AA** as the accessibility target.

Requirements:
- Semantic HTML (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`, `<details>`/`<summary>`, `<dl>`, `<table>`). Keep `<nav>` `aria-label` concise without repeating "navigation" (e.g., `Primary`, `Mobile`).
- Keyboard-accessible interactions across every control, dropdown, accordion, and table filter.
- Visible focus indicators (`2px solid` Cobalt Authority `:focus-visible` outline with `2px` offset).
- Proper form labels and error associations (`aria-describedby`, `aria-invalid`, `role="alert"`).
- Accessible modal and drawer behavior (`role="dialog"`, `aria-modal="true"`, `inert` on background content or closed mobile drawers, `Escape` dismissal, and focus restoration to the triggering button).
- Appropriate ARIA attributes only when native HTML semantics are insufficient.
- Sufficient color contrast (`>= 4.5:1` normal text, `>= 3:1` large text and UI components).
- Alternative text for meaningful images (`alt=""` and `aria-hidden="true"` for decorative icons/SVGs).
- Crisp uniform `24×24` (`2px` stroke) inline SVGs via `icon()` — never raw emoji characters (`📊`, `👤`, `⚖️`, `📅`, `🔔`, `🌙`, `☀️`, `⏳`).
- Reduced-motion support.
- Do not rely exclusively on color to communicate meaning.

---

## 13. Motion and Interaction

Use subtle, purposeful animations that support orientation and feedback:

Recommended:
- `150–250ms` transitions (e.g., `cubic-bezier(0.22, 1, 0.36, 1)`) for hover states, sidebar collapse, and interactive feedback.
- Smooth accordion/disclosure expansion.
- Subtle hover feedback.
- Clear modal transitions.
- Loading indicators for asynchronous operations.
- `requestAnimationFrame`-throttled scroll handlers (no duplicate scroll listeners or layout thrashing).

Avoid:
- Excessive bouncing.
- Unnecessary animated backgrounds or heavy hero background raster images.
- Distracting transitions.
- Animations that delay user actions or hide page content at `opacity: 0` before scrolling.
- Global `animation-duration: 0.01ms !important` overrides or `content-visibility: auto` on above-the-fold/compact sections.

Respect the user's reduced-motion preference by gating spatial motion inside `@media (prefers-reduced-motion: no-preference)`.

---

## 14. HRIS-Specific Design Consistency

Apply this design standard consistently across all public and authenticated modules:

- **Public Landing & Entry Surface (Persuade Mode):** CSS-native Light/Dark hero canvas (no raster background image), unified Executive Ledger tokens, collapsed-by-default role capability dropdowns (`app/views/home/index.php`), and Login Gateway portal descriptions (`app/views/auth/login.php`).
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
- **Reports.**
- **Activity Logs and Audit Trails.**
- **DSA Laboratory.**

Admin, HR, and Employee pages must maintain the exact same design language while presenting their respective authorized workflows. Never expose developer-facing controls (such as raw `JSON API View` buttons or internal type codes) on standard Employee Workspace screens.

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

## 16. Design Quality Assurance

Before considering any page or component complete, verify:

- [ ] Consistent typography, tabular numerals, and `4px`-increment spacing.
- [ ] Correct component hierarchy (no eyebrow kickers, no side-tab `border-left` stripes, no emojis, no duplicate step numbering, one primary action per group).
- [ ] Responsive behavior across desktop (`>= 1024px`), tablet (`< 1024px`), and mobile (`< 768px`).
- [ ] Light mode default and complete Dark mode parity with WCAG 2.2 AA contrast.
- [ ] Keyboard accessibility (`Tab`, `Enter`, `Space`, `Escape`), visible `:focus-visible` outlines, and `inert` on closed drawers/backdrops.
- [ ] Clear interaction feedback (hover, focus, active, disabled, loading).
- [ ] Proper dropdown, accordion, and disclosure behavior (supplementary descriptions collapsed by default, critical info always visible).
- [ ] Loading, empty, success, and error states implemented cleanly.
- [ ] No redundant information or repeated metrics.
- [ ] No horizontal overflow at any supported viewport width.
- [ ] No fabricated records, placeholder metrics, or fake statistics.
- [ ] Correct role-based visibility backed by server-side authorization.
- [ ] Consistent behavior and visual cohesion with the rest of the application.

---

## 17. Final Design Standard

Every new feature and redesigned page must follow this guideline.

Do not redesign the entire application unnecessarily when implementing an individual feature. Reuse existing design tokens, components, and layout patterns defined in this document and its YAML token header.

Prioritize usability, clarity, accessibility, maintainability, and consistency over decorative effects.

**The goal is to make HRIS-SYSTEM feel like one cohesive, professionally designed enterprise application—not a collection of unrelated pages.**
