<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

require_login();
$user = current_user();

$ordersStmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$ordersStmt->execute([$user['id']]);
$orders = $ordersStmt->fetchAll();

$orderIds = array_column($orders, 'id');
$itemsByOrder = [];
if (!empty($orderIds)) {
    $inClause = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($inClause)");
    $itemsStmt->execute($orderIds);
    $allOrderItems = $itemsStmt->fetchAll();
    foreach ($allOrderItems as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders — <?= SITE_FULL_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
    <style>
        body { display: flex; flex-direction: column; min-height: 100vh; }
        /* Override: no cart sidebar on this page, so remove the extra right padding */
        .site-header { padding-right: 24px !important; }
        .orders-page { margin-right: auto !important; }
        .orders-page { max-width: 900px; margin: 40px auto; padding: 0 24px; flex: 1; width: 100%; box-sizing: border-box; }
        .orders-title { font-family: 'Outfit', sans-serif; font-size: 2rem; font-weight: 800; color: var(--navy); margin-bottom: 24px; }
        
        .order-card { background: var(--white); border-radius: var(--radius); border: 1px solid var(--border); box-shadow: var(--card-shadow); padding: 24px; margin-bottom: 20px; transition: var(--transition); }
        .order-card:hover { box-shadow: var(--card-hover); border-color: var(--primary); }
        
        .order-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid var(--border); padding-bottom: 16px; margin-bottom: 16px; flex-wrap: wrap; gap: 12px; }
        .order-id { font-size: 1.2rem; font-weight: 700; color: var(--navy); }
        .order-date { font-size: 0.85rem; color: var(--text-muted); }
        .order-status { font-size: 0.8rem; font-weight: 700; padding: 4px 12px; border-radius: 999px; text-transform: uppercase; }
        
        .status-pending { background: #FEF3C7; color: #D97706; }
        .status-received { background: #DBEAFE; color: #1D4ED8; }
        .status-preparing { background: #E0E7FF; color: #4338CA; }
        .status-delivery { background: #FFEDD5; color: #C2410C; }
        .status-delivered { background: #D1FAE5; color: #059669; }
        .status-cancelled { background: #FEE2E2; color: #B91C1C; }
        
        .order-items { display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px; }
        .order-item { display: flex; justify-content: space-between; font-size: 0.9rem; }
        .order-item-name { color: var(--navy); font-weight: 600; }
        .order-item-meta { font-size: 0.75rem; color: var(--text-muted); }
        .order-item-price { font-weight: 600; color: var(--navy); }
        
        .order-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border); padding-top: 16px; }
        .order-total { font-family: 'Outfit', sans-serif; font-size: 1.3rem; font-weight: 700; color: var(--navy); }
        
        .empty-orders { text-align: center; padding: 60px 20px; background: var(--white); border-radius: var(--radius); border: 1px solid var(--border); }
        .empty-orders-icon { font-size: 3rem; margin-bottom: 16px; opacity: 0.5; }
        .btn-return { display: inline-block; background: var(--primary); color: var(--navy); padding: 12px 24px; border-radius: 999px; font-weight: 700; margin-top: 20px; transition: 0.2s; }
        .btn-return:hover { background: var(--primary-dark); }
        
        @media (max-width: 600px) {
            .order-header { flex-direction: column; align-items: flex-start; }
            .order-footer { flex-direction: column; align-items: flex-start; gap: 8px; }
            .orders-title { font-size: 1.5rem; }
            .orders-page { margin: 24px auto; padding: 0 16px; }
        }
    </style>
</head>
<body>

<header class="site-header">
    <a href="<?= SITE_URL ?>/index.php" class="logo">
        <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= SITE_NAME ?> Logo">
        <span><?= SITE_NAME ?></span>
    </a>
    <div class="header-right">
        <div class="user-menu">
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= SITE_URL ?>/admin/" class="btn-header btn-register">⚙ Admin</a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/index.php" class="btn-header btn-login">🍕 <span class="btn-text">Menu</span></a>
            <span class="user-name">👤 <span class="user-name-text"><?= escHtml($user['name']) ?></span></span>
            <button class="btn-logout" onclick="logoutUser()">Logout</button>
        </div>
    </div>
</header>

<div class="orders-page">
    <h1 class="orders-title">My Orders</h1>
    
    <?php if (empty($orders)): ?>
        <div class="empty-orders">
            <div class="empty-orders-icon">🛒</div>
            <h2>You haven't placed any orders yet.</h2>
            <p style="color:var(--text-muted); margin-top:8px;">Looks like you haven't made your first order.</p>
            <a href="<?= SITE_URL ?>/index.php" class="btn-return">Browse Menu</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-id">Order #<?= $order['id'] ?></div>
                        <div class="order-date"><?= date('F j, Y, g:i a', strtotime($order['created_at'])) ?> • <?= $order['delivery_type'] === 'delivery' ? '🚗 Delivery' : '🏪 Pickup' ?></div>
                    </div>
                    <div class="order-status <?= get_status_class($order['status']) ?>">
                        <?= get_status_label($order['status']) ?>
                    </div>
                </div>
                
                <div class="order-items">
                    <?php 
                    $items = $itemsByOrder[$order['id']] ?? [];
                    foreach ($items as $item): 
                    ?>
                    <div class="order-item">
                        <div>
                            <span class="order-item-name"><?= $item['quantity'] ?>x <?= escHtml($item['item_name']) ?></span>
                            <?php if ($item['size_label']): ?>
                                <div class="order-item-meta">Size: <?= escHtml($item['size_label']) ?></div>
                            <?php endif; ?>
                            <?php if ($item['options_label']): ?>
                                <div class="order-item-meta">Options: <?= escHtml($item['options_label']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="order-item-price"><?= APP_CURRENCY . number_format($item['unit_price'] * $item['quantity'], 2) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-footer">
                    <div>
                        <?php if ($order['discount_amount'] > 0): ?>
                            <div style="font-size:0.85rem; color:var(--danger); margin-bottom:4px; font-weight:600;">Discount: -<?= APP_CURRENCY . number_format($order['discount_amount'], 2) ?></div>
                        <?php endif; ?>
                        <div style="font-size:0.85rem; color:var(--text-muted);">Delivery: <?= APP_CURRENCY . number_format($order['delivery_fee'], 2) ?></div>
                    </div>
                    <div class="order-total">Total: <?= APP_CURRENCY . number_format($order['total'], 2) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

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
        <a href="https://klubb10.com/" target="_blank" rel="noopener" style="color:var(--primary);">klubb10.com</a>
    </div>
    <div class="footer-row" style="margin-top: 10px; font-size: 0.78rem; opacity: 0.8;">
        <span class="footer-copy">Copyright &copy; <?= date('Y') ?> KLUBB 10 A Unit of KLUBB STORIES HOSPITALITY PVT. LTD. | All Rights Reserved.</span>
    </div>
</footer>

<script>
function logoutUser() {
    fetch('<?= SITE_URL ?>/api/auth.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=logout'
    }).then(r => r.json()).then(d => {
        if (d.success) window.location.href = d.redirect || '<?= SITE_URL ?>/index.php';
    });
}
</script>
</body>
</html>
