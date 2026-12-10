<?php
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

$items = $pdo->query("
    SELECT mi.*, c.name as category_name
    FROM menu_items mi
    JOIN categories c ON mi.category_id = c.id
    ORDER BY c.sort_order, mi.sort_order, mi.id
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Items — Admin | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BOOTSTRAP_ICONS_CDN ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
</head>
<body>
<div class="admin-layout">

<aside class="admin-sidebar">
    <div class="sidebar-logo">
        <img src="<?= escHtml(get_site_logo()) ?>" alt="<?= SITE_NAME ?> Logo" class="sidebar-logo-img">
        <span class="sidebar-badge">Admin</span>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Management</div>
        <a href="<?= SITE_URL ?>/admin/index.php" class="nav-link"><span class="nav-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span> Orders</a>
        <a href="<?= SITE_URL ?>/admin/menu.php" class="nav-link active"><span class="nav-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></span> Menu Items</a>
        <a href="<?= SITE_URL ?>/admin/categories.php" class="nav-link"><span class="nav-icon"><i class="bi bi-folder" aria-hidden="true"></i></span> Categories</a>
        <a href="<?= SITE_URL ?>/admin/coupons.php" class="nav-link"><span class="nav-icon"><i class="bi bi-tag" aria-hidden="true"></i></span> Coupons</a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="nav-link"><span class="nav-icon"><i class="bi bi-palette" aria-hidden="true"></i></span> Branding &amp; Logo</a>
        <div class="nav-section-label">Actions</div>
        <a href="<?= SITE_URL ?>/admin/item-edit.php" class="nav-link"><span class="nav-icon"><i class="bi bi-plus-lg" aria-hidden="true"></i></span> Add New Item</a>
        <a href="<?= SITE_URL ?>/index.php" class="nav-link" target="_blank"><span class="nav-icon"><i class="bi bi-globe" aria-hidden="true"></i></span> View Site</a>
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

<main class="admin-main">
    <div class="admin-topbar">
        <div class="topbar-title"><i class="bi bi-egg-fried" aria-hidden="true"></i> Menu Items</div>
        <div class="topbar-right">
            <a href="<?= SITE_URL ?>/admin/item-edit.php" class="topbar-btn btn-primary">+ Add New Item</a>
        </div>
    </div>

    <div class="admin-content">

        <div class="table-card">
            <div class="table-card-header">
                <div class="table-card-title">All Menu Items (<?= count($items) ?>)</div>
                <div class="table-filters">
                    <input type="text" class="filter-input" id="table-search" placeholder="Search items...">
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Base Price</th>
                            <th>Sizes</th>
                            <th>Active</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:40px;color:#6B7280;">No items yet. <a href="<?= SITE_URL ?>/admin/item-edit.php" style="color:var(--primary);">Add one!</a></td></tr>
                        <?php else: foreach ($items as $item): ?>
                        <tr class="searchable-row">
                            <td>
                                <?php
                                    $itemImgSrc = $item['image']
                                        ? SITE_URL . '/assets/images/menu/' . escHtml($item['image'])
                                        : SITE_URL . '/assets/images/default-food.jpg';
                                ?>
                                <img src="<?= $itemImgSrc ?>"
                                     onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/default-food.jpg';"
                                     alt="<?= escHtml($item['name']) ?>"
                                     style="width:52px;height:42px;object-fit:cover;border-radius:6px;">
                            </td>
                            <td><strong><?= escHtml($item['name']) ?></strong>
                                <?php if ($item['description']): ?>
                                    <br><small style="color:var(--text-muted);"><?= escHtml(substr($item['description'], 0, 60)) ?><?= strlen($item['description']) > 60 ? '...' : '' ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= escHtml($item['category_name']) ?></td>
                            <td><?= APP_CURRENCY . number_format($item['base_price'], 2) ?></td>
                            <td><?= $item['has_sizes'] ? '<span class="status-badge status-received">Yes</span>' : '—' ?></td>
                            <td>
                                <label class="toggle-switch">
                                    <input type="checkbox" class="item-toggle" data-item-id="<?= $item['id'] ?>"
                                           <?= $item['is_active'] ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                            </td>
                            <td>
                                <a href="<?= SITE_URL ?>/admin/item-edit.php?id=<?= $item['id'] ?>" class="action-btn btn-edit"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                <button class="action-btn btn-delete btn-delete-item" data-item-id="<?= $item['id'] ?>" style="margin-left:4px;"><i class="bi bi-trash" aria-hidden="true"></i> Del</button>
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
