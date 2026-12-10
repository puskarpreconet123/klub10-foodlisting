# FoodHouse Bright-White End-User UI Redesign — Design Document

**Date:** 2026-12-10  
**Scope:** All customer-facing PHP pages (`index.php`, `checkout.php`, `my-orders.php`, `order-success.php`, `login.php`, `register.php`), shared partials (`includes/`), and customer CSS/JS (`assets/css/style.css`, `assets/css/auth.css`, `assets/js/main.js`, `assets/js/checkout.js`).

---

## 1. Intent & Why
Transform FoodHouse's customer-facing web app from its current dark-navy/amber layout into a bright, crisp white, editorial food-delivery experience inspired by Uber Eats and DoorDash—featuring high-contrast typography, clean card elevation, tactile micro-interactions, and smooth transitions across every customer touchpoint.

## 2. Goals, Non-Goals & Anti-Goals

### Goals
- **Crisp White Visual System:** Pure white (`#FFFFFF`) primary surfaces, subtle cool-gray (`#F7F8FA`) secondary backgrounds, deep charcoal (`#111827`) primary text/CTAs, and emerald (`#059669`) delivery/success accents.
- **Smooth Transitions & Micro-Interactions:** `cubic-bezier(0.16, 1, 0.3, 1)` hover lifts, spring-like button press feedback, smooth modal/drawer transitions, staggered menu card reveals, and an animated free-delivery progress bar in the cart.
- **Shared Template Partials (Approach B):** Extract duplicated header/head/cart-shell markup into `includes/` partials so all 6 customer pages share one consistent navigation bar, typography, and spacing system.
- **Responsive Mobile-First Polish:** Clean mobile drawer/sheet behavior, horizontally scrollable category pills, and thumb-friendly CTAs on narrow viewports.

### Non-Goals
- Redesigning or modifying `admin/` pages, `assets/css/admin.css`, or `assets/js/admin.js`.
- Changing backend database schemas, `api/*.php` endpoints, or authentication/order business logic.
- Introducing a Node.js/npm CSS build pipeline or external runtime UI framework dependencies.

### Anti-Goals
- Breaking existing JS DOM IDs/hooks required by `assets/js/main.js` and `assets/js/checkout.js` (e.g., `#menu-sections`, `#cat-nav`, `#search-input`, `#cart-items`, `#cart-footer`, `#modal-overlay`, `#checkout-form`).
- Leaving inline `<style>` overrides in `checkout.php`, `my-orders.php`, or `order-success.php` that clash with the shared design system.

## 3. Constraints
- **Stack:** PHP 8+, vanilla JS, self-contained CSS (`style.css`, `auth.css`) served directly by Apache/PHP (Docker & Render compatible).
- **Dynamic Config Values (Builder Call):** Always read `SITE_NAME`, `SITE_FULL_NAME`, `APP_CURRENCY`, `DELIVERY_FEE`, `FREE_DELIVERY_ABOVE`, `MIN_ORDER`, and `DELIVERY_TIME` from `includes/config.php` and `data-*` attributes on `<html>`. Never hardcode preview values (e.g., `₹499`, `25–35 min`).
- **Cart & Mode Persistence (Builder Call):** Keep `sessionStorage` (`fh_cart`) in both `main.js` and `checkout.js` for backward compatibility, and persist `fh_delivery_type` in `sessionStorage` so Delivery/Pickup selection carries from `index.php` into `checkout.php`.
- **Backend Compatibility:** All existing `data-*` attributes on `<html>`, form field names, `payment_method = 'cod'` constraint, and `api/` fetch calls must continue working identically.
- **Theme:** Bright, crisp white layout across all 6 end-user pages, including `login.php` and `register.php`.

## 4. Approaches Considered
1. **Approach A (CSS/JS Overhaul Only):** Rewrite `style.css` and `auth.css` while keeping duplicated HTML across each PHP file. *Rejected by user* in favor of cleaner shared structure.
2. **Approach B (Chosen — Shared Template Partials + Self-Contained Design-System CSS):** Extract shared customer partials into `includes/` (e.g., `includes/header.php` with configurable options like showing the Delivery/Pickup mode toggle on `index.php`), remove per-page inline `<style>` blocks in favor of a unified, token-driven `assets/css/style.css` and `assets/css/auth.css`, and rebuild the 6 customer pages cleanly around those partials.

## 5. Architecture & Visual System

