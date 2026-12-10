<?php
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
</head>
<body>
<div class="admin-layout">

<!-- ─── Sidebar ─────────────────────────────────────────── -->
<aside class="admin-sidebar">
    <div class="sidebar-logo">
        <img src="<?= escHtml(get_site_logo()) ?>" alt="<?= SITE_NAME ?> Logo" class="sidebar-logo-img">
        <span class="sidebar-badge">Admin</span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Management</div>
        <a href="<?= SITE_URL ?>/admin/index.php" class="nav-link active">
            <span class="nav-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span> Orders
            <?php if ($pendingOrders): ?>
                <span class="nav-badge"><?= $pendingOrders ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/menu.php" class="nav-link">
            <span class="nav-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></span> Menu Items
        </a>
        <a href="<?= SITE_URL ?>/admin/categories.php" class="nav-link">
            <span class="nav-icon"><i class="bi bi-folder" aria-hidden="true"></i></span> Categories
        </a>
        <a href="<?= SITE_URL ?>/admin/coupons.php" class="nav-link">
            <span class="nav-icon"><i class="bi bi-tag" aria-hidden="true"></i></span> Coupons
        </a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="nav-link">
            <span class="nav-icon"><i class="bi bi-palette" aria-hidden="true"></i></span> Branding &amp; Logo
        </a>
        <div class="nav-section-label">Actions</div>
        <a href="<?= SITE_URL ?>/admin/item-edit.php" class="nav-link">
            <span class="nav-icon"><i class="bi bi-plus-lg" aria-hidden="true"></i></span> Add New Item
        </a>
        <a href="<?= SITE_URL ?>/index.php" class="nav-link" target="_blank">
            <span class="nav-icon"><i class="bi bi-globe" aria-hidden="true"></i></span> View Site
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
            <div>
                <div class="sidebar-user-name"><?= escHtml($user['name']) ?></div>
                <div class="sidebar-user-role">Administrator</div>
            </div>
        </div>
        <a href="<?= SITE_URL ?>/logout.php" class="sidebar-logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Logout</a>
    </div>
</aside>

<!-- ─── Main Content ─────────────────────────────────────── -->
<main class="admin-main">
    <div class="admin-topbar">
        <div class="topbar-title"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Orders Dashboard</div>
        <div class="topbar-right">
            <span style="font-size:.8rem;color:var(--text-muted);">
                Last updated: <?= date('H:i') ?>
            </span>
        </div>
    </div>

    <div class="admin-content">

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
                    <input type="text" class="filter-input" id="table-search" placeholder="Search...">
                    <select class="filter-select" id="status-filter">
                        <option value="">All Statuses</option>
                        <?php foreach ($statusOptions as $s): ?>
                        <option value="<?= $s ?>"><?= get_status_label($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table class="data-table">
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
                        <tr><td colspan="8" style="text-align:center;padding:40px;color:#6B7280;">No orders yet.</td></tr>
                        <?php else: foreach ($orders as $o): ?>
                        <tr class="order-row searchable-row" data-status="<?= $o['status'] ?>">
                            <td><strong>#<?= $o['id'] ?></strong></td>
                            <td><?= escHtml($o['customer_name']) ?></td>
                            <td style="white-space:nowrap;font-size:.8rem;"><?= date('d M, H:i', strtotime($o['created_at'])) ?></td>
                             <td>
                                 <strong><?= APP_CURRENCY . number_format($o['total'], 2) ?></strong>
                                 <?php if (!empty($o['coupon_code'])): ?>
                                     <br><small style="color:var(--danger);font-size:.7rem;white-space:nowrap;">Discount: -<?= APP_CURRENCY . number_format($o['discount_amount'], 2) ?> (<?= escHtml($o['coupon_code']) ?>)</small>
                                 <?php endif; ?>
                             </td>
                            <td>
                                <span class="payment-badge payment-cod"><i class="bi bi-cash-stack" aria-hidden="true"></i> COD</span>
                            </td>
                            <td><?= $o['delivery_type'] === 'delivery' ? '<i class="bi bi-truck" aria-hidden="true"></i>' : '<i class="bi bi-shop" aria-hidden="true"></i>' ?></td>
                            <td>
                                <span class="status-badge <?= get_status_class($o['status']) ?>">
                                    <?= get_status_label($o['status']) ?>
                                </span>
                            </td>
                            <td>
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
        </div>

    </div>
</main>

</div>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
