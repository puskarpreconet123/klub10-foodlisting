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
    foreach ($itemsStmt->fetchAll() as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#300711">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= SITE_URL ?>/manifest.webmanifest">
    <title>My Orders — <?= escHtml(SITE_FULL_NAME) ?></title>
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

<main class="orders-page">
    <h1 class="orders-title">My Orders</h1>

    <?php if (empty($orders)): ?>
        <div class="empty-orders">
            <div class="empty-orders-icon"><i class="bi bi-bag" aria-hidden="true"></i></div>
            <h2 style="font-size:1.25rem;margin-bottom:6px;color:var(--ink);">No orders yet</h2>
            <p style="font-size:.9rem;color:var(--ink-muted);margin-bottom:20px;">Explore our menu and place your first order!</p>
            <a href="<?= SITE_URL ?>/index.php" class="btn-header btn-primary-pill">Browse Menu</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order):
            $statusClass = 'status-' . ($order['status'] === 'out_for_delivery' ? 'delivery' : $order['status']);
            $orderItems = $itemsByOrder[$order['id']] ?? [];
        ?>
            <article class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-id">Order #<?= $order['id'] ?></div>
                        <div class="order-date">
                            <?= date('M j, Y · g:i A', strtotime($order['created_at'])) ?> · <?= ucfirst($order['delivery_type']) ?>
                        </div>
                    </div>
                    <span class="order-status <?= escHtml($statusClass) ?>">
                        <?= escHtml(str_replace('_', ' ', $order['status'])) ?>
                    </span>
                </div>

                <div class="order-items">
                    <?php foreach ($orderItems as $item): ?>
                        <div class="order-item">
                            <div>
                                <div class="order-item-name"><?= intval($item['quantity']) ?>× <?= escHtml($item['item_name']) ?></div>
                                <?php if (!empty($item['size_label'])): ?>
                                    <div class="order-item-meta">Size: <?= escHtml($item['size_label']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="order-item-price"><?= format_price($item['unit_price'] * $item['quantity']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="order-footer">
                    <div class="order-total">Total: <?= format_price($order['total']) ?></div>
                    <a href="<?= SITE_URL ?>/order-success.php?id=<?= $order['id'] ?>" class="btn-track-order">
                        Track Order →
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
