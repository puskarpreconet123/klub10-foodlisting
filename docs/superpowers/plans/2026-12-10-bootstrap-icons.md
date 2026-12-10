# Bootstrap Icons Replacement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace all raw UI emojis across customer pages, shared partials, JavaScript templates, and the admin panel with Bootstrap Icons (`1.11.3`) via CDN.

**Architecture:** Load `bootstrap-icons@1.11.3` CSS from jsDelivr in the `<head>` of every customer and admin HTML page, replace inline emoji characters with `<i class="bi bi-..." aria-hidden="true"></i>`, and add a small PHP/JS category-icon helper so both `bi-*` classes and any legacy emoji values in the `categories` database table render safely.

**Tech Stack:** PHP 8+, Vanilla JavaScript, Bootstrap Icons `1.11.3` (jsDelivr CDN).

**Spec:** [2026-12-10-bootstrap-icons-design.md](file:///c:/New%20folder%20(2)/foodhouse_resturent/docs/superpowers/specs/2026-12-10-bootstrap-icons-design.md)

## Global Constraints
- Load `https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css` in `<head>` of `index.php`, `checkout.php`, `my-orders.php`, `order-success.php`, and all `admin/*.php` pages.
- Use `<i class="bi bi-..." aria-hidden="true"></i>` for decorative UI icons.
- Keep `categories.icon` DB compatibility: render `<i class="bi ..."></i>` when the stored value matches `/^bi-[a-z0-9-]+$/i`, otherwise escape and render the stored string.
- Do not modify `login.php`, `register.php` inline SVGs, or `database/` schema/seed files.

## Review Focus
- Legacy emoji category icons in SQLite/MySQL (`categories.icon`) still render cleanly without broken `<i class="bi ...">` tags.
- XSS-safe escaping if a category icon string contains HTML characters.
- Dynamic JS renders in `assets/js/main.js` (menu sections, category nav, empty states, toasts) and `assets/js/admin.js` (mobile hamburger) use valid `bi-*` classes.
- No remaining raw UI emojis in customer-facing or admin PHP/JS files (verified via regex scan).
- All modified PHP files pass `php -l` syntax checks with zero errors.

---

### Task 1: Add Shared Icon Helper in `includes/functions.php`

**Files:**
- Modify: `includes/functions.php`

**Interfaces:**
- Produces:
  - `BOOTSTRAP_ICONS_CDN` (constant or helper usage)
  - `render_category_icon(string $icon): string` — returns `<i class="bi bi-..." aria-hidden="true"></i>` if `$icon` matches `/^bi-[a-z0-9-]+$/i`, else `escHtml($icon)`.

- [ ] **Step 1: Add `render_category_icon(string $icon): string` to `includes/functions.php`**
  - Also define `BOOTSTRAP_ICONS_CDN` = `'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css'`.
- [ ] **Step 2: Verify PHP syntax**
  - Run: `php -l includes/functions.php`
  - Expected: `No syntax errors detected`

---

### Task 2: Update Storefront & Shared Partials (`index.php`, `includes/header.php`, `includes/footer.php`)

**Files:**
- Modify: `index.php`
- Modify: `includes/header.php`
- Modify: `includes/footer.php`

**Interfaces:**
- Consumes: `BOOTSTRAP_ICONS_CDN` from `includes/functions.php`

- [ ] **Step 1: Add Bootstrap Icons `<link>` to `index.php` `<head>`**
- [ ] **Step 2: Replace emojis in `index.php`**
  - `⏱` -> `bi-clock`
  - `🏷` -> `bi-tag`
  - `🚗` -> `bi-truck`
  - `🔍` -> `bi-search`
  - `🏪` -> `bi-shop`
  - `🛍️` -> `bi-bag`
  - `💵` -> `bi-cash-stack`
  - `🇮🇳` -> `bi-currency-rupee`
- [ ] **Step 3: Replace emojis in `includes/header.php`**
  - `⚙` -> `bi-gear`
  - `📦` -> `bi-box-seam`
  - `👤` -> `bi-person`
- [ ] **Step 4: Replace emojis in `includes/footer.php`**
  - `📍` -> `bi-geo-alt`
  - `📞` -> `bi-telephone`
  - `🎉` -> `bi-calendar-event`
  - `✉️` -> `bi-envelope`
  - `🕒` -> `bi-clock`
- [ ] **Step 5: Verify PHP syntax on all three files**
  - Run: `php -l index.php; php -l includes/header.php; php -l includes/footer.php`
  - Expected: `No syntax errors detected` for each.

---

### Task 3: Update Secondary Customer Pages (`checkout.php`, `my-orders.php`, `order-success.php`)

**Files:**
- Modify: `checkout.php`
- Modify: `my-orders.php`
- Modify: `order-success.php`

**Interfaces:**
- Consumes: `BOOTSTRAP_ICONS_CDN` from `includes/functions.php`

- [ ] **Step 1: Add Bootstrap Icons `<link>` to `<head>` of `checkout.php`, `my-orders.php`, and `order-success.php`**
- [ ] **Step 2: Replace emojis in `checkout.php`**
  - `⏱` -> `bi-clock`, `🚗` -> `bi-truck`, `🏪` -> `bi-shop`, `💵` -> `bi-cash-stack`, `🔒` -> `bi-lock`
- [ ] **Step 3: Replace emojis in `my-orders.php`**
  - `🛍️` -> `bi-bag`
- [ ] **Step 4: Verify PHP syntax**
  - Run: `php -l checkout.php; php -l my-orders.php; php -l order-success.php`
  - Expected: `No syntax errors detected` for each.

---

### Task 4: Update Frontend & Admin JavaScript (`assets/js/main.js`, `assets/js/admin.js`)

**Files:**
- Modify: `assets/js/main.js`
- Modify: `assets/js/admin.js`

**Interfaces:**
- Produces: `renderCategoryIcon(icon)` in `assets/js/main.js`

- [ ] **Step 1: Add `renderCategoryIcon(icon)` helper in `assets/js/main.js`**
  - Returns `<i class="bi ${icon}" aria-hidden="true"></i>` when `/^bi-[a-z0-9-]+$/i.test(icon)`, otherwise `escHtml(icon || '')`.
  - Use it in section titles and category nav pills.
- [ ] **Step 2: Replace emojis in `assets/js/main.js`**
  - `⚠️` -> `bi-exclamation-triangle`
  - `🍽️` -> `bi-egg-fried`
  - `🔥` -> `bi-fire`
  - `🔍` -> `bi-search`
  - Toast icons (`✓`, `✕`, `ℹ`) -> `bi-check-circle-fill`, `bi-x-circle-fill`, `bi-info-circle-fill`
- [ ] **Step 3: Replace hamburger symbol in `assets/js/admin.js`**
  - `☰` -> `<i class="bi bi-list" aria-hidden="true"></i>`

---

### Task 5: Update Admin Panel Pages & Default Category Icon

**Files:**
- Modify: `admin/index.php`
- Modify: `admin/menu.php`
- Modify: `admin/categories.php`
- Modify: `admin/coupons.php`
- Modify: `admin/item-edit.php`
- Modify: `admin/settings.php`
- Modify: `api/menu.php`

**Interfaces:**
- Consumes: `BOOTSTRAP_ICONS_CDN`, `render_category_icon()` from `includes/functions.php`

- [ ] **Step 1: Add Bootstrap Icons `<link>` to `<head>` of all 6 `admin/*.php` files**
- [ ] **Step 2: Replace sidebar, topbar, and action button emojis across all 6 `admin/*.php` files**
  - Sidebar/Topbar: Orders `bi-clipboard-check`, Menu Items `bi-egg-fried`, Categories `bi-folder`, Coupons `bi-tag`, Branding & Logo `bi-palette`, Add New Item `bi-plus-lg`, View Site `bi-globe`, Logout `bi-box-arrow-right`, Hero Background `bi-image`
  - Actions: Edit `bi-pencil`, Delete `bi-trash`, Save/Upload `bi-floppy`, Reset `bi-arrow-counterclockwise`, Add `bi-plus-lg`
- [ ] **Step 3: Update default category icon to `bi-egg-fried` in `admin/categories.php` and `api/menu.php` and use `render_category_icon()` in `admin/categories.php`**
- [ ] **Step 4: Verify PHP syntax & scan for remaining emojis**
  - Run `php -l` on all modified PHP files and run the PowerShell non-ASCII scan to confirm zero UI emojis remain.
