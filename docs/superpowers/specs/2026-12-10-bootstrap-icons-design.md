# Replace UI Emojis with Bootstrap Icons

## Intent
Replace OS-dependent Unicode emojis across the entire site (storefront, checkout, order history, shared header/footer, JS-rendered templates, and admin panel) with consistent, crisp **Bootstrap Icons** (`bi-*`).

## Approaches Considered
1. **Bootstrap Icons via CDN (`bootstrap-icons@1.11.3`) — Selected**
   - Load `https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css` in page `<head>` tags and use `<i class="bi bi-..." aria-hidden="true"></i>`.
   - Lightweight, no kit/account required, consistent rendering across all OSes and browsers.
2. **Inline SVGs via PHP/JS helper**
   - Zero external requests, but declined in favor of an icon font CDN.
3. **Font Awesome via CDN**
   - Larger payload and pro/free tier splits; Bootstrap Icons is simpler and cleaner.

## Scope & Design
- **Pages loading the CDN stylesheet:**
  - Customer: `index.php`, `checkout.php`, `my-orders.php`, `order-success.php`
  - Admin: `admin/index.php`, `admin/menu.php`, `admin/categories.php`, `admin/coupons.php`, `admin/item-edit.php`, `admin/settings.php`
- **Emoji replacements:**
  - `includes/header.php` & `includes/footer.php` (admin, orders, user, location, phone/event, email)
  - `index.php`, `checkout.php`, `my-orders.php`, `order-success.php` (clock, tag, delivery/truck, shop/pickup, search, bag, cash, currency, lock)
  - `assets/js/main.js` & `assets/js/admin.js` (warning, utensils, fire/popular, search, toast info/success/error, mobile menu)
  - `admin/*.php` (sidebar nav icons, topbar titles, edit/delete/add/save/reset action buttons)
- **Database category icons:** Keep existing `categories.icon` column compatible—if a value starts with `bi-`, render `<i class="bi ..."></i>`; otherwise render the stored value safely so existing database rows don't break.
- **Out of scope:** Existing inline SVGs in `login.php` / `register.php` and database seed/schema files.
