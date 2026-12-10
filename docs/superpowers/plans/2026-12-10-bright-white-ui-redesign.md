# FoodHouse Bright-White End-User UI Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign all six customer-facing PHP pages (`index.php`, `checkout.php`, `my-orders.php`, `order-success.php`, `login.php`, `register.php`) with a bright, crisp white Uber Eats / DoorDash-inspired design system, shared `includes/` partials, and smooth transitions.

**Architecture:** Extract shared header/footer partials into `includes/header.php` and `includes/footer.php`, consolidate all customer styles (removing per-page inline `<style>` blocks) into token-driven `assets/css/style.css` and `assets/css/auth.css`, and update `assets/js/main.js`, `assets/js/checkout.js`, and the six PHP views while preserving all backend API contracts and `sessionStorage` cart keys.

**Tech Stack:** PHP 8+, vanilla JavaScript, self-contained CSS3 (no Node/npm build step).

**Spec:** [docs/superpowers/specs/2026-12-10-bright-white-ui-redesign-design.md](../../specs/2026-12-10-bright-white-ui-redesign-design.md)

## Global Constraints
- Never modify `admin/`, `assets/css/admin.css`, `assets/js/admin.js`, `api/*.php`, or database schemas.
- Always read `SITE_NAME`, `SITE_FULL_NAME`, `APP_CURRENCY`, `DELIVERY_FEE`, `FREE_DELIVERY_ABOVE`, `MIN_ORDER`, and `DELIVERY_TIME` from `includes/config.php` / `data-*` attributes; never hardcode preview values.
- Keep `sessionStorage` key `fh_cart` in both `assets/js/main.js` and `assets/js/checkout.js`; persist delivery/pickup mode in `sessionStorage` key `fh_delivery_type`.
- Preserve all existing `data-*` attributes, form field names, `payment_method = 'cod'` constraint, and JS DOM IDs (`#menu-sections`, `#cat-nav`, `#search-input`, `#cart-items`, `#cart-footer`, `#modal-overlay`, `#checkout-form`, etc.).
- Zero external CSS/JS framework CDNs or build tools; all styles live in `assets/css/style.css` and `assets/css/auth.css`.

## Review Focus
- **Pickup mode at checkout:** If `fh_delivery_type === 'pickup'`, `#address` must not block form submission in `checkout.js`.
- **Logo contrast on white:** `get_site_logo()` must render inside a `#111827` rounded badge so dark-maroon or white-on-transparent logos remain legible on `#FFFFFF`.
- **Cancelled & terminal orders on `order-success.php`:** `cancelled` orders must show a clear red cancelled banner instead of the 4-step tracker, and polling must stop on `delivered` or `cancelled`.
- **Free-delivery progress bar accuracy:** Progress percentage and remaining amount must calculate against `FREE_DELIVERY_ABOVE` from `data-free-delivery-above`, not a hardcoded number.
- **Mobile viewport (< 640px):** Header, category pills, and cart drawer/floating button must not overflow horizontally (`overflow-x: clip`).

---

### Task 1: Shared Customer Partials (`includes/header.php` & `includes/footer.php`)

**Files:**
- Create: `includes/header.php`
- Modify: `includes/footer.php`

**Interfaces:**
- Produces `includes/header.php` reading optional `$headerOptions = ['minimal' => bool, 'showOrderModeToggle' => bool, 'user' => array|null]` (defaults: `minimal = false`, `showOrderModeToggle = false`, `user = null`).
- Produces `includes/footer.php` with crisp white/light-gray editorial footer markup.

- [ ] **Step 1: Create `includes/header.php`**
  - Render `<header class="site-header<?= $minimal ? ' site-header--minimal' : '' ?>">`.
  - Left: `<a href="<?= SITE_URL ?>/index.php" class="logo">` containing `<span class="logo-badge"><img src="<?= escHtml(get_site_logo()) ?>" alt="<?= escHtml(SITE_NAME) ?>"></span>` and `<span class="logo-meta"><strong><?= escHtml(SITE_NAME) ?></strong><small><?= escHtml(DELIVERY_TIME) ?></small></span>`.
  - Center (when `$showOrderModeToggle && !$minimal`): `<div class="header-mode-toggle">` with `.delivery-btn[data-type="delivery"]` and `.delivery-btn[data-type="pickup"]`.
  - Right: If `$minimal`, render `<a href="<?= SITE_URL ?>/index.php" class="btn-header btn-ghost">← Back to Menu</a>`. Otherwise render `My Orders`, `Admin` (if `$user['role'] === 'admin'`), user name + `Logout` button (calling `logoutUser()`), or `Sign In` / `Sign Up` pills.

- [ ] **Step 2: Update `includes/footer.php`**
  - Replace dark-navy footer styling/markup with clean `.site-footer` using `SITE_FULL_NAME`, navigation links (`Menu`, `My Orders`, `Checkout`), and copyright.

