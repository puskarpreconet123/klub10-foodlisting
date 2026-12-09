<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

$user = is_logged_in() ? current_user() : null;
$activeCoupons = $pdo->query("SELECT * FROM coupons WHERE active = 1 ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" 
    data-site-url="<?= SITE_URL ?>"
    data-currency="<?= APP_CURRENCY ?>"
    data-logged-in="<?= is_logged_in() ? '1' : '0' ?>"
    data-delivery-fee="<?= DELIVERY_FEE ?>"
    data-free-delivery-above="<?= FREE_DELIVERY_ABOVE ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_FULL_NAME ?> — Order Online</title>
    <meta name="description" content="Welcome to <?= SITE_FULL_NAME ?>, a premier sky lounge in Gariahat, Kolkata, India. Enjoy gourmet food, fresh seafood, and chef-driven menus delivered fresh or ready for pickup.">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
</head>
<body>

<!-- ─── Header ────────────────────────────────────────────── -->
<header class="site-header">
    <a href="index.php" class="logo">
        <img src="assets/images/logo.png" alt="<?= SITE_NAME ?> Logo">
        <span><?= SITE_NAME ?></span>
    </a>
    <div class="header-right">
        <?php if ($user): ?>
            <div class="user-menu">
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= SITE_URL ?>/admin/" class="btn-header btn-register">⚙ Admin</a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/my-orders.php" class="btn-header btn-orders">📦 <span class="btn-text">My Orders</span></a>
                <span class="user-name">👤 <span class="user-name-text"><?= escHtml($user['name']) ?></span></span>
                <button class="btn-logout" onclick="logoutUser()">Logout</button>
            </div>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/login.php" class="btn-header btn-login">Login</a>
            <a href="<?= SITE_URL ?>/register.php" class="btn-header btn-register">Sign Up</a>
        <?php endif; ?>
    </div>
</header>

<!-- ─── Hero ──────────────────────────────────────────────── -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-content">
        <div class="hero-logo"><img src="<?= SITE_URL ?>/assets/images/logo-white.png" alt="<?= SITE_NAME ?> Logo"></div>
        <h1 class="hero-title"><?= SITE_NAME ?></h1>
        <p class="hero-official">Bar &amp; Sky Lounge · Gariahat, Kolkata</p>
        <p class="hero-subtitle">Every Table, a view like this... · Gourmet Food · Fresh Seafood · Curated Menus</p>
        <a href="#menu-sections" class="btn-hero" onclick="document.querySelector('.cat-nav-wrapper').scrollIntoView({behavior:'smooth'}); return false;">
            Order Online Now
        </a>
    </div>
</section>

<!-- ─── Info Bar ──────────────────────────────────────────── -->
<div class="info-bar">
    <div class="info-item">⭐ 4.9 <span style="color:#6B7280">(35k+ guests)</span></div>
    <div class="info-item">🏷 Min. order: <?= format_price(MIN_ORDER) ?></div>
    <div class="info-item">⏱ <?= DELIVERY_TIME ?></div>
    <div class="badge-open">Open Now</div>
    <div class="info-item" style="margin-left:auto;font-size:.8rem;color:#F5A623;">
        🚗 Free delivery above <?= format_price(FREE_DELIVERY_ABOVE) ?>
    </div>
</div>

<?php if (!empty($activeCoupons)): ?>
<!-- ─── Coupon Banner ─────────────────────────────────────── -->
<div class="coupons-banner-section">
    <div class="coupons-banner-title">
        <span>🏷️</span> Special Offers & Coupons <small>(Click card to copy code)</small>
    </div>
    <div class="coupons-slider">
        <?php foreach ($activeCoupons as $coupon): ?>
            <div class="coupon-banner-card" onclick="copyCouponCode('<?= escHtml($coupon['code']) ?>', this)">
                <div class="coupon-card-value">
                    <?= $coupon['type'] === 'percent' ? intval($coupon['value']) . '%' : format_price($coupon['value']) ?> OFF
                </div>
                <div class="coupon-card-details">
                    <div class="coupon-card-code"><?= escHtml($coupon['code']) ?></div>
                    <div class="coupon-card-min">Min. order: <?= format_price($coupon['min_order']) ?></div>
                </div>
                <div class="coupon-card-copy-badge">Copy</div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<script>
function copyCouponCode(code, element) {
    if (!navigator.clipboard) {
        const input = document.createElement('input');
        input.value = code;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
    } else {
        navigator.clipboard.writeText(code);
    }
    
    const badge = element.querySelector('.coupon-card-copy-badge');
    const originalText = badge.textContent;
    badge.textContent = 'Copied! ✓';
    badge.classList.add('copied');
    element.classList.add('copied-card');
    
    if (typeof showToast === 'function') {
        showToast('Coupon code "' + code + '" copied to clipboard!', 'success');
    }
    
    setTimeout(() => {
        badge.textContent = originalText;
        badge.classList.remove('copied');
        element.classList.remove('copied-card');
    }, 2000);
}
</script>
<?php endif; ?>

<!-- ─── Main Layout ────────────────────────────────────────── -->
<div class="main-container">

    <!-- ─── Menu Area ─────────────────────────────────────── -->
    <main class="menu-area">

        <!-- Category Nav Panel Wrapper -->
        <div class="cat-nav-wrapper">
            <div class="search-bar">
                <span class="search-icon">🔍</span>
                <input type="search" id="search-input" class="search-input" placeholder="Search dishes...">
            </div>
            <div class="cat-nav-divider"></div>
            <nav class="cat-nav" id="cat-nav" aria-label="Food categories">
                <!-- Built by JS -->
            </nav>
        </div>

        <!-- Menu Sections -->
        <div id="menu-sections">
            <!-- Loaded via JS -->
        </div>

        <!-- ─── Site Footer ─────────────────────────────────────── -->
        <footer class="site-footer">
            <div class="footer-row">
                <span class="footer-brand">
                    <img src="<?= SITE_URL ?>/assets/images/logo-white.png" alt="<?= SITE_NAME ?> Logo" style="height: 26px; vertical-align: middle; margin-right: 8px;">
                    <?= SITE_FULL_NAME ?>
                </span>
                <span class="footer-sep">|</span>
                <span class="footer-address">No. 26, Banik Tower, Junction, Gol Park, Hindusthan Park, Gariahat, Kolkata, West Bengal 700029, India</span>
            </div>
            <div class="footer-row" style="margin-top: 10px; font-size: 0.82rem;">
                <span>📞 <a href="tel:+918240437319" style="color:inherit;">+91 8240437319</a></span>
                <span class="footer-sep">|</span>
                <span>✉️ <a href="mailto:info@klubb10.com" style="color:inherit;">info@klubb10.com</a></span>
                <span class="footer-sep">|</span>
                <span>🕒 11:00 AM – 11:59 PM (Fri–Sat till 01:00 AM)</span>
                <span class="footer-sep">|</span>
                <a href="https://klubb10.com/" target="_blank" rel="noopener" style="color:var(--primary);">klubb10.com</a>
                <span class="footer-sep">|</span>
                <a href="https://klubb10.com/reserve-table" target="_blank" rel="noopener" style="color:inherit;">Reserve a Table</a>
            </div>
            <div class="footer-row" style="margin-top: 10px; font-size: 0.78rem; opacity: 0.8;">
                <span class="footer-copy">Copyright &copy; <?= date('Y') ?> KLUBB 10 A Unit of KLUBB STORIES HOSPITALITY PVT. LTD. | All Rights Reserved.</span>
            </div>
        </footer>

    </main>

    <!-- ─── Cart Sidebar ──────────────────────────────────── -->
    <aside class="cart-sidebar">
        <div class="cart-header">
            <div class="cart-title">
                🛒 Your Cart
                <span class="cart-count-badge" id="cart-count-badge">0</span>
                <button class="cart-close-mobile" id="cart-close-mobile" aria-label="Close Cart">✕</button>
            </div>
            <div class="delivery-toggle">
                <button class="delivery-btn active" data-type="delivery">🚗 Delivery</button>
                <button class="delivery-btn" data-type="pickup">🏪 Pickup</button>
            </div>
            <div class="discount-badge">📦 Free delivery above <?= format_price(FREE_DELIVERY_ABOVE) ?></div>
        </div>

        <div class="cart-items" id="cart-items">
        </div>

        <div id="cart-empty" class="cart-items">
            <div class="cart-empty">
                <div class="cart-empty-icon">🛒</div>
                <p class="cart-empty-text">Your cart is empty.<br>Add some delicious items!</p>
            </div>
        </div>

        <div class="cart-footer" id="cart-footer" style="display:none;">
            <div class="cart-totals">
                <div class="cart-row">
                    <span>Subtotal</span>
                    <span id="cart-subtotal"><?= APP_CURRENCY ?>0.00</span>
                </div>
                <div class="cart-row">
                    <span>Delivery</span>
                    <span id="cart-delivery"><?= APP_CURRENCY ?><?= number_format(DELIVERY_FEE, 2) ?></span>
                </div>
                <div class="cart-row total">
                    <span>Total</span>
                    <span id="cart-total"><?= APP_CURRENCY ?>0.00</span>
                </div>
            </div>

            <button class="btn-checkout" id="btn-checkout" onclick="proceedToCheckout()">
                🛍 Go to Checkout
            </button>

            <div class="payment-icons">
                <div class="payment-icon">💵 COD</div>
                <div class="payment-icon">🇮🇳 INR (<?= APP_CURRENCY ?>)</div>
            </div>
        </div>
    </aside>

</div><!-- /.main-container -->

<!-- ─── Floating Cart (Mobile) ────────────────────────────── -->
<button class="floating-cart" id="floating-cart" aria-label="View Cart">
    🛒
    <span class="fc-badge" id="floating-badge">0</span>
</button>

<!-- ─── Item Modal ─────────────────────────────────────────── -->
<div class="modal-overlay" id="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-box" id="item-modal">
        <div class="modal-header">
            <h2 class="modal-title" id="modal-title">Item Name</h2>
            <button class="modal-close" onclick="closeModal()" aria-label="Close">✕</button>
        </div>

        <div class="modal-body">
            <p class="modal-desc" id="modal-desc"></p>

            <div class="size-section" id="size-section">
                <h4>
                    Choose your size
                    <span class="required-badge">Required</span>
                </h4>
                <div class="size-options" id="size-options"></div>
            </div>
        </div>

        <div class="modal-footer">
            <div class="qty-stepper">
                <button class="qty-btn" onclick="changeQty(-1)" aria-label="Decrease">−</button>
                <span class="qty-val" id="modal-qty">1</span>
                <button class="qty-btn" onclick="changeQty(1)" aria-label="Increase">+</button>
            </div>
            <button class="btn-add-cart" id="btn-add-cart" onclick="addToCartFromModal()">
                Add to Cart
            </button>
        </div>
    </div>
</div>

<!-- ─── Toast Container ────────────────────────────────────── -->
<div class="toast-container" id="toast-container"></div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script>
function logoutUser() {
    fetch('<?= SITE_URL ?>/api/auth.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=logout'
    }).then(r => r.json()).then(d => {
        if (d.success) window.location.href = d.redirect;
    });
}
</script>
</body>
</html>
