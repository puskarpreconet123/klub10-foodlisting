<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/functions.php';

require_login('checkout');

$user = current_user();
?>
<!DOCTYPE html>
<html lang="en"
    data-site-url="<?= SITE_URL ?>"
    data-currency="<?= APP_CURRENCY ?>"
    data-delivery-fee="<?= DELIVERY_FEE ?>"
    data-free-delivery-above="<?= FREE_DELIVERY_ABOVE ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — <?= SITE_FULL_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
    <style>
    /* Checkout-specific styles inline for simplicity */
    body { background: #F4F6F9; }
    .checkout-page {
        max-width: 1100px; margin: 0 auto; padding: 32px 20px;
    }
    .checkout-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.8rem; font-weight: 800; color: var(--navy);
        margin-bottom: 28px;
        display: flex; align-items: center; gap: 10px;
    }
    .checkout-grid {
        display: grid; grid-template-columns: 1fr 380px;
        gap: 28px; align-items: start;
    }
    @media(max-width:900px) { .checkout-grid { grid-template-columns: 1fr; } }

    /* Form Card */
    .form-card {
        background: var(--white); border-radius: var(--radius);
        padding: 28px 32px; box-shadow: var(--card-shadow);
        border: 1px solid var(--border);
        margin-bottom: 20px;
    }
    .form-card-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem; font-weight: 700; color: var(--navy);
        margin-bottom: 20px; padding-bottom: 12px;
        border-bottom: 1px solid var(--border);
        display: flex; align-items: center; gap: 8px;
    }
    .checkout-form-group { margin-bottom: 16px; }
    .checkout-label {
        display: block; font-size: .78rem; font-weight: 600;
        color: var(--text-muted); text-transform: uppercase;
        letter-spacing: .5px; margin-bottom: 6px;
    }
    .checkout-input {
        width: 100%; padding: 12px 14px;
        border: 1.5px solid var(--border); border-radius: var(--radius-sm);
        font-size: .95rem; outline: none;
        transition: var(--transition); font-family: 'Inter', sans-serif;
    }
    .checkout-input:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(245,166,35,.15);
    }
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media(max-width:600px) { .form-row-2 { grid-template-columns: 1fr; } }

    /* Delivery Toggle */
    .dt-toggle { display: flex; gap: 12px; margin-bottom: 4px; }
    .checkout-delivery-btn {
        flex: 1; padding: 12px; border-radius: var(--radius-sm);
        border: 2px solid var(--border);
        font-size: .9rem; font-weight: 600; color: var(--text-muted);
        transition: var(--transition); text-align: center; background: var(--white);
    }
    .checkout-delivery-btn.active {
        border-color: var(--navy); background: var(--navy); color: var(--white);
    }

    /* Payment */
    .pay-methods { display: flex; gap: 12px; margin-bottom: 20px; }
    .pay-method-btn {
        flex: 1; padding: 14px 12px;
        border: 2px solid var(--border); border-radius: var(--radius-sm);
        background: var(--white); cursor: pointer;
        transition: var(--transition); text-align: center;
        font-family: 'Inter', sans-serif;
    }
    .pay-method-btn.active {
        border-color: var(--primary);
        background: var(--primary-light);
    }
    .pay-method-icon { font-size: 1.5rem; margin-bottom: 4px; }
    .pay-method-label { font-size: .8rem; font-weight: 600; color: var(--navy); }
    .pay-method-sub { font-size: .7rem; color: var(--text-muted); }

    #checkout-error {
        background: #FEF2F2; color: #B91C1C;
        border: 1px solid #FECACA; border-radius: var(--radius-sm);
        padding: 12px 16px; font-size: .875rem;
        margin-bottom: 16px; display: none;
    }

    .cod-notice {
        background: #F0FDF4; border: 1px solid #86EFAC;
        border-radius: var(--radius-sm); padding: 16px;
        color: #15803D; font-size: .9rem;
        display: flex; align-items: flex-start; gap: 10px;
    }

    /* Order Summary */
    .summary-card {
        background: var(--white); border-radius: var(--radius);
        padding: 24px; box-shadow: var(--card-shadow);
        border: 1px solid var(--border);
        position: sticky; top: 24px;
    }
    .summary-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem; font-weight: 700; color: var(--navy);
        margin-bottom: 20px; padding-bottom: 12px;
        border-bottom: 1px solid var(--border);
    }
    #summary-items { display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px; }
    .summary-item {
        display: flex; align-items: flex-start; justify-content: space-between;
        gap: 12px;
    }
    .summary-item-info { display: flex; align-items: flex-start; gap: 8px; flex: 1; }
    .summary-item-qty {
        background: var(--primary); color: var(--navy);
        font-size: .7rem; font-weight: 700;
        padding: 2px 7px; border-radius: 999px; flex-shrink: 0;
    }
    .summary-item-name { font-size: .875rem; color: var(--navy); }
    .summary-item-price { font-size: .875rem; font-weight: 700; color: var(--navy); flex-shrink: 0; }

    .summary-totals { border-top: 1px solid var(--border); padding-top: 16px; }
    .summary-row {
        display: flex; justify-content: space-between;
        font-size: .875rem; color: var(--text-muted); margin-bottom: 8px;
    }
    .summary-row.total {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem; font-weight: 800; color: var(--navy);
        margin-top: 12px; padding-top: 12px; border-top: 2px solid var(--navy);
    }

    .btn-place-order {
        width: 100%; margin-top: 20px; padding: 16px;
        background: var(--primary); color: var(--navy);
        font-family: 'Outfit', sans-serif;
        font-size: 1.05rem; font-weight: 800;
        border: none; border-radius: var(--radius);
        cursor: pointer; transition: var(--transition);
        display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .btn-place-order:hover { background: var(--primary-dark); transform: translateY(-2px); }
    .btn-place-order:disabled { opacity: .6; cursor: not-allowed; transform: none; }
    .btn-place-order.loading::after {
        content: ''; width: 18px; height: 18px; border-radius: 50%;
        border: 2px solid rgba(0,0,0,.2); border-top-color: var(--navy);
        animation: spin .6s linear infinite; margin-left: 8px;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* Header */
    .checkout-header {
        background: var(--navy); padding: 16px 32px;
        display: flex; align-items: center; gap: 16px;
    }
    .checkout-header a { color: rgba(255,255,255,.7); font-size: .875rem; transition: .2s; }
    .checkout-header a:hover { color: var(--primary); }
    .checkout-header .sep { color: rgba(255,255,255,.2); }
    </style>
</head>
<body>

<!-- Checkout Header -->
<div class="checkout-header">
    <a href="<?= SITE_URL ?>/index.php">← Back to Menu</a>
    <span class="sep">|</span>
    <a href="<?= SITE_URL ?>/my-orders.php">📦 My Orders</a>
    <span class="sep">|</span>
    <span style="color:rgba(255,255,255,.5);font-size:.875rem;">
        Logged in as <strong style="color:var(--primary);"><?= escHtml($user['name']) ?></strong>
    </span>
</div>

<div class="checkout-page">
    <h1 class="checkout-title">🛍 Checkout</h1>

    <form id="checkout-form" novalidate>
    <div class="checkout-grid">

        <!-- Left: Form -->
        <div>

            <!-- Delivery Type -->
            <div class="form-card">
                <div class="form-card-title">🚗 Delivery Method</div>
                <div class="dt-toggle">
                    <button type="button" class="checkout-delivery-btn active" data-type="delivery">
                        🚗 Delivery
                    </button>
                    <button type="button" class="checkout-delivery-btn" data-type="pickup">
                        🏪 Pickup (5% off)
                    </button>
                </div>
            </div>

            <!-- Address -->
            <div class="form-card">
                <div class="form-card-title">📍 Delivery Details</div>

                <div class="form-row-2">
                    <div class="checkout-form-group">
                        <label class="checkout-label" for="full-name">Full Name</label>
                        <input type="text" id="full-name" class="checkout-input"
                               value="<?= escHtml($user['name']) ?>" required>
                    </div>
                    <div class="checkout-form-group">
                        <label class="checkout-label" for="phone">Phone Number *</label>
                        <input type="tel" id="phone" class="checkout-input" placeholder="+91 98303 91144" required>
                    </div>
                </div>

                <div class="checkout-form-group">
                    <label class="checkout-label" for="address">Delivery Address (India) *</label>
                    <input type="text" id="address" class="checkout-input"
                           placeholder="Flat / House No., Street, Area, Kolkata, West Bengal - 700029" required>
                </div>

                <div class="checkout-form-group">
                    <label class="checkout-label" for="notes">Order Notes (optional)</label>
                    <textarea id="notes" class="checkout-input" rows="2"
                              placeholder="Allergies, special requests..."></textarea>
                </div>
            </div>

            <!-- Payment -->
            <div class="form-card">
                <div class="form-card-title">💵 Payment Method</div>

                <div class="pay-methods">
                    <button type="button" class="pay-method-btn active" data-method="cod">
                        <div class="pay-method-icon">💵</div>
                        <div class="pay-method-label">Cash on Delivery / Pay on Pickup</div>
                        <div class="pay-method-sub">Pay in INR (₹) when your order arrives</div>
                    </button>
                </div>

                <!-- COD Section -->
                <div id="cod-section">
                    <div class="cod-notice">
                        <span>💵</span>
                        <span>Pay with cash in INR (<?= APP_CURRENCY ?>) when your order arrives at your door or at pickup. No online payment gateway is required.</span>
                    </div>
                </div>

            </div>

            <div id="checkout-error"></div>

        </div>

        <!-- Right: Summary -->
        <div>
            <div class="summary-card">
                <div class="summary-title">📋 Order Summary</div>

                <div id="summary-items">
                    <!-- Loaded by JS -->
                </div>

                <div class="checkout-coupon-section">
                    <label class="checkout-label" for="coupon-code">Discount Coupon</label>
                    <div class="coupon-input-group">
                        <input type="text" id="coupon-code" class="checkout-input" style="padding: 8px 12px; font-size: .875rem; text-transform: uppercase;" placeholder="e.g. SAVE10">
                        <button type="button" id="btn-apply-coupon" class="btn-update" style="padding: 8px 16px; border-radius: var(--radius-sm);">Apply</button>
                    </div>
                    <div id="coupon-message" class="coupon-message" style="display:none;"></div>
                </div>

                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="sum-subtotal"><?= APP_CURRENCY ?>0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Delivery</span>
                        <span id="sum-delivery"><?= APP_CURRENCY ?><?= number_format(DELIVERY_FEE, 2) ?></span>
                    </div>
                    <div class="summary-row" id="discount-row" style="display:none; color: var(--danger);">
                        <span id="discount-label">Discount</span>
                        <span id="sum-discount">-<?= APP_CURRENCY ?>0.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="sum-total"><?= APP_CURRENCY ?>0.00</span>
                    </div>
                </div>

                <button type="submit" class="btn-place-order" id="btn-place-order">
                    🎉 Place Order
                </button>

                <p style="text-align:center;font-size:.75rem;color:var(--text-muted);margin-top:12px;">
                    🔒 Secure & Encrypted
                </p>
            </div>
        </div>

    </div>
    </form>
</div>

<script src="<?= SITE_URL ?>/assets/js/checkout.js"></script>
</body>
</html>
