<?php
$requestPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($baseDir !== '' && str_starts_with($requestPath, $baseDir)) {
    $requestPath = substr($requestPath, strlen($baseDir));
}
$requestPath = trim($requestPath, '/');

if ($requestPath !== '' && $requestPath !== 'index.php') {
    if (preg_match('#^(includes|docker|database)(/|$)#i', $requestPath)) {
        http_response_code(403);
        exit('Forbidden');
    }
    $rootDir = realpath(__DIR__);
    $targetPhp = realpath(__DIR__ . '/' . $requestPath . '.php');
    $targetScriptName = ($baseDir !== '' ? $baseDir : '') . '/' . $requestPath . '.php';
    if ($targetPhp === false && is_dir(__DIR__ . '/' . $requestPath)) {
        $targetPhp = realpath(__DIR__ . '/' . $requestPath . '/index.php');
        $targetScriptName = ($baseDir !== '' ? $baseDir : '') . '/' . $requestPath . '/index.php';
    }
    if ($targetPhp !== false && $rootDir !== false && str_starts_with($targetPhp, $rootDir . DIRECTORY_SEPARATOR) && is_file($targetPhp)) {
        $_SERVER['SCRIPT_FILENAME'] = $targetPhp;
        $_SERVER['SCRIPT_NAME'] = $targetScriptName;
        require $targetPhp;
        exit;
    }
}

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#300711">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <title><?= escHtml(SITE_FULL_NAME) ?> — Order Online</title>
    <meta name="description" content="Welcome to <?= escHtml(SITE_FULL_NAME) ?>, a premier sky lounge in Gariahat, Kolkata, India. Enjoy gourmet food, fresh seafood, and chef-driven menus delivered fresh or ready for pickup.">
    <link rel="manifest" href="<?= SITE_URL ?>/manifest.webmanifest">
    <link rel="stylesheet" href="<?= BOOTSTRAP_ICONS_CDN ?>">
    <?php include __DIR__ . '/includes/theme_head.php'; ?>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/design-system.css?v=<?= filemtime(__DIR__ . '/assets/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
</head>
<body>

<?php
$headerOptions = ['user' => $user];
include __DIR__ . '/includes/header.php';
?>

<!-- ─── Storefront Hero ─────────────────────────────────────── -->
<section class="hero-shell" id="hero-top">
    <div class="hero-banner">
        <div class="hero-bg-media" style="background-image: url('<?= escHtml(get_hero_bg()) ?>');" role="img" aria-label="<?= escHtml(SITE_FULL_NAME) ?> rooftop dining ambiance"></div>
        <div class="hero-overlay"></div>

        <div class="hero-inner k10-container">
            <div class="hero-content">
                <p class="hero-welcome k10-script">Welcome to</p>
                <h1 class="hero-brand k10-display">
                    KLUBB <span class="hero-brand-num">10</span>
                </h1>
                <p class="hero-subtitle">A Premium Dining Experience</p>
                <p class="hero-desc">
                    Delicious gourmet food, fresh seafood, and chef-driven menus from <?= escHtml(SITE_FULL_NAME) ?> in Gariahat, Kolkata — delivered fresh or ready for pickup.
                </p>

                <div class="hero-actions">
                    <a href="#menu-sections" class="k10-btn k10-btn--gold k10-btn--lg hero-cta">
                        Order Online Now <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <span class="hero-rating-pill">
                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                        4.9 (35k+) · <?= escHtml(DELIVERY_TIME) ?>
                    </span>
                </div>
            </div>

            <div class="hero-mood-accent" aria-hidden="true">
                <span>Good Food</span>
                <span>Good Mood</span>
            </div>
        </div>

        <div class="hero-wave" aria-hidden="true"></div>
    </div>

    <div class="hero-highlights-wrap k10-container" id="hero-offers-wrap">
        <div class="hero-highlights">
            <div class="hero-highlight-item">
                <span class="hero-highlight-icon"><i class="bi bi-award" aria-hidden="true"></i></span>
                <div>
                    <strong>Fresh Food</strong>
                    <span>Prepared fresh to order</span>
                </div>
            </div>
            <div class="hero-highlight-item">
                <span class="hero-highlight-icon"><i class="bi bi-scooter" aria-hidden="true"></i></span>
                <div>
                    <strong>Fast Delivery</strong>
                    <span><?= escHtml(DELIVERY_TIME) ?> · Free above <?= format_price(FREE_DELIVERY_ABOVE) ?></span>
                </div>
            </div>
            <div class="hero-highlight-item">
                <span class="hero-highlight-icon"><i class="bi bi-star-fill" aria-hidden="true"></i></span>
                <div>
                    <strong>Premium Restaurant</strong>
                    <span>Sky Lounge · Min. <?= format_price(MIN_ORDER) ?></span>
                </div>
            </div>
        </div>

        <?php if (!empty($activeCoupons)): ?>
        <div class="hero-coupons" id="hero-offers">
            <?php foreach ($activeCoupons as $coupon): ?>
                <div class="coupon-chip" onclick="copyCouponCode('<?= escHtml($coupon['code']) ?>', this)" role="button" tabindex="0">
                    <div class="coupon-chip-val">
                        <?= $coupon['type'] === 'percent' ? intval($coupon['value']) . '%' : format_price($coupon['value']) ?> OFF
                    </div>
                    <div class="coupon-chip-meta">
                        <span class="coupon-chip-code"><?= escHtml($coupon['code']) ?></span>
                        <span class="coupon-chip-min">Min. <?= format_price($coupon['min_order']) ?></span>
                    </div>
                    <span class="coupon-card-copy-badge">Copy</span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ─── Main Layout ────────────────────────────────────────── -->
<div class="main-container">

    <!-- ─── Menu Area ─────────────────────────────────────── -->
    <main class="menu-area">
        <div class="cat-nav-wrapper">
            <div class="search-bar">
                <span class="search-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="search" id="search-input" class="search-input" placeholder="Search dishes, seafood, biryani, desserts...">
            </div>
            <nav class="cat-nav" id="cat-nav" aria-label="Food categories">
                <!-- Built by JS -->
            </nav>
        </div>

        <div id="menu-sections">
            <!-- Loaded via JS -->
        </div>
    </main>

    <!-- ─── Cart Sidebar ──────────────────────────────────── -->
    <aside class="cart-sidebar">
        <div class="cart-header">
            <div class="cart-title">
                <span><i class="bi bi-cart3" aria-hidden="true"></i> Your Cart <span class="cart-count-badge" id="cart-count-badge">0</span></span>
                <button type="button" class="cart-close-mobile" id="cart-close-mobile" aria-label="Close Cart"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
            <div class="delivery-toggle">
                <button type="button" class="delivery-btn active" data-type="delivery"><i class="bi bi-truck" aria-hidden="true"></i> Delivery</button>
                <button type="button" class="delivery-btn" data-type="pickup"><i class="bi bi-shop" aria-hidden="true"></i> Pickup</button>
            </div>
            <div class="free-delivery-box">
                <div class="free-delivery-row">
                    <span id="free-delivery-text">Add <?= format_price(FREE_DELIVERY_ABOVE) ?> for free delivery</span>
                    <span class="threshold"><?= format_price(FREE_DELIVERY_ABOVE) ?></span>
                </div>
                <div class="free-delivery-track">
                    <div class="free-delivery-fill" id="free-delivery-fill"></div>
                </div>
            </div>
        </div>

        <div class="cart-items" id="cart-items"></div>

        <div id="cart-empty" class="cart-empty-wrap">
            <div class="cart-empty">
                <div class="cart-empty-icon"><i class="bi bi-bag" aria-hidden="true"></i></div>
                <p class="cart-empty-title">Your cart is empty</p>
                <p class="cart-empty-text">Add dishes from the menu to get started.</p>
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

            <button type="button" class="btn-checkout" id="btn-checkout" onclick="proceedToCheckout()">
                Proceed to Checkout →
            </button>

            <div class="payment-icons">
                <span class="payment-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i> Cash on Delivery</span>
                <span class="payment-icon"><i class="bi bi-currency-rupee" aria-hidden="true"></i> INR (<?= APP_CURRENCY ?>)</span>
            </div>
        </div>
    </aside>

</div><!-- /.main-container -->

<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- ─── Mobile Cart Backdrop & Floating Button ─────────────── -->
<div class="cart-backdrop" id="cart-backdrop"></div>
<button type="button" class="floating-cart" id="floating-cart" aria-label="View Cart">
    <span class="fc-badge" id="floating-badge">0</span>
    <span class="fc-label">View Cart</span>
    <span class="fc-total" id="fc-total"></span>
</button>

<!-- ─── Mobile Bottom Navigation ────────────────────────────── -->
<nav class="mobile-bottom-nav" id="mobile-bottom-nav" aria-label="Mobile navigation">
    <a href="<?= SITE_URL ?>/" class="mobile-bottom-link active">
        <i class="bi bi-house-door-fill" aria-hidden="true"></i>
        <span>Home</span>
    </a>
    <button type="button" class="mobile-bottom-link" id="bottom-cart-btn" aria-label="Open Cart">
        <span class="mobile-bottom-icon-wrap">
            <i class="bi bi-cart3" aria-hidden="true"></i>
            <span class="mobile-bottom-badge" id="bottom-cart-badge">0</span>
        </span>
        <span>Cart</span>
    </button>
    <a href="<?= $user ? SITE_URL . '/my-orders' : SITE_URL . '/login' ?>" class="mobile-bottom-link">
        <i class="bi bi-person" aria-hidden="true"></i>
        <span><?= $user ? 'Orders' : 'Account' ?></span>
    </a>
</nav>

<!-- ─── Item Modal ─────────────────────────────────────────── -->
<div class="modal-overlay" id="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-box" id="item-modal">
        <div class="modal-media" id="modal-media">
            <img id="modal-img" src="" alt="">
            <button type="button" class="modal-close modal-close--float" onclick="closeModal()" aria-label="Close">✕</button>
        </div>
        <div class="modal-header">
            <h2 class="modal-title" id="modal-title">Item Name</h2>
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
                <button type="button" class="qty-btn" onclick="changeQty(-1)" aria-label="Decrease">−</button>
                <span class="qty-val" id="modal-qty">1</span>
                <button type="button" class="qty-btn" onclick="changeQty(1)" aria-label="Increase">+</button>
            </div>
            <button type="button" class="btn-add-cart" id="btn-add-cart" onclick="addToCartFromModal()">
                Add to Cart
            </button>
        </div>
    </div>
</div>

<!-- ─── Toast Container ────────────────────────────────────── -->
<div class="toast-container" id="toast-container"></div>

<script src="<?= SITE_URL ?>/assets/js/main.js?v=<?= filemtime(__DIR__ . '/assets/js/main.js') ?>"></script>
<script>
function copyCouponCode(code, element) {
    const fallbackCopy = () => {
        const input = document.createElement('input');
        input.value = code;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
    };
    if (!navigator.clipboard || !navigator.clipboard.writeText) {
        fallbackCopy();
    } else {
        navigator.clipboard.writeText(code).catch(fallbackCopy);
    }
    const badge = element.querySelector('.coupon-card-copy-badge');
    const originalText = badge.textContent;
    badge.textContent = 'Copied! ✓';
    badge.classList.add('copied');
    if (typeof showToast === 'function') {
        showToast('Coupon code "' + code + '" copied to clipboard!', 'success');
    }
    setTimeout(() => {
        badge.textContent = originalText;
        badge.classList.remove('copied');
    }, 2000);
}
</script>
</body>
</html>
