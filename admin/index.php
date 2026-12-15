<?php
$reqPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/admin/', PHP_URL_PATH);
if (preg_match('#/admin/([^/]+)/?$#', $reqPath, $m)) {
    $adminPage = $m[1];
    if ($adminPage !== 'index' && $adminPage !== 'index.php' && !str_ends_with($adminPage, '.php')) {
        $rootAdmin = realpath(__DIR__);
        $targetAdminPhp = realpath(__DIR__ . '/' . $adminPage . '.php');
        if ($targetAdminPhp !== false && $rootAdmin !== false && str_starts_with($targetAdminPhp, $rootAdmin . DIRECTORY_SEPARATOR) && is_file($targetAdminPhp)) {
            $prefix = substr($reqPath, 0, strrpos($reqPath, '/admin/'));
            $_SERVER['SCRIPT_FILENAME'] = $targetAdminPhp;
            $_SERVER['SCRIPT_NAME'] = $prefix . '/admin/' . $adminPage . '.php';
            require $targetAdminPhp;
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

// Stats
$totalOrders  = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','received','preparing')")->fetchColumn();
$totalItems   = $pdo->query("SELECT COUNT(*) FROM menu_items WHERE is_active=1")->fetchColumn();

// Recent orders
$orders = $pdo->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 50")->fetchAll();

$statusOptions = ['pending','received','preparing','out_for_delivery','delivered','cancelled'];
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Orders | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BOOTSTRAP_ICONS_CDN ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
    <script>(function(){try{var t=localStorage.getItem('k10_admin_theme')||'light';document.documentElement.setAttribute('data-theme',t);if(localStorage.getItem('k10_admin_sidebar_collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed');}}catch(e){document.documentElement.setAttribute('data-theme','light');}})();</script>
</head>
<body>
<div class="admin-layout">

<?php
$activeAdminPage = 'orders';
$adminPageTitle = 'Orders';
$pendingOrdersCount = (int) $pendingOrders;
$topbarSearchPlaceholder = 'Search orders or customers...';
require __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- ─── Main Content ─────────────────────────────────────── -->
<main class="admin-main">
    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="admin-content">
        <div class="page-hero-header">
            <div class="page-hero-left">
                <div class="page-hero-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></div>
                <div>
                    <h1 class="page-hero-title">Orders</h1>
                    <p class="page-hero-subtitle">Track and manage customer orders in real time</p>
                </div>
            </div>
            <div class="page-hero-right">
                <span class="page-updated-pill"><i class="bi bi-clock" aria-hidden="true"></i> Last updated: <?= date('H:i') ?></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card orders">
                <div class="stat-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
                <div>
                    <div class="stat-value"><?= $totalOrders ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
            </div>
            <div class="stat-card revenue">
                <div class="stat-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></div>
                <div>
                    <div class="stat-value"><?= APP_CURRENCY . number_format($totalRevenue, 0) ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>
            <div class="stat-card pending">
                <div class="stat-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></div>
                <div>
                    <div class="stat-value"><?= $pendingOrders ?></div>
                    <div class="stat-label">Active Orders</div>
                </div>
            </div>
            <div class="stat-card items">
                <div class="stat-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></div>
                <div>
                    <div class="stat-value"><?= $totalItems ?></div>
                    <div class="stat-label">Menu Items</div>
                </div>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="table-card">
            <div class="table-card-header">
                <div class="table-card-title">Recent Orders</div>
                <div class="table-filters">
                    <select class="filter-select" id="status-filter" aria-label="Filter orders by status">
                        <option value="">All Statuses</option>
                        <?php foreach ($statusOptions as $s): ?>
                        <option value="<?= $s ?>"><?= get_status_label($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table class="data-table orders-table" id="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Delivery</th>
                            <th>Status</th>
                            <th>Update Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                        <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text-muted);">No orders yet.</td></tr>
                        <?php else: foreach ($orders as $o): ?>
                        <tr class="order-row searchable-row" data-status="<?= $o['status'] ?>">
                            <td class="col-order-id"><strong>#<?= $o['id'] ?></strong></td>
                            <td class="col-order-customer"><?= escHtml($o['customer_name']) ?></td>
                            <td class="col-order-date" style="white-space:nowrap;font-size:.8rem;"><?= date('d M, H:i', strtotime($o['created_at'])) ?></td>
                             <td class="col-order-total">
                                 <strong><?= APP_CURRENCY . number_format($o['total'], 2) ?></strong>
                                 <?php if (!empty($o['coupon_code'])): ?>
                                     <br><small style="color:var(--danger);font-size:.7rem;white-space:nowrap;">Discount: -<?= APP_CURRENCY . number_format($o['discount_amount'], 2) ?> (<?= escHtml($o['coupon_code']) ?>)</small>
                                 <?php endif; ?>
                             </td>
                            <td class="col-order-payment">
                                <span class="payment-badge payment-cod"><i class="bi bi-cash-stack" aria-hidden="true"></i> COD</span>
                            </td>
                            <td class="col-order-delivery"><?= $o['delivery_type'] === 'delivery' ? '<i class="bi bi-truck" aria-hidden="true"></i>' : '<i class="bi bi-shop" aria-hidden="true"></i>' ?></td>
                            <td class="col-order-status">
                                <span class="status-badge <?= get_status_class($o['status']) ?>">
                                    <?= get_status_label($o['status']) ?>
                                </span>
                            </td>
                            <td class="col-order-actions">
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <select class="status-select">
                                        <?php foreach ($statusOptions as $s): ?>
                                        <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>>
                                            <?= get_status_label($s) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn-update btn-update-status" data-order-id="<?= $o['id'] ?>">
                                        Update
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <div class="table-footer-left">
                    <?php $ordersShownCount = count($orders); ?>
                    <div class="pagination-summary" id="orders-pagination-summary">
                        Showing <?= $ordersShownCount ? 1 : 0 ?> to <?= min(10, $ordersShownCount) ?> of <?= $ordersShownCount ?> orders
                    </div>
                    <select class="page-size-select" id="orders-page-size" aria-label="Orders per page">
                        <option value="10" selected>10 / page</option>
                        <option value="20">20 / page</option>
                        <option value="50">50 / page</option>
                        <option value="all">Show All</option>
                    </select>
                </div>
                <div class="table-pagination" id="orders-pagination-controls" aria-label="Orders pagination"></div>
            </div>
        </div>

    </div>
</main>

</div>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