### 5.1 Shared Partials (`includes/`)
- `includes/header.php`: Sticky frosted-white header (`rgba(255,255,255,0.92)` with `backdrop-filter: blur(12px)` and `1px solid #F1F5F9` bottom border).
  - **Logo Treatment (Builder Call):** Wrap `get_site_logo()` in a sleek dark rounded badge (`#111827`, `border-radius: 10px`, `padding: 4px 10px`) paired with `SITE_NAME` text so both default `logo-white.png` and admin-uploaded logos have crisp contrast on white.
  - **Scope Across Pages (Builder Call):**
    - `index.php`, `my-orders.php`, `order-success.php`: Full `includes/header.php` + `includes/footer.php` (`$showOrderModeToggle = true` only on `index.php`).
    - `checkout.php`: Minimal distraction-free `includes/header.php` (`$minimalHeader = true`: logo + "← Back to Menu" link) + `includes/footer.php`.
    - `login.php` & `register.php`: Headerless centered elevated white card on `#F7F8FA` canvas with logo badge + "← Back to Menu" link, using `assets/css/auth.css`.
- `includes/footer.php`: Updated to match the crisp white/light-gray editorial footer with clean links and subtle top border.

### 5.2 Design Tokens (`assets/css/style.css` & `assets/css/auth.css`)
- **Surfaces:** `--bg: #F7F8FA`, `--surface: #FFFFFF`, `--surface-muted: #F3F4F6`
- **Ink:** `--ink: #111827`, `--ink-muted: #6B7280`, `--ink-subtle: #9CA3AF`
- **Accents:** `--brand: #111827` (primary dark CTA), `--emerald: #059669` (free delivery / success / live status), `--amber: #F59E0B` (star ratings / promo highlight)
- **Borders & Shadows:** `--border: #E5E7EB`, `--border-subtle: #F1F5F9`, `--shadow-sm`, `--shadow-card`, `--shadow-float`
- **Motion:** `--ease-expo: cubic-bezier(0.16, 1, 0.3, 1)`, `--ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1)`

### 5.3 Page-by-Page Design
1. **`index.php` (Menu & Cart):**
   - Full-width compact editorial hero card above `.main-container` (rounded-2xl, dark overlay over `get_hero_bg()` for contrast, live `Open Now` badge, rating, `DELIVERY_TIME`, `MIN_ORDER`, `FREE_DELIVERY_ABOVE`, and a horizontal strip of active coupon copy chips if `$activeCoupons` is non-empty—replacing the separate `.info-bar` and `.coupons-banner-section`).
   - Sticky search bar (pill input) + horizontally scrollable category pills (`#cat-nav`) with active dark pill state.
   - Menu grid with clean white dish cards, subtle border, hover lift (`translateY(-4px)`), image zoom (`scale(1.05)`), and spring `+ Add` button.
   - Right sticky cart sidebar (`#cart-sidebar`) with animated **Free Delivery Progress Bar** (`FREE_DELIVERY_ABOVE` threshold), smooth quantity steppers, and crisp checkout CTA.
   - Polished item customization modal (`#modal-overlay`) with smooth scale/fade entrance.
2. **`checkout.php`:**
   - Clean 2-column grid on `#F7F8FA` background with crisp white rounded-2xl cards (`1. Delivery / Pickup & Address`, `2. Payment Method`, `Order Summary`).
   - Inline `<style>` removed and moved to `style.css` checkout section.
   - Payment method card reflects backend-supported **Cash on Delivery** (`cod`), plus promo code pill input and clear CTA button. Delivery/Pickup toggle syncs with `fh_delivery_type` and makes `#address` optional when `Pickup` is selected.
3. **`order-success.php`:**
   - Crisp white celebration/status card with animated emerald checkmark, order number pill, and 4-step live status tracker (`Confirmed` → `Preparing` → `Out for Delivery` → `Delivered`), mapping backend `pending`/`received` → Step 1, `preparing` → Step 2, `out_for_delivery` → Step 3, `delivered` → Step 4 (and a clean red banner if `cancelled`). Polls `api/orders.php?action=get_order&id=...` every 15s while active.
4. **`my-orders.php`:**
   - Clean order history cards with status pills, item breakdown, **"Track Order"** link to `order-success.php?id=...`, and empty-state illustration/CTA.
5. **`login.php` & `register.php`:**
   - Centered elevated white card on `#F7F8FA` canvas, clean link/switch between Sign In and Create Account, crisp rounded-xl inputs with focus rings, and smooth alert transitions (`assets/css/auth.css`).

## 6. Left to the Builder
- Exact CSS class naming and media-query breakpoints for mobile/tablet responsiveness.
- Ensuring `assets/js/main.js` and `assets/js/checkout.js` update the new free-delivery progress bar and segmented delivery/pickup toggle without breaking existing cart `localStorage` state.
- Verifying all PHP syntax and rendering across all 6 pages.
