<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/functions.php';

require_login('checkout');

$user = current_user();
$userPhone = $user['phone'] ?? '';
$userAddress = '';

if (!empty($user['id'])) {
    try {
        $stmt = $pdo->prepare("SELECT phone, address FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();
        if ($row) {
            if (!empty($row['phone'])) {
                $userPhone = $row['phone'];
                $_SESSION['user_phone'] = $userPhone;
            }
            if (!empty($row['address'])) {
                $userAddress = $row['address'];
            }
        }
        if ($userPhone === '') {
            $orderStmt = $pdo->prepare("SELECT phone FROM orders WHERE user_id = ? AND phone IS NOT NULL AND phone != '' ORDER BY id DESC LIMIT 1");
            $orderStmt->execute([$user['id']]);
            $orderRow = $orderStmt->fetch();
            if ($orderRow && !empty($orderRow['phone'])) {
                $userPhone = $orderRow['phone'];
                $_SESSION['user_phone'] = $userPhone;
            }
        }
    } catch (Throwable $e) {
        // Ignore DB lookup fallback errors
    }
}
?>
<!DOCTYPE html>
<html lang="en"
    data-site-url="<?= SITE_URL ?>"
    data-currency="<?= APP_CURRENCY ?>"
    data-delivery-fee="<?= DELIVERY_FEE ?>"
    data-free-delivery-above="<?= FREE_DELIVERY_ABOVE ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#300711">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= SITE_URL ?>/manifest.webmanifest">
    <title>Checkout — <?= escHtml(SITE_FULL_NAME) ?></title>
    <link rel="stylesheet" href="<?= BOOTSTRAP_ICONS_CDN ?>">
    <?php include __DIR__ . '/includes/theme_head.php'; ?>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/design-system.css?v=<?= filemtime(__DIR__ . '/assets/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
</head>
<body>

<?php
$headerOptions = ['minimal' => true, 'user' => $user];
include __DIR__ . '/includes/header.php';
?>

<main class="checkout-page">
    <h1 class="checkout-title">Checkout</h1>

    <form id="checkout-form" novalidate>
        <div class="checkout-grid">

            <!-- Left Column -->
            <div>
                <div class="form-card">
                    <div class="form-card-title">
                        <span>1. Delivery / Pickup Details</span>
                        <span style="font-size:.78rem;color:var(--emerald);font-weight:600;"><i class="bi bi-clock" aria-hidden="true"></i> <?= escHtml(DELIVERY_TIME) ?></span>
                    </div>

                    <div class="dt-toggle">
                        <button type="button" class="checkout-delivery-btn active" data-type="delivery">
                            <i class="bi bi-truck" aria-hidden="true"></i> Delivery
                        </button>
                        <button type="button" class="checkout-delivery-btn" data-type="pickup">
                            <i class="bi bi-shop" aria-hidden="true"></i> Pickup
                        </button>
                    </div>

                    <div class="form-row-2">
                        <div class="checkout-form-group">
                            <label class="checkout-label" for="full-name">Full Name</label>
                            <input type="text" id="full-name" class="checkout-input"
                                   value="<?= escHtml($user['name']) ?>" required>
                        </div>
                        <div class="checkout-form-group">
                            <label class="checkout-label" for="phone">Phone Number *</label>
                            <input type="tel" id="phone" class="checkout-input"
                                   value="<?= escHtml($userPhone) ?>"
                                   placeholder="+91 98303 91144" required>
                        </div>
                    </div>

                    <div class="checkout-form-group" id="address-group">
                        <div class="checkout-label-row">
                            <label class="checkout-label" for="address">Delivery Address *</label>
                            <button type="button" id="btn-use-location" class="btn-use-location">
                                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                                <span>Use Current Location</span>
                            </button>
                        </div>
                        <input type="text" id="address" class="checkout-input"
                               value="<?= escHtml($userAddress) ?>"
                               placeholder="Flat / House No., Street, Area, Kolkata, West Bengal - 700029" required>
                        <div id="location-status" class="location-status" aria-live="polite"></div>
                    </div>

                    <div class="checkout-form-group" style="margin-bottom:0;">
                        <label class="checkout-label" for="notes">Order Notes (optional)</label>
                        <textarea id="notes" class="checkout-input" rows="2"
                                  placeholder="Allergies, gate code, special requests..."></textarea>
                    </div>
                </div>

                <div class="form-card">
                    <div class="form-card-title">
                        <span>2. Payment Method</span>
                    </div>
                    <div class="payment-options-list" role="radiogroup" aria-label="Payment Method">
                        <button type="button" class="payment-option payment-option--active" data-method="cod" aria-pressed="true">
                            <span class="payment-option-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span>
                            <div class="payment-option-body">
                                <div class="payment-option-title">Cash on Delivery / Pay on Pickup</div>
                                <div class="payment-option-sub">Pay in INR (<?= APP_CURRENCY ?>) when your order arrives</div>
                            </div>
                            <span class="payment-selected-badge"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Selected</span>
                        </button>

                        <button type="button" class="payment-option" data-method="online" aria-pressed="false">
                            <span class="payment-option-icon"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i></span>
                            <div class="payment-option-body">
                                <div class="payment-option-title">Pay Online (UPI / Cards / NetBanking)</div>
                                <div class="payment-option-sub">Fast digital payments — coming in future updates</div>
                            </div>
                            <span class="payment-soon-badge">Coming Soon</span>
                        </button>
                    </div>
                </div>

                <div id="checkout-error" class="cancelled-banner" style="display:none;margin-bottom:16px;"></div>
            </div>

            <!-- Right Column: Order Summary -->
            <div>
                <div class="summary-card">
                    <div class="form-card-title" style="margin-bottom:14px;">Order Summary</div>

                    <div class="summary-items" id="summary-items">
                        <!-- Loaded by JS -->
                    </div>

                    <div class="coupon-row">
                        <input type="text" id="coupon-code" class="checkout-input" placeholder="Promo code (e.g. SAVE10)">
                        <button type="button" id="btn-apply-coupon" class="btn-apply-coupon">Apply</button>
                    </div>
                    <div id="coupon-message" style="display:none;font-size:.8rem;margin:-8px 0 12px;font-weight:600;"></div>

                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span id="sum-subtotal"><?= APP_CURRENCY ?>0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Delivery</span>
                            <span id="sum-delivery"><?= APP_CURRENCY ?><?= number_format(DELIVERY_FEE, 2) ?></span>
                        </div>
                        <div class="summary-row discount" id="discount-row" style="display:none;">
                            <span id="discount-label">Discount</span>
                            <span id="sum-discount">-<?= APP_CURRENCY ?>0.00</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total</span>
                            <span id="sum-total"><?= APP_CURRENCY ?>0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="btn-place-order" id="btn-place-order">
                        Place Order
                    </button>

                    <p style="text-align:center;font-size:.75rem;color:var(--ink-muted);margin-top:12px;">
                        <i class="bi bi-lock" aria-hidden="true"></i> Logged in as <strong><?= escHtml($user['name']) ?></strong>
                    </p>
                </div>
            </div>

        </div>
    </form>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="<?= SITE_URL ?>/assets/js/checkout.js?v=<?= filemtime(__DIR__ . '/assets/js/checkout.js') ?>"></script>
</body>
</html>
