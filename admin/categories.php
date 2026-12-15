<?php
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

// Handle POST add/edit/delete/toggle category
$successMsg = '';
$errorMsg   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $catId    = intval($_POST['id'] ?? 0);
    $name     = sanitize($_POST['name'] ?? '');
    $icon     = sanitize($_POST['icon'] ?? '');
    $order    = intval($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name) {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
        if ($icon === '') {
            $icon = getCategoryIcon($name);
        }
        if ($action === 'add') {
            try {
                $pdo->prepare("INSERT INTO categories (name,slug,icon,sort_order,is_active) VALUES (?,?,?,?,?)")
                    ->execute([$name, $slug, $icon, $order, $isActive]);
                $successMsg = 'Category added successfully!';
            } catch (Exception $e) {
                $errorMsg = 'Error: ' . $e->getMessage();
            }
        } elseif ($action === 'edit' && $catId) {
            $pdo->prepare("UPDATE categories SET name=?,slug=?,icon=?,sort_order=?,is_active=? WHERE id=?")
                ->execute([$name, $slug, $icon, $order, $isActive, $catId]);
            $successMsg = 'Category updated!';
        }
    } elseif ($action === 'delete' && $catId) {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$catId]);
        $successMsg = 'Category deleted.';
    } elseif ($action === 'toggle_status' && $catId) {
        $pdo->prepare("UPDATE categories SET is_active = NOT is_active WHERE id=?")->execute([$catId]);
        $successMsg = 'Category status updated.';
    }
}

