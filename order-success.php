<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$user = current_user();

$orderId = intval($_GET['id'] ?? 0);
if (!$orderId) { header('Location: ' . SITE_URL . '/index.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();
if (!$order) { header('Location: ' . SITE_URL . '/index.php'); exit; }

$iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
$iStmt->execute([$orderId]);
$items = $iStmt->fetchAll();

$statusMap = [
    'pending'          => 1,
    'received'         => 1,
    'preparing'        => 2,
    'out_for_delivery' => 3,
    'delivered'        => 4,
];
$isCancelled = ($order['status'] === 'cancelled');
$currentStep = $statusMap[$order['status']] ?? 1;
$stepLabels = [
    1 => 'Confirmed',
    2 => 'Preparing',
    3 => ($order['delivery_type'] === 'pickup' ? 'Ready for Pickup' : 'Out for Delivery'),
    4 => 'Delivered',
];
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
    <title>Order #<?= $order['id'] ?> — <?= escHtml(SITE_FULL_NAME) ?></title>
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

<main class="success-page">
    <div class="success-card">
        <div class="success-icon<?= $isCancelled ? ' success-icon--cancelled' : '' ?>" id="status-hero-icon">
            <?= $isCancelled ? '✕' : '✓' ?>
        </div>
        <h1 class="success-title" id="status-hero-title">
            <?= $isCancelled ? 'Order Cancelled' : ($order['status'] === 'delivered' ? 'Order Delivered!' : 'Order Confirmed!') ?>
        </h1>
        <p class="success-subtitle" id="status-hero-sub">
            <?= $isCancelled
                ? 'This order has been cancelled. Contact us if you have any questions.'
                : 'Estimated time: ' . escHtml(DELIVERY_TIME) . ' · Pay with cash on ' . ($order['delivery_type'] === 'pickup' ? 'pickup' : 'delivery') ?>
        </p>
        <div class="order-number-pill">
            Order #<?= $order['id'] ?> · <?= ucfirst($order['delivery_type']) ?>
        </div>
    </div>

    <div class="tracker-card">
        <div class="form-card-title" style="margin-bottom:6px;">
            <span>Live Order Status</span>
            <span id="live-status-pill" class="order-status status-<?= $order['status'] === 'out_for_delivery' ? 'delivery' : escHtml($order['status']) ?>">
                <?= escHtml(str_replace('_', ' ', $order['status'])) ?>
            </span>
        </div>

        <?php if ($isCancelled): ?>
            <div class="cancelled-banner" id="cancelled-banner" style="margin-top:14px;">
                This order was cancelled and will not be prepared.
            </div>
        <?php else: ?>
            <div class="cancelled-banner" id="cancelled-banner" style="display:none;margin-top:14px;">
                This order was cancelled and will not be prepared.
            </div>
            <div class="tracker-steps" id="tracker-steps">
                <div class="tracker-line"><div class="tracker-line-fill" id="tracker-line-fill" style="width: <?= (($currentStep - 1) / 3) * 100 ?>%"></div></div>
                <?php foreach ($stepLabels as $idx => $label):
                    $cls = $idx < $currentStep ? 'done' : ($idx === $currentStep ? 'active' : '');
                ?>
                    <div class="tracker-step <?= $cls ?>" data-step="<?= $idx ?>">
                        <div class="tracker-dot"><?= $idx < $currentStep ? '✓' : $idx ?></div>
                        <div class="tracker-label"><?= escHtml($label) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="tracker-card">
        <div class="form-card-title">Order Items</div>
        <div class="order-items">
            <?php foreach ($items as $item): ?>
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
        <div class="summary-totals" style="margin-bottom:0;">
            <div class="summary-row"><span>Subtotal</span><span><?= format_price($order['subtotal']) ?></span></div>
            <div class="summary-row"><span>Delivery Fee</span><span><?= $order['delivery_fee'] > 0 ? format_price($order['delivery_fee']) : 'Free' ?></span></div>
            <?php if (!empty($order['discount_amount']) && $order['discount_amount'] > 0): ?>
                <div class="summary-row discount"><span>Discount (<?= escHtml($order['coupon_code']) ?>)</span><span>-<?= format_price($order['discount_amount']) ?></span></div>
            <?php endif; ?>
            <div class="summary-row total"><span>Total</span><span><?= format_price($order['total']) ?></span></div>
        </div>
    </div>

    <div class="success-actions">
        <a href="<?= SITE_URL ?>/my-orders.php" class="btn-header btn-ghost" style="border:1px solid var(--border);background:var(--surface);">View All Orders</a>
        <a href="<?= SITE_URL ?>/index.php" class="btn-header btn-primary-pill">Order More</a>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
(function() {
    const orderId = <?= (int)$order['id'] ?>;
    const siteUrl = document.documentElement.dataset.siteUrl || '';
    let currentStatus = <?= json_encode($order['status']) ?>;
    const statusMap = { pending: 1, received: 1, preparing: 2, out_for_delivery: 3, delivered: 4 };

    function renderStatus(status) {
        const pill = document.getElementById('live-status-pill');
        if (pill) {
            pill.textContent = status.replace(/_/g, ' ');
            pill.className = 'order-status status-' + (status === 'out_for_delivery' ? 'delivery' : status);
        }
        if (status === 'cancelled') {
            const steps = document.getElementById('tracker-steps');
            const banner = document.getElementById('cancelled-banner');
            if (steps) steps.style.display = 'none';
            if (banner) banner.style.display = 'block';
            const icon = document.getElementById('status-hero-icon');
            const title = document.getElementById('status-hero-title');
            if (icon) { icon.textContent = '✕'; icon.classList.add('success-icon--cancelled'); }
            if (title) title.textContent = 'Order Cancelled';
            return;
        }
        const activeStep = statusMap[status] || 1;
        const lineFill = document.getElementById('tracker-line-fill');
        if (lineFill) {
            lineFill.style.width = `${((activeStep - 1) / 3) * 100}%`;
        }
        document.querySelectorAll('#tracker-steps .tracker-step').forEach(el => {
            const step = parseInt(el.dataset.step, 10);
            el.classList.remove('done', 'active');
            const dot = el.querySelector('.tracker-dot');
            if (step < activeStep) {
                el.classList.add('done');
                if (dot) dot.textContent = '✓';
            } else if (step === activeStep) {
                el.classList.add('active');
                if (dot) dot.textContent = String(step);
            } else if (dot) {
                dot.textContent = String(step);
            }
        });
        if (status === 'delivered') {
            const title = document.getElementById('status-hero-title');
            if (title) title.textContent = 'Order Delivered!';
        }
    }

    if (currentStatus !== 'delivered' && currentStatus !== 'cancelled') {
        const timer = setInterval(async () => {
            try {
                const res = await fetch(`${siteUrl}/api/orders.php?action=get_order&id=${orderId}`);
                const data = await res.json();
                if (data.success && data.order && data.order.status !== currentStatus) {
                    currentStatus = data.order.status;
                    renderStatus(currentStatus);
                    if (currentStatus === 'delivered' || currentStatus === 'cancelled') {
                        clearInterval(timer);
                    }
                }
            } catch (_) {}
        }, 15000);
    }
})();
</script>
</body>
</html>