- [ ] **Step 3: Syntax check partials**
  - Run: `php -l includes/header.php` and `php -l includes/footer.php` (if `php` CLI is available; otherwise verify tags manually).
  - Expected: `No syntax errors detected`.

---

### Task 2: Bright-White Design System CSS (`assets/css/style.css` & `assets/css/auth.css`)

**Files:**
- Modify: `assets/css/style.css`
- Modify: `assets/css/auth.css`

**Interfaces:**
- Produces CSS custom properties (`--bg: #F7F8FA`, `--surface: #FFFFFF`, `--surface-muted: #F3F4F6`, `--ink: #111827`, `--ink-muted: #6B7280`, `--emerald: #059669`, `--amber: #F59E0B`, `--border: #E5E7EB`, `--ease-expo: cubic-bezier(0.16, 1, 0.3, 1)`, `--ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1)`).
- Produces all classes for header, editorial hero, coupon chips, sticky search/category pills, menu cards, cart sidebar + free-delivery progress bar, modal, checkout, order-success tracker, my-orders cards, toast, and footer.

- [ ] **Step 1: Rewrite `assets/css/style.css`**
  - Define the crisp white design tokens in `:root`.
  - Style `.site-header` (frosted white `rgba(255,255,255,0.92)`, `backdrop-filter: blur(12px)`, `1px solid #F1F5F9` border), `.logo-badge` (`#111827` rounded container), and `.header-mode-toggle` segmented pill.
  - Style `.hero-editorial` (rounded-2xl banner with gradient overlay, `.hero-pill`, `.coupon-chip` copy buttons), `.cat-nav-wrapper` (sticky frosted white bar, pill `#search-input`, scrollable `.cat-pill` tabs).
  - Style `.menu-card` (`#FFFFFF`, `1px solid #F1F5F9`, hover `translateY(-4px)`, image `scale(1.05)`, spring `.btn-add-quick`), `.cart-sidebar` (`#FFFFFF` / `#F7F8FA` card with `.free-delivery-box` & animated `.free-delivery-fill`), `.modal-overlay` / `.modal-box` transitions, `.checkout-*`, `.success-*` / `.tracker-*`, and `.orders-*` / `.order-card` classes.
  - Include responsive `@media (max-width: 960px)` and `@media (max-width: 640px)` rules for mobile cart drawer, floating cart button, and single-column grids.

- [ ] **Step 2: Rewrite `assets/css/auth.css`**
  - Style `#F7F8FA` page canvas, `.auth-card` (`#FFFFFF`, `border-radius: 20px`, soft shadow, `1px solid #E5E7EB`), `.auth-logo-badge` (`#111827`), `.auth-back-link`, `.auth-switcher` (Sign In / Create Account tabs), `.form-control` (rounded-xl inputs with `#111827` focus ring), `.btn-auth` (primary `#111827` pill/rounded-xl CTA with spring active state), and `.auth-alert` transitions.

---

### Task 3: Homepage (`index.php`) & Menu/Cart JS (`assets/js/main.js`)

**Files:**
- Modify: `index.php`
- Modify: `assets/js/main.js`

**Interfaces:**
- Consumes `includes/header.php` (`$headerOptions = ['showOrderModeToggle' => true, 'user' => $user]`) and `includes/footer.php`.
- Produces `#free-delivery-text` and `#free-delivery-fill` inside `#cart-sidebar`, synced with `FREE_DELIVERY_ABOVE`.

- [ ] **Step 1: Rebuild `index.php` around shared partials**
  - Replace inline `<header>` with `<?php $headerOptions = ['showOrderModeToggle' => true, 'user' => $user]; include __DIR__ . '/includes/header.php'; ?>`.
  - Render compact full-width `.hero-editorial` above `.main-container` displaying rating, `MIN_ORDER`, `DELIVERY_TIME`, `FREE_DELIVERY_ABOVE`, `Open Now` badge, and clickable `.coupon-chip` elements for `$activeCoupons`.
  - Keep `.main-container` with `.menu-area` (sticky `.cat-nav-wrapper`, `#search-input`, `#cat-nav`, `#menu-sections`, `includes/footer.php`) and `.cart-sidebar` (header, `.free-delivery-box` with `#free-delivery-text` & `#free-delivery-fill`, `#cart-items`, `#cart-empty`, `#cart-footer`, `#btn-checkout`).
  - Keep `#floating-cart`, `#modal-overlay`, `#toast-container`, and `logoutUser()`.

