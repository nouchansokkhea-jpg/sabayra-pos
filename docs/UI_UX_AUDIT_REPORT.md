# SABAYRA — UI/UX Audit Report & Design System Blueprint

**Audit Date:** 2026-12-05  
**Scope:** Full frontend UI/UX audit across all 118 Blade views, layouts, components, CSS/Tailwind config, and JS build assets (`e:\menuhub`).

---

## 1. Executive Audit Summary

SABAYRA has rich multi-sector SaaS, POS, KDS, QR ordering, AI, and payment capabilities, but rapid feature growth introduced visual, interaction, structural, and accessibility inconsistencies across modules:

1. **Fragmented Theme & Color System**
   - `layouts/business.blade.php` forces dark mode (`class="dark"`), `layouts/admin.blade.php` mixes light canvas with an always-dark sidebar and omits `dark` class on `<html>`, `layouts/guest.blade.php` uses an indigo/violet radial background (`#201a45`), and `layouts/app.blade.php` renders generic Breeze styling.
   - `auth/confirm-password.blade.php` and `auth/verify-email.blade.php` lack the card container wrapper, rendering low-contrast gray text directly over dark background.
   - Primary buttons alternate between orange (`orange-600`), emerald (`emerald-600`), deep navy (`#0F1E3A`), dark slate (`slate-900`), amber (`amber-500`), and Breeze indigo (`indigo-500`), while `staff/index.blade.php` hardcodes dark-only styling.
   - Multiple views use non-existent Tailwind v3 classes (`bg-gray-750`, `hover:bg-gray-750/50`, `shadow-xs`, `backdrop-blur-xs`, `py-0.2`), leaving dark-mode table headers and card shadows unstyled.

2. **Duplicated UI Code & Missing Design Primitives**
   - Flash banners are duplicated across 20+ views even though `layouts/business.blade.php` renders them.
   - Stat cards are copy-pasted in 10+ views instead of reusing `<x-stat-card>`.
   - Modals are copy-pasted with raw `fixed inset-0` overlays in 9 views (missing Escape/focus-trapping/scrollable viewports) instead of reusing an accessible `<x-modal>`.
   - Missing reusable `<x-icon>`, `<x-card>`, `<x-page-header>`, `<x-breadcrumbs>`, `<x-empty-state>`, `<x-alert>`, `<x-skeleton>`, `<x-select>`, `<x-textarea>`, and `<x-toast-container>`.

3. **Inconsistent Iconography**
   - Views mix Heroicon inline SVGs (sizes ranging `w-3.5` to `w-8`, varied stroke/fill), Flaticon CDN icons (`welcome.blade.php`), HTML entities (`&times;`, `&rarr;`), and OS emojis (`🛡️`, `✨`, `🍽️`, `🛍️`, `🛵`, `💵`, `⚠️`, `📦`, `👑`) within single pages.

4. **Overcrowded Dashboard & Conflicting Workflows**
   - `business/dashboard.blade.php` stacks 5 dense blocks (10–12 overlapping KPI/stats boxes, developer SSH/LAN tunnel modal hints) before reaching analytics trends.
   - `orders/show.blade.php` lacks `<x-slot name="heading">` (topbar says `"Dashboard"`), and displays conflicting Proof Review vs manual `Update Payment` dropdown forms simultaneously when proofs await review.
   - `suppliers/index.blade.php` has a non-functional `+ New Purchase Order` button (`addPo` modal missing).
   - `analytics/index.blade.php` hardcodes `width: 75%` category progress bars.
   - `templates/index.blade.php:12` renders literal `/{ $business->slug }`.
   - `staff/index.blade.php:406` uses `:value` instead of `x-model` on status `<select>`.
   - `kitchen/index.blade.php` and `layouts/guest.blade.php` double-load Alpine CDN on top of Vite's `Alpine.start()`; `reports/index.blade.php` double-loads Chart.js CDN.
   - `help/index.blade.php` uses `x-collapse` without the Alpine Collapse plugin installed.

5. **POS & Public Storefront UX Bugs**
   - `pos/index.blade.php`: `addToCartDirect()` ignores `discount_price`, missing customer phone/notes/discount controls for standard businesses, `scanStatus` shows emerald styling on errors, and mobile cart bar stays shown even when empty.
   - `public/menu.blade.php`: `:style="app()->getLocale()"` throws JS `ReferenceError`, `grid`/`minimal` layouts bypass `brandFilter`/`inStockOnly`, `addItemToCart()` omits selected addon prices from subtotal calculation, cart lacks `+/-` quantity steppers, and `Open Now` status badge is hardcoded.

6. **Forms, Loading/Empty States, Accessibility & Khmer Support**
   - Blocking `alert()` / `confirm()` dialogs appear across POS, storefront checkout, AI tools, and destructive delete actions.
   - Missing `@error` inline validation on product, category, inventory, plan, and auth inputs; unlabelled `<select>`/`<input>` controls (`for`/`id`/`aria-label`); missing `focus-visible` states; missing `prefers-reduced-motion` handling; missing `<x-input>` / `.font-khmer` class on several Khmer inputs.

---

## 2. Target SABAYRA Design System Specification

### Color Tokens
- **Brand Primary**: `#F97316` (`brand-500` / hover `#EA580C` `brand-600`)
- **Brand Secondary**: `#F59E0B` (`amber-500`)
- **Brand Dark / Sidebar Navy**: `#0F172A` (`slate-900` / `#0B1120` deep canvas)
- **Light Surface Tokens**: Canvas `#F8FAFC` (`slate-50`), Card `#FFFFFF`, Text `#0F172A`, Secondary Text `#64748B`, Border `#E2E8F0`
- **Dark Surface Tokens**: Canvas `#0B1120` / `#0F172A`, Card `#1E293B` (`slate-800`), Text `#F8FAFC`, Secondary Text `#94A3B8`, Border `#334155`
- **Semantic Status**: Success `#10B981`, Warning `#F59E0B`, Danger `#EF4444`, Info `#3B82F6`

### Typography
- **English**: `Inter`, system sans fallback
- **Khmer**: `Kantumruy Pro`, `Noto Sans Khmer`, `Battambang` with `line-height: 1.65` and gentle letter-spacing preventing subscript/vowel clipping
- **Tabular Monospace**: UI monospace with `font-feature-settings: "tnum" 1, "zero" 1` for USD & KHR amounts and order codes

### Iconography
- Unified `<x-icon name="..." size="xs|sm|md|lg|xl" />` built with valid **Lucide SVG** paths (`stroke="currentColor"`, `stroke-width="2"`, round caps/joins, `24x24` viewBox).

### Micro-Interactions & Accessibility
- 120–180ms button states, 150–200ms dropdown transitions, 180–250ms modal transitions; zero heavy layout-shifting animation during POS checkout.
- Global `:focus-visible` ring in brand orange `#F97316` and full `@media (prefers-reduced-motion: reduce)` support.
- Semantic HTML landmarks (`<header>`, `<nav>`, `<main id="main-content">` with skip link), ARIA attributes (`aria-current="page"`, `aria-expanded`, `role="dialog"`, `role="alert"`), and minimum 40–44px interactive touch targets on mobile.