$categories = $pdo->query("
    SELECT c.*, COUNT(mi.id) as item_count
    FROM categories c
    LEFT JOIN menu_items mi ON mi.category_id = c.id
    GROUP BY c.id
    ORDER BY c.sort_order, c.id
")->fetchAll();

$totalCatCount    = count($categories);
$activeCatCount   = count(array_filter($categories, fn($c) => !empty($c['is_active'])));
$inactiveCatCount = $totalCatCount - $activeCatCount;

$editCat = null;
if (isset($_GET['edit'])) {
    $editStmt = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $editStmt->execute([intval($_GET['edit'])]);
    $editCat = $editStmt->fetch();
}

$selectedIcon = 'utensils';
if ($editCat) {
    $rawIcon = trim($editCat['icon'] ?? '');
    $selectedIcon = ($rawIcon !== '' && preg_match('/^[a-z][a-z0-9-]+$/i', $rawIcon) && !str_starts_with(strtolower($rawIcon), 'bi-'))
        ? strtolower($rawIcon)
        : getCategoryIcon($editCat['name']);
}

$curatedIcons = [
    ['icon' => 'salad',            'label' => 'Salad',       'tags' => 'salads greens veg healthy'],
    ['icon' => 'soup',             'label' => 'Soup',        'tags' => 'soups dal thai curry bowl'],
    ['icon' => 'leaf',             'label' => 'Veg',         'tags' => 'vegetarian greens starter'],
    ['icon' => 'drumstick',        'label' => 'Chicken',     'tags' => 'poultry meat starter'],
    ['icon' => 'fish',             'label' => 'Seafood',     'tags' => 'fish prawn sushi'],
    ['icon' => 'beef',             'label' => 'Mutton',      'tags' => 'mutton lamb steak meat'],
    ['icon' => 'pizza',            'label' => 'Pizza',       'tags' => 'pizza italian crust'],
    ['icon' => 'wheat',            'label' => 'Breads',      'tags' => 'indian breads naan roti rice'],
    ['icon' => 'cooking-pot',      'label' => 'Biryani',     'tags' => 'biryani pot curry indian'],
    ['icon' => 'chef-hat',         'label' => 'Chef',        'tags' => 'dim sum paneer specialty'],
    ['icon' => 'flame',            'label' => 'Wok/Grill',   'tags' => 'pan asian starters sauce grill'],
    ['icon' => 'utensils',         'label' => 'Main',        'tags' => 'continental main course dining'],
    ['icon' => 'utensils-crossed', 'label' => 'Pasta',       'tags' => 'pasta noodles asian'],
    ['icon' => 'cake-slice',       'label' => 'Dessert',     'tags' => 'cake sweet pastry'],
    ['icon' => 'ice-cream-bowl',   'label' => 'Ice Cream',   'tags' => 'dessert gelato sweet'],
    ['icon' => 'cup-soda',         'label' => 'Beverages',   'tags' => 'drinks soda juice'],
    ['icon' => 'martini',          'label' => 'Mocktails',   'tags' => 'cocktail bar drinks'],
    ['icon' => 'coffee',           'label' => 'Coffee/Tea',  'tags' => 'hot drinks cafe'],
    ['icon' => 'wine',             'label' => 'Wine',        'tags' => 'bar drinks lounge'],
    ['icon' => 'egg-fried',        'label' => 'Breakfast',   'tags' => 'egg brunch'],
    ['icon' => 'croissant',        'label' => 'Bakery',      'tags' => 'bread pastry'],
    ['icon' => 'sandwich',         'label' => 'Sandwich',    'tags' => 'burger snack'],
    ['icon' => 'cookie',           'label' => 'Snacks',      'tags' => 'biscuit sweet'],
    ['icon' => 'apple',            'label' => 'Fresh',       'tags' => 'fruit healthy'],
];
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories — Admin | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BOOTSTRAP_ICONS_CDN ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
    <script>(function(){try{var t=localStorage.getItem('k10_admin_theme')||'light';document.documentElement.setAttribute('data-theme',t);if(localStorage.getItem('k10_admin_sidebar_collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed');}}catch(e){document.documentElement.setAttribute('data-theme','light');}})();</script>
</head>
<body>
<div class="admin-layout">

<?php
$activeAdminPage = 'categories';
$adminPageTitle = 'Categories';
$topbarSearchPlaceholder = 'Search categories...';
require __DIR__ . '/../includes/admin_sidebar.php';
?>

<main class="admin-main">
    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="admin-content">
        <div class="page-hero-header">
            <div class="page-hero-left">
                <div class="page-hero-icon"><i class="bi bi-grid" aria-hidden="true"></i></div>
                <div>
                    <h1 class="page-hero-title">Categories</h1>
                    <p class="page-hero-subtitle">Manage your restaurant menu categories.</p>
                </div>
            </div>

            <div class="page-hero-right">
                <div class="kpi-strip">
                    <div class="kpi-card">
                        <div class="kpi-badge total"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></div>
                        <div>
                            <div class="kpi-value"><?= $totalCatCount ?></div>
                            <div class="kpi-label">Total</div>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-badge active"><i class="bi bi-check-lg" aria-hidden="true"></i></div>
                        <div>
                            <div class="kpi-value"><?= $activeCatCount ?></div>
                            <div class="kpi-label">Active</div>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-badge inactive"><i class="bi bi-pause-fill" aria-hidden="true"></i></div>
                        <div>
                            <div class="kpi-value"><?= $inactiveCatCount ?></div>
                            <div class="kpi-label">Inactive</div>
                        </div>
                    </div>
                </div>

                <a href="<?= $editCat ? SITE_URL . '/admin/categories#category-form-card' : '#category-form-card' ?>"
                   class="btn-burgundy-cta"
                   id="add-category-btn">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add Category
                </a>
            </div>
        </div>

        <?php if ($successMsg): ?>
        <div class="admin-alert success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?= escHtml($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
        <div class="admin-alert error"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> <?= escHtml($errorMsg) ?></div>
        <?php endif; ?>

        <div class="admin-grid-layout">

            <!-- Categories Table -->
            <div class="table-card">
                <div class="table-card-header">
                    <div class="table-card-title">All Categories (<?= $totalCatCount ?>)</div>
                    <div class="table-filters">
                        <div class="card-search-wrap">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text"
                                   class="filter-input"
                                   id="category-search"
                                   placeholder="Search categories..."
                                   aria-label="Search categories">
                        </div>
                    </div>
                </div>
                <div style="overflow-x:auto;">
                <table class="data-table cat-table" id="categories-table">
                    <thead>
                        <tr>
                            <th>Icon</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Sort</th>
                            <th>Items</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:44px;color:var(--text-muted);">
                                No categories yet. Create your first category on the right.
                            </td>
                        </tr>
                        <?php else: foreach ($categories as $cat): ?>
                        <tr class="cat-row searchable-row">
                            <td class="col-cat-icon">
                                <span class="cat-icon-badge">
                                    <?= render_category_icon($cat['icon'] ?? '', $cat['name']) ?>
                                </span>
                            </td>
                            <td class="col-cat-name">
                                <div class="cat-name-primary"><?= escHtml($cat['name']) ?></div>
                                <div class="cat-slug-sub">/<?= escHtml($cat['slug']) ?></div>
                            </td>
                            <td class="col-cat-status">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                    <button type="submit" style="background:none;border:none;cursor:pointer;padding:0;font-family:inherit;outline:none;" title="Toggle active status">
                                        <?php if ($cat['is_active']): ?>
                                            <span class="status-badge status-active">Active</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">Inactive</span>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            </td>
                            <td class="row-index col-cat-sort"><?= (int) $cat['sort_order'] ?></td>
                            <td class="col-cat-items"><span class="status-badge status-received"><?= (int) $cat['item_count'] ?></span></td>
                            <td class="col-cat-actions">
                                <div class="actions-cell">
                                    <a href="?edit=<?= $cat['id'] ?>#category-form-card"
                                       class="btn-icon-action btn-edit"
                                       title="Edit <?= escHtml($cat['name']) ?>"
                                       aria-label="Edit <?= escHtml($cat['name']) ?>">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" style="display:inline;"
                                          onsubmit="return confirm('Delete <?= escHtml($cat['name']) ?> and all its items?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                        <button type="submit"
                                                class="btn-icon-action btn-delete"
                                                title="Delete <?= escHtml($cat['name']) ?>"
                                                aria-label="Delete <?= escHtml($cat['name']) ?>">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>

                <div class="table-footer">
                    <div class="table-footer-left">
                        <div class="pagination-summary" id="cat-pagination-summary">
                            Showing <?= $totalCatCount ? 1 : 0 ?> to <?= min(10, $totalCatCount) ?> of <?= $totalCatCount ?> categories
                        </div>
                        <select class="page-size-select" id="cat-page-size" aria-label="Categories per page">
                            <option value="10" selected>10 / page</option>
                            <option value="20">20 / page</option>
                            <option value="50">50 / page</option>
                            <option value="all">Show All</option>
                        </select>
                    </div>
                    <div class="table-pagination" id="cat-pagination-controls" aria-label="Categories pagination"></div>
                </div>
            </div>

            <!-- Add / Edit Form -->
            <div class="form-card" id="category-form-card">
                <h3 class="form-section-title">
                    <?= $editCat ? '<i class="bi bi-pencil" aria-hidden="true"></i> Edit Category' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Category' ?>
                </h3>
                <form method="POST" id="category-form" data-is-edit="<?= $editCat ? '1' : '0' ?>">
                    <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
                    <?php if ($editCat): ?>
                    <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
                    <?php endif; ?>
                    <input type="hidden" name="icon" id="category-icon-input" value="<?= escHtml($selectedIcon) ?>">

                    <div class="admin-form-group">
                        <label class="admin-label" for="category-name-input">Category Name *</label>
                        <input type="text"
                               name="name"
                               id="category-name-input"
                               class="admin-input"
                               required
                               placeholder="e.g. Signature Mocktails"
                               value="<?= escHtml($editCat['name'] ?? '') ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-label">Category Icon</label>
                        <div class="icon-picker" id="category-icon-picker">
                            <div class="icon-picker-preview">
                                <span class="cat-icon-badge cat-icon-badge--lg" id="icon-preview-badge">
                                    <i data-lucide="<?= escHtml($selectedIcon) ?>" class="k10-lucide-icon" aria-hidden="true"></i>
                                </span>
                                <div class="icon-picker-preview-meta">
                                    <div class="icon-picker-preview-name" id="icon-preview-name"><?= escHtml($selectedIcon) ?></div>
                                    <div class="icon-picker-preview-hint" id="icon-preview-hint">
                                        <?= $editCat ? 'Selected category icon' : 'Auto-matched as you type' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="icon-picker-search-wrap">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text"
                                       class="icon-picker-search"
                                       id="icon-picker-search"
                                       placeholder="Search food icons..."
                                       aria-label="Search food icons">
                            </div>

                            <div class="icon-picker-grid" id="icon-picker-grid" role="listbox" aria-label="Select category icon">
                                <?php foreach ($curatedIcons as $item): ?>
                                    <?php $isCurrent = ($item['icon'] === $selectedIcon); ?>
                                    <button type="button"
                                            class="icon-picker-item <?= $isCurrent ? 'active' : '' ?>"
                                            data-icon="<?= escHtml($item['icon']) ?>"
                                            data-tags="<?= escHtml($item['label'] . ' ' . $item['tags'] . ' ' . $item['icon']) ?>"
                                            role="option"
                                            aria-selected="<?= $isCurrent ? 'true' : 'false' ?>"
                                            title="<?= escHtml($item['label']) ?>">
                                        <i data-lucide="<?= escHtml($item['icon']) ?>" aria-hidden="true"></i>
                                        <span><?= escHtml($item['label']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-label" for="category-sort-input">Sort Order</label>
                        <input type="number"
                               name="sort_order"
                               id="category-sort-input"
                               class="admin-input"
                               value="<?= escHtml($editCat['sort_order'] ?? '0') ?>">
                    </div>

                    <div class="admin-form-group">
                        <div class="admin-toggle-row">
                            <div>
                                <div class="admin-toggle-title">Active / Visible on Menu</div>
                                <div class="admin-toggle-desc">Show this category to customers</div>
                            </div>
                            <label class="toggle-switch" aria-label="Active / Visible on Menu">
                                <input type="checkbox"
                                       name="is_active"
                                       value="1"
                                       <?= (!$editCat || $editCat['is_active']) ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <?= $editCat ? '<i class="bi bi-floppy" aria-hidden="true"></i> Update Category' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Category' ?>
                        </button>
                        <?php if ($editCat): ?>
                        <a href="<?= SITE_URL ?>/admin/categories" class="btn-cancel">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

        </div>
    </div>
</main>

</div>
<script src="<?= LUCIDE_CDN ?>"></script>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
