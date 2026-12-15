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

$categories = $pdo->query("
    SELECT c.id, c.name, COUNT(mi.id) as item_count
    FROM categories c
    LEFT JOIN menu_items mi ON mi.category_id = c.id
    GROUP BY c.id
    ORDER BY c.sort_order, c.id
")->fetchAll();

$totalCount    = count($items);
$activeCount   = count(array_filter($items, fn($i) => !empty($i['is_active'])));
$inactiveCount = $totalCount - $activeCount;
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
    <script>(function(){try{var t=localStorage.getItem('k10_admin_theme')||'light';document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');}})();</script>
</head>
<body>
<div class="admin-layout">

<?php
$activeAdminPage = 'menu';
$topbarSearchPlaceholder = 'Search menu items...';
require __DIR__ . '/../includes/admin_sidebar.php';
?>

<main class="admin-main">
    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="admin-content">

        <div class="page-hero-header">
            <div class="page-hero-left">
                <div class="page-hero-icon"><i class="bi bi-bell-fill" aria-hidden="true"></i></div>
                <div>
                    <h1 class="page-hero-title">Menu Items</h1>
                    <p class="page-hero-subtitle">Manage your restaurant menu items</p>
                </div>
            </div>

            <div class="page-hero-right">
                <div class="kpi-strip">
                    <div class="kpi-card">
                        <div class="kpi-badge total"><i class="bi bi-egg-fried" aria-hidden="true"></i></div>
                        <div>
                            <div class="kpi-value" id="kpi-total"><?= $totalCount ?></div>
                            <div class="kpi-label">Total Items</div>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-badge active"><i class="bi bi-check-lg" aria-hidden="true"></i></div>
                        <div>
                            <div class="kpi-value" id="kpi-active"><?= $activeCount ?></div>
                            <div class="kpi-label">Active</div>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-badge inactive"><i class="bi bi-pause-fill" aria-hidden="true"></i></div>
                        <div>
                            <div class="kpi-value" id="kpi-inactive"><?= $inactiveCount ?></div>
                            <div class="kpi-label">Inactive</div>
                        </div>
                    </div>
                </div>

                <a href="<?= SITE_URL ?>/admin/item-edit" class="btn-burgundy-cta">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add New Item
                </a>
            </div>
        </div>

        <div class="table-card">
            <div class="table-card-header">
                <div class="category-tabs" id="menu-category-tabs" role="tablist" aria-label="Filter by category">
                    <button type="button" class="cat-tab active" data-category-id="all" role="tab" aria-selected="true">
                        All Items (<?= $totalCount ?>)
                    </button>
                    <?php foreach ($categories as $cat): ?>
                    <button type="button" class="cat-tab" data-category-id="<?= (int) $cat['id'] ?>" role="tab" aria-selected="false">
                        <?= escHtml($cat['name']) ?> (<?= (int) $cat['item_count'] ?>)
                    </button>
                    <?php endforeach; ?>
                </div>

                <div class="table-filters">
                    <div class="card-search-wrap">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="text" class="filter-input" id="card-search" placeholder="Search items..." aria-label="Search items">
                    </div>

                    <div class="status-filter-wrap">
                        <button type="button" class="btn-filter-icon" id="status-filter-btn" title="Filter by status" aria-label="Filter by status" aria-expanded="false">
                            <i class="bi bi-funnel" aria-hidden="true"></i>
                        </button>
                        <div class="status-filter-menu" id="status-filter-menu" role="menu">
                            <button type="button" class="status-filter-option active" data-status-filter="all">All Statuses</button>
                            <button type="button" class="status-filter-option" data-status-filter="active">Active Only</button>
                            <button type="button" class="status-filter-option" data-status-filter="inactive">Inactive Only</button>
                        </div>
                    </div>
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table class="data-table" id="menu-items-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Base Price</th>
                            <th>Sizes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                        <tr id="empty-menu-row">
                            <td colspan="8" style="text-align:center;padding:44px;color:var(--text-muted);">
                                No items yet. <a href="<?= SITE_URL ?>/admin/item-edit" style="color:var(--burgundy);font-weight:600;text-decoration:underline;">Add one!</a>
                            </td>
                        </tr>
                        <?php else: foreach ($items as $idx => $item): ?>
                        <tr class="searchable-row"
                            data-category-id="<?= (int) $item['category_id'] ?>"
                            data-active="<?= $item['is_active'] ? '1' : '0' ?>">
                            <td class="row-index"><?= $idx + 1 ?></td>
                            <td>
                                <?php
                                    $itemImgSrc = $item['image']
                                        ? SITE_URL . '/assets/images/menu/' . escHtml($item['image'])
                                        : SITE_URL . '/assets/images/default-food.jpg';
                                ?>
                                <img src="<?= $itemImgSrc ?>"
                                     class="menu-thumb"
                                     onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/default-food.jpg';"
                                     alt="<?= escHtml($item['name']) ?>">
                            </td>
                            <td>
                                <div class="item-title-cell"><?= escHtml($item['name']) ?></div>
                                <?php if (!empty($item['description'])): ?>
                                    <div class="item-desc-cell"><?= escHtml($item['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="category-pill">
                                    <i class="bi bi-leaf" aria-hidden="true"></i>
                                    <?= escHtml($item['category_name']) ?>
                                </span>
                            </td>
                            <td class="price-cell"><?= APP_CURRENCY . number_format((float) $item['base_price'], 2) ?></td>
                            <td><?= $item['has_sizes'] ? '<span class="status-badge status-received">Yes</span>' : '—' ?></td>
                            <td>
                                <label class="toggle-switch">
                                    <input type="checkbox" class="item-toggle" data-item-id="<?= (int) $item['id'] ?>"
                                           <?= $item['is_active'] ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                            </td>
                            <td>
                                <div class="actions-cell">
                                    <a href="<?= SITE_URL ?>/admin/item-edit?id=<?= (int) $item['id'] ?>" class="action-btn btn-edit">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                    </a>
                                    <button type="button" class="action-btn btn-delete btn-delete-item" data-item-id="<?= (int) $item['id'] ?>">
                                        <i class="bi bi-trash" aria-hidden="true"></i> Delete
                                    </button>
                                    <a href="<?= SITE_URL ?>/admin/item-edit?id=<?= (int) $item['id'] ?>" class="btn-more-dots" title="Item details" aria-label="More options">
                                        <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <div class="pagination-summary" id="pagination-summary">
                    Showing <?= $totalCount ? 1 : 0 ?> to <?= min(6, $totalCount) ?> of <?= $totalCount ?> items
                </div>
                <div class="table-pagination" id="pagination-controls" aria-label="Table pagination"></div>
            </div>
        </div>

    </div>
</main>

</div>
<script src="<?= SITE_URL ?>/assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin.js') ?>"></script>
</body>
</html>
