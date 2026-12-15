<?php
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

$items = $pdo->query("
    SELECT mi.*, c.name as category_name, c.icon as category_icon
    FROM menu_items mi
    JOIN categories c ON mi.category_id = c.id
    ORDER BY c.sort_order, mi.sort_order, mi.id
")->fetchAll();

$sizesByItem = [];
try {
    $allSizes = $pdo->query("SELECT item_id, label, price FROM item_sizes ORDER BY sort_order, id")->fetchAll();
    foreach ($allSizes as $sz) {
        $sizesByItem[(int) $sz['item_id']][] = $sz;
    }
} catch (Throwable $e) {
    $sizesByItem = [];
}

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
    <script>(function(){try{var t=localStorage.getItem('k10_admin_theme')||'light';document.documentElement.setAttribute('data-theme',t);if(localStorage.getItem('k10_admin_sidebar_collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed');}}catch(e){document.documentElement.setAttribute('data-theme','light');}})();</script>
</head>
<body>
<div class="admin-layout">

<?php
$activeAdminPage = 'menu';
$adminPageTitle = 'Menu Items';
$topbarSearchPlaceholder = 'Search menu items...';
require __DIR__ . '/../includes/admin_sidebar.php';
?>

<main class="admin-main">
    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="admin-content">

        <div class="page-hero-header">
            <div class="page-hero-left">
                <div class="page-hero-icon"><i class="bi bi-journal-richtext" aria-hidden="true"></i></div>
                <div>
                    <h1 class="page-hero-title">Menu Items</h1>
                    <p class="page-hero-subtitle">Manage dishes, pricing, variants, and availability</p>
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
                <div class="table-card-title">Menu Catalog</div>

                <div class="table-filters">
                    <div class="menu-sort-wrap">
                        <label class="menu-sort-label" for="menu-category-select">Category:</label>
                        <select class="filter-select" id="menu-category-select" aria-label="Filter by category">
                            <option value="all">All Categories (<?= $totalCount ?>)</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>">
                                <?= escHtml($cat['name']) ?> (<?= (int) $cat['item_count'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="menu-sort-wrap">
                        <label class="menu-sort-label" for="menu-sort-select">Sort:</label>
                        <select class="filter-select" id="menu-sort-select" aria-label="Sort menu items">
                            <option value="default">Default Order</option>
                            <option value="name-asc">Name (A → Z)</option>
                            <option value="name-desc">Name (Z → A)</option>
                            <option value="category-asc">Category (A → Z)</option>
                            <option value="price-asc">Price (Low → High)</option>
                            <option value="price-desc">Price (High → Low)</option>
                            <option value="status-desc">Status (Active First)</option>
                            <option value="status-asc">Status (Inactive First)</option>
                        </select>
                    </div>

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
                <table class="data-table menu-table" id="menu-items-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Photo</th>
                            <th class="sortable-th" data-sort-key="name">
                                Item <span class="sort-indicator"><i class="bi bi-arrow-down-up" aria-hidden="true"></i></span>
                            </th>
                            <th class="sortable-th" data-sort-key="category">
                                Category <span class="sort-indicator"><i class="bi bi-arrow-down-up" aria-hidden="true"></i></span>
                            </th>
                            <th class="sortable-th" data-sort-key="price">
                                Price <span class="sort-indicator"><i class="bi bi-arrow-down-up" aria-hidden="true"></i></span>
                            </th>
                            <th>Available Sizes</th>
                            <th class="sortable-th" data-sort-key="status">
                                Status <span class="sort-indicator"><i class="bi bi-arrow-down-up" aria-hidden="true"></i></span>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                        <tr id="empty-menu-row">
                            <td colspan="8" style="text-align:center;padding:44px;color:var(--text-muted);">
                                No items yet. <a href="<?= SITE_URL ?>/admin/item-edit" style="color:var(--primary);font-weight:600;text-decoration:underline;">Add one!</a>
                            </td>
                        </tr>
                        <?php else: foreach ($items as $idx => $item): ?>
                        <?php $itemSizes = $sizesByItem[(int) $item['id']] ?? []; ?>
                        <tr class="searchable-row"
                            data-order="<?= $idx ?>"
                            data-name="<?= escHtml(strtolower($item['name'])) ?>"
                            data-category-name="<?= escHtml(strtolower($item['category_name'])) ?>"
                            data-price="<?= (float) $item['base_price'] ?>"
                            data-category-id="<?= (int) $item['category_id'] ?>"
                            data-active="<?= $item['is_active'] ? '1' : '0' ?>">
                            <td class="row-index col-index"><?= $idx + 1 ?></td>
                            <td class="col-thumb">
                                <?php
                                    $itemImgSrc = $item['image']
                                        ? SITE_URL . '/assets/images/menu/' . escHtml($item['image'])
                                        : SITE_URL . '/assets/images/default-food.jpg';
                                ?>
                                <div class="menu-thumb-wrap">
                                    <img src="<?= $itemImgSrc ?>"
                                         class="menu-thumb"
                                         onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/default-food.jpg';"
                                         alt="<?= escHtml($item['name']) ?>">
                                </div>
                            </td>
                            <td class="col-name">
                                <div class="item-title-cell"><?= escHtml($item['name']) ?></div>
                                <?php if (!empty($item['description'])): ?>
                                    <div class="item-desc-cell"><?= escHtml($item['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="col-cat">
                                <span class="category-pill">
                                    <?= render_category_icon($item['category_icon'] ?? '', $item['category_name']) ?>
                                    <?= escHtml($item['category_name']) ?>
                                </span>
                            </td>
                            <td class="price-cell col-price"><?= APP_CURRENCY . number_format((float) $item['base_price'], 2) ?></td>
                            <td class="col-sizes">
                                <?php if (!empty($item['has_sizes']) && !empty($itemSizes)): ?>
                                    <div class="size-pills-wrap">
                                        <?php foreach (array_slice($itemSizes, 0, 3) as $sz): ?>
                                            <span class="size-pill">
                                                <?= escHtml($sz['label']) ?>
                                                <strong><?= APP_CURRENCY . number_format((float) $sz['price'], 0) ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                        <?php if (count($itemSizes) > 3): ?>
                                            <span class="size-pill size-pill--muted">+<?= count($itemSizes) - 3 ?> more</span>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif (!empty($item['has_sizes'])): ?>
                                    <span class="size-pill">Sized</span>
                                <?php else: ?>
                                    <span class="size-pill size-pill--muted">Standard</span>
                                <?php endif; ?>
                            </td>
                            <td class="col-status">
                                <label class="toggle-switch" title="Toggle item availability">
                                    <input type="checkbox" class="item-toggle" data-item-id="<?= (int) $item['id'] ?>"
                                           <?= $item['is_active'] ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    <a href="<?= SITE_URL ?>/admin/item-edit?id=<?= (int) $item['id'] ?>"
                                       class="btn-icon-action btn-edit"
                                       title="Edit item"
                                       aria-label="Edit <?= escHtml($item['name']) ?>">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <button type="button"
                                            class="btn-icon-action btn-delete btn-delete-item"
                                            data-item-id="<?= (int) $item['id'] ?>"
                                            title="Delete item"
                                            aria-label="Delete <?= escHtml($item['name']) ?>">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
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
                    <div class="pagination-summary" id="pagination-summary">
                        Showing <?= $totalCount ? 1 : 0 ?> to <?= min(10, $totalCount) ?> of <?= $totalCount ?> items
                    </div>
                    <select class="page-size-select" id="menu-page-size" aria-label="Items per page">
                        <option value="10" selected>10 / page</option>
                        <option value="20">20 / page</option>
                        <option value="50">50 / page</option>
                        <option value="all">Show All</option>
                    </select>
                </div>
                <div class="table-pagination" id="pagination-controls" aria-label="Table pagination"></div>
            </div>
        </div>

    </div>
</main>

</div>
<script src="<?= LUCIDE_CDN ?>"></script>
<script src="<?= SITE_URL ?>/assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin.js') ?>"></script>
</body>
</html>
