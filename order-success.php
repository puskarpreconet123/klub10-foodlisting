<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$user = current_user();

$orderId = intval($_GET['id'] ?? 0);
if (!$orderId) { header('Location: ' . SITE_URL . '/index.php'); exit; }

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();
if (!$order) { header('Location: ' . SITE_URL . '/index.php'); exit; }

// Fetch items
$iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
$iStmt->execute([$orderId]);
$items = $iStmt->fetchAll();

$statusSteps = ['pending','received','preparing','out_for_delivery','delivered'];
$currentStep = array_search($order['status'], $statusSteps);
if ($currentStep === false) $currentStep = 0;
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed — <?= SITE_FULL_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
    <style>
    body { background: #F4F6F9; }
    .success-page { max-width: 760px; margin: 0 auto; padding: 40px 20px; }
    .success-hero {
        background: linear-gradient(135deg, var(--navy) 0%, #2D2D44 100%);
        border-radius: var(--radius-lg);
        padding: 40px 32px; text-align: center; color: var(--white);
        margin-bottom: 28px; position: relative; overflow: hidden;
    }
    .success-hero::before {
        content: ''; position: absolute; inset: 0;
        background: url("data:image/svg+xml,%3Csvg...%3E%3C/svg%3E") center/cover;
        opacity: .05;
    }
    .success-icon {
        width: 80px; height: 80px; border-radius: 50%;
        background: var(--primary);
        display: flex; align-items: center; justify-content: center;
        font-size: 2.5rem; margin: 0 auto 20px;
        box-shadow: 0 0 0 12px rgba(245,166,35,.2);
        animation: pop .5s cubic-bezier(.34,1.56,.64,1);
    }
    @keyframes pop { from { transform: scale(0); } to { transform: scale(1); } }
    .success-title {
        font-family: 'Outfit', sans-serif;
        font-size: 2rem; font-weight: 800; margin-bottom: 8px;
    }
    .success-subtitle { opacity: .75; font-size: 1rem; }
    .order-number {
        margin-top: 16px;
        display: inline-block;
        background: rgba(255,255,255,.1);
        border: 1px solid rgba(255,255,255,.2);
        border-radius: 999px; padding: 6px 20px;
        font-size: .875rem; font-weight: 600;
    }

    /* Status Tracker */
    .status-card {
        background: var(--white); border-radius: var(--radius);
        padding: 28px 32px; box-shadow: var(--card-shadow);
        border: 1px solid var(--border); margin-bottom: 20px;
    }
    .status-card-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1rem; font-weight: 700; color: var(--navy);
        margin-bottom: 24px;
    }
    .status-tracker {
        display: flex; align-items: flex-start;
        position: relative;
    }
    .status-tracker::before {
        content: ''; position: absolute;
        top: 20px; left: 20px; right: 20px;
        height: 3px; background: var(--border); z-index: 0;
    }
    .status-step {
        flex: 1; display: flex; flex-direction: column; align-items: center;
        position: relative; z-index: 1;
    }
    .step-dot {
        width: 40px; height: 40px; border-radius: 50%;
        border: 3px solid var(--border); background: var(--white);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem; margin-bottom: 8px;
        transition: all .4s ease;
    }
    .step-dot.done   { border-color: var(--success); background: var(--success); }
    .step-dot.active { border-color: var(--primary); background: var(--primary); animation: pulse-dot 1.5s ease-in-out infinite; }
    @keyframes pulse-dot {
        0%,100% { box-shadow: 0 0 0 0 rgba(245,166,35,.4); }
        50%      { box-shadow: 0 0 0 8px rgba(245,166,35,0); }
    }
    .step-label {
        font-size: .72rem; font-weight: 600; color: var(--text-muted);
        text-align: center; line-height: 1.3; text-transform: uppercase; letter-spacing: .3px;
    }
    .step-label.active { color: var(--primary); }
    .step-label.done   { color: var(--success); }

    /* Order Items */
    .items-card {
        background: var(--white); border-radius: var(--radius);
        padding: 24px 28px; box-shadow: var(--card-shadow);
        border: 1px solid var(--border); margin-bottom: 20px;
    }
    .items-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .items-table th {
        text-align: left; padding: 8px 0; font-size: .72rem; font-weight: 600;
        color: var(--text-muted); text-transform: uppercase;
        border-bottom: 1px solid var(--border);
    }
    .items-table td { padding: 12px 0; border-bottom: 1px solid var(--bg); }
    .items-table tr:last-child td { border-bottom: none; }
    .items-table tfoot td {
        padding-top: 16px; font-weight: 700;
        font-family: 'Outfit', sans-serif; color: var(--navy);
    }

    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; }
    .info-box {
        background: var(--bg); border-radius: var(--radius-sm);
        padding: 14px 16px; border: 1px solid var(--border);
    }
    .info-box-label { font-size: .72rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px; }
    .info-box-val { font-weight: 600; color: var(--navy); font-size: .9rem; }

    .btn-back-menu {
        display: block; text-align: center;
        background: var(--primary); color: var(--navy);
        font-family: 'Outfit', sans-serif; font-size: 1rem; font-weight: 700;
        padding: 14px 32px; border-radius: var(--radius);
        transition: var(--transition);
    }
    .btn-back-menu:hover { background: var(--primary-dark); transform: translateY(-2px); }
    @media(max-width:600px) { .info-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="success-page">

    <!-- Success Hero -->
    <div class="success-hero">
        <div class="success-icon">✓</div>
        <h1 class="success-title">Order Placed!</h1>
        <p class="success-subtitle">
            We received your order. Pay with cash (<?= APP_CURRENCY ?>) on delivery or pickup.
        </p>
        <div class="order-number">Order #<?= $orderId ?></div>
    </div>

    <!-- Status Tracker -->
    <div class="status-card" style="text-align: center; padding: 40px 20px;">
        <div style="font-size: 3rem; margin-bottom: 16px;">🛵</div>
        <h2 style="font-family: 'Outfit', sans-serif; color: var(--navy); margin-bottom: 8px;">Order Placed!</h2>
        <p style="color: var(--text-muted); font-size: 1.1rem; font-weight: 500;">Your order has been received and will be delivered soon.</p>
    </div>

    <!-- Order Info -->
    <div class="info-grid">
        <div class="info-box">
            <div class="info-box-label">Payment Method</div>
            <div class="info-box-val">
                💵 Cash on Delivery / Pickup (INR)
            </div>
        </div>
        <div class="info-box">
            <div class="info-box-label">Delivery Type</div>
            <div class="info-box-val">
                <?= $order['delivery_type'] === 'delivery' ? '🚗 Home Delivery' : '🏪 Pickup' ?>
            </div>
        </div>
        <div class="info-box">
            <div class="info-box-label">Delivery Address</div>
            <div class="info-box-val"><?= $order['delivery_address'] ? escHtml($order['delivery_address']) : 'N/A' ?></div>
        </div>
        <div class="info-box">
            <div class="info-box-label">Estimated Time</div>
            <div class="info-box-val">⏱ <?= DELIVERY_TIME ?></div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="items-card">
        <div class="status-card-title">🍽 Your Items</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Size</th>
                    <th style="text-align:center;">Qty</th>
                    <th style="text-align:right;">Price</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= escHtml($item['item_name']) ?></td>
                    <td><?= $item['size_label'] ? escHtml($item['size_label']) : '—' ?></td>
                    <td style="text-align:center;"><?= $item['quantity'] ?></td>
                    <td style="text-align:right;font-weight:600;"><?= APP_CURRENCY . number_format($item['unit_price'] * $item['quantity'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Subtotal</td>
                    <td style="text-align:right;"><?= APP_CURRENCY . number_format($order['subtotal'], 2) ?></td>
                </tr>
                <?php if (isset($order['discount_amount']) && floatval($order['discount_amount']) > 0): ?>
                <tr>
                    <td colspan="3" style="color:var(--danger);">Discount (<?= escHtml($order['coupon_code'] ?? 'Coupon') ?>)</td>
                    <td style="text-align:right;color:var(--danger);font-weight:600;">-<?= APP_CURRENCY . number_format($order['discount_amount'], 2) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td colspan="3">Delivery</td>
                    <td style="text-align:right;"><?= $order['delivery_fee'] > 0 ? APP_CURRENCY . number_format($order['delivery_fee'], 2) : 'Free' ?></td>
                </tr>
                <tr>
                    <td colspan="3" style="font-size:1.1rem;">Total</td>
                    <td style="text-align:right;font-size:1.1rem;color:var(--primary);"><?= APP_CURRENCY . number_format($order['total'], 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <a href="<?= SITE_URL ?>/index.php" class="btn-back-menu">← Order More Food</a>

</div>

</body>
</html>
