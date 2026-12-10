<?php
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

// Handle POST add/edit category
$successMsg = '';
$errorMsg   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $catId  = intval($_POST['id'] ?? 0);
    $name   = sanitize($_POST['name'] ?? '');
    $icon   = sanitize($_POST['icon'] ?? 'bi-egg-fried');
    $order  = intval($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name) {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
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

$categories = $pdo->query("SELECT c.*, COUNT(mi.id) as item_count FROM categories c LEFT JOIN menu_items mi ON mi.category_id=c.id GROUP BY c.id ORDER BY c.sort_order")->fetchAll();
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
        <a href="<?= SITE_URL ?>/admin/menu.php" class="nav-link"><span class="nav-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></span> Menu Items</a>
        <a href="<?= SITE_URL ?>/admin/categories.php" class="nav-link active"><span class="nav-icon"><i class="bi bi-folder" aria-hidden="true"></i></span> Categories</a>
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
        <div class="topbar-title"><i class="bi bi-folder" aria-hidden="true"></i> Categories</div>
    </div>

    <div class="admin-content">

        <?php if ($successMsg): ?>
        <div class="admin-alert success">✓ <?= escHtml($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
        <div class="admin-alert error">✕ <?= escHtml($errorMsg) ?></div>
        <?php endif; ?>

        <div class="admin-grid-layout">

            <!-- Categories Table -->
            <div class="table-card">
                <div class="table-card-header">
                    <div class="table-card-title">All Categories (<?= count($categories) ?>)</div>
                </div>
                <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Icon</th>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Sort</th>
                            <th>Items</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr class="cat-row">
                            <td style="font-size:1.4rem;"><?= render_category_icon($cat['icon'] ?? '') ?></td>
                            <td><strong><?= escHtml($cat['name']) ?></strong></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                    <button type="submit" style="background:none;border:none;cursor:pointer;padding:0;font-family:inherit;outline:none;">
                                        <?php if ($cat['is_active']): ?>
                                            <span class="status-badge" style="background:rgba(16,185,129,0.1);color:#10B981;">Active</span>
                                        <?php else: ?>
                                            <span class="status-badge" style="background:rgba(239,68,68,0.1);color:#EF4444;">Inactive</span>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            </td>
                            <td><?= $cat['sort_order'] ?></td>
                            <td><span class="status-badge status-received"><?= $cat['item_count'] ?></span></td>
                            <td>
                                <a href="?edit=<?= $cat['id'] ?>" class="action-btn btn-edit"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('Delete <?= escHtml($cat['name']) ?> and all its items?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                    <button type="submit" class="action-btn btn-delete"><i class="bi bi-trash" aria-hidden="true"></i> Del</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- Add / Edit Form -->
            <?php
            $editCat = null;
            if (isset($_GET['edit'])) {
                $editStmt = $pdo->prepare("SELECT * FROM categories WHERE id=?");
                $editStmt->execute([intval($_GET['edit'])]);
                $editCat = $editStmt->fetch();
            }
            ?>
            <div class="form-card">
                <h3 style="font-family:'Outfit',sans-serif;font-weight:700;color:var(--navy);margin-bottom:20px;">
                    <?= $editCat ? '<i class="bi bi-pencil" aria-hidden="true"></i> Edit Category' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Category' ?>
                </h3>
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
                    <?php if ($editCat): ?>
                    <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
                    <?php endif; ?>

                    <div class="admin-form-group">
                        <label class="admin-label">Category Name *</label>
                        <input type="text" name="name" class="admin-input" required
                               placeholder="e.g. Burgers" value="<?= escHtml($editCat['name'] ?? '') ?>">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Icon (Bootstrap Icon class)</label>
                        <input type="text" name="icon" class="admin-input"
                               placeholder="bi-egg-fried" value="<?= escHtml($editCat['icon'] ?? 'bi-egg-fried') ?>">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label">Sort Order</label>
                        <input type="number" name="sort_order" class="admin-input"
                               value="<?= escHtml($editCat['sort_order'] ?? '0') ?>">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-label" style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" name="is_active" value="1" 
                                <?= (!$editCat || $editCat['is_active']) ? 'checked' : '' ?>>
                            Active / Visible on Menu
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <?= $editCat ? '<i class="bi bi-floppy" aria-hidden="true"></i> Update' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Category' ?>
                        </button>
                        <?php if ($editCat): ?>
                        <a href="<?= SITE_URL ?>/admin/categories.php" class="btn-cancel">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

        </div>
    </div>
</main>

</div>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