- [ ] **Step 2: Update `assets/js/main.js`**
  - Initialize `deliveryType = sessionStorage.getItem('fh_delivery_type') || 'delivery'` and sync both header and sidebar `.delivery-btn` elements on click, saving to `sessionStorage.setItem('fh_delivery_type', deliveryType)`.
  - Update `updateCartUI()` (or equivalent cart render function) to compute `pct = Math.min(100, Math.round((subtotal / FREE_DELIVERY_ABOVE) * 100))` and update `#free-delivery-fill` width and `#free-delivery-text` (`Free delivery unlocked!` vs `Add {currency}{remaining} for free delivery`).
  - Add staggered fade-in class on rendered `.menu-card` elements while preserving all existing modal, size selection, search, and cart `sessionStorage` (`fh_cart`) logic.

---

### Task 4: Checkout Page (`checkout.php` & `assets/js/checkout.js`)

**Files:**
- Modify: `checkout.php`
- Modify: `assets/js/checkout.js`

**Interfaces:**
- Consumes `includes/header.php` (`$headerOptions = ['minimal' => true, 'user' => $user]`) and `includes/footer.php`.
- Consumes `sessionStorage.getItem('fh_delivery_type')`.

- [ ] **Step 1: Rebuild `checkout.php`**
  - Remove the inline `<style>` block and hardcoded `<header>`.
  - Include `includes/header.php` with `$minimal = true`.
  - Render 2-column `.checkout-grid`:
    - Left column: Card 1 (`1. Delivery / Pickup & Details` with `.checkout-delivery-btn` toggle, `#name`, `#phone`, `#address-group` + `#address`, `#notes`) and Card 2 (`2. Payment Method` showing Cash on Delivery `cod` selected card).
    - Right column: `Order Summary` card with promo code input (`#coupon-code`, `#btn-apply-coupon`), `#checkout-items`, `#co-subtotal`, `#co-discount-row`, `#co-delivery`, `#co-total`, and `#btn-place-order`.
  - Include `includes/footer.php`.

- [ ] **Step 2: Update `assets/js/checkout.js`**
  - Read `deliveryType = sessionStorage.getItem('fh_delivery_type') || 'delivery'` on load and sync `.checkout-delivery-btn` active state.
  - Persist changes to `sessionStorage.setItem('fh_delivery_type', deliveryType)` and toggle `#address-group` visibility/required state (when `pickup`, `#address` is optional and delivery fee is `0`).

---

### Task 5: Order Tracking & History (`order-success.php` & `my-orders.php`)

**Files:**
- Modify: `order-success.php`
- Modify: `my-orders.php`

**Interfaces:**
- Consumes `includes/header.php` and `includes/footer.php`.
- `order-success.php` polls `SITE_URL/api/orders.php?action=get_order&id={orderId}` every 15s while status is not `delivered` or `cancelled`.

- [ ] **Step 1: Rebuild `order-success.php`**
  - Remove inline `<style>` block; include `includes/header.php` and `includes/footer.php`.
  - Render crisp white `.success-card` with animated emerald checkmark (or red cancelled banner if `$order['status'] === 'cancelled'`), order number pill (`#{$order['id']}`), and 4-step tracker (`Confirmed` for `pending`/`received`, `Preparing` for `preparing`, `Out for Delivery` for `out_for_delivery`, `Delivered` for `delivered`).
  - Render order items & totals card and action buttons (`Track in My Orders`, `Order More`).
  - Add inline `<script>` polling `api/orders.php?action=get_order&id=<?= $orderId ?>` every 15s to update step states live until `delivered` or `cancelled`.

- [ ] **Step 2: Rebuild `my-orders.php`**
  - Remove inline `<style>` block; include `includes/header.php` and `includes/footer.php`.
  - Render `.orders-page` with crisp white `.order-card` items, status pills, item list, total, and **"Track Order →"** button linking to `order-success.php?id=<?= $order['id'] ?>`, plus a clean empty-state card.

---

### Task 6: Auth Pages (`login.php` & `register.php`) & Final Verification

**Files:**
- Modify: `login.php`
- Modify: `register.php`

**Interfaces:**
- Consumes `assets/css/auth.css`.
- Preserves `#login-form`, `#reg-form`, `#login-alert`, `#reg-alert`, `#reg-success`, and all `api/auth.php` fetch logic.

- [ ] **Step 1: Update `login.php` and `register.php`**
  - Update markup to use `.auth-logo-badge` (`#111827` container around `get_site_logo()`), `.auth-switcher` tabs linking cleanly between `login.php` and `register.php`, and a subtle `← Back to Menu` link.
  - Keep all existing form inputs, IDs, password visibility toggles, and inline JS `fetch('.../api/auth.php')` handlers intact.

- [ ] **Step 2: Final Verification**
  - Run `php -l` on all modified PHP files (`includes/header.php`, `includes/footer.php`, `index.php`, `checkout.php`, `order-success.php`, `my-orders.php`, `login.php`, `register.php`) if `php` CLI is available.
  - Check `git status` and `git diff --stat` to confirm `admin/` and `api/` are untouched and no inline `<style>` blocks remain in `checkout.php`, `order-success.php`, or `my-orders.php`.
