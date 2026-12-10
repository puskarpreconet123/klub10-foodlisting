<?php
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

// Load item if editing
$itemId = intval($_GET['id'] ?? 0);
$item   = null;
$sizes  = [];
if ($itemId) {
    $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id=?");
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    if ($item) {
        $sStmt = $pdo->prepare("SELECT * FROM item_sizes WHERE item_id=? ORDER BY sort_order");
        $sStmt->execute([$itemId]);
        $sizes = $sStmt->fetchAll();
    }
}

$categories = $pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();
$isEdit     = $item !== null;
$successMsg = '';
$errorMsg   = '';

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catId     = intval($_POST['category_id'] ?? 0);
    $name      = sanitize($_POST['name'] ?? '');
    $desc      = sanitize($_POST['description'] ?? '');
    $basePrice = floatval($_POST['base_price'] ?? 0);
    $hasSizes  = intval($_POST['has_sizes'] ?? 0);
    $isActive  = intval($_POST['is_active'] ?? 1);

    if (!$name || !$catId) {
        $errorMsg = 'Name and category are required.';
    } else {
        $imageFile = null;
        if (!empty($_FILES['image']['name'])) {
            $imageFile = upload_image($_FILES['image'], 'item');
            if (!$imageFile) $errorMsg = 'Invalid image file (JPG/PNG/WebP, max 5MB).';
        }

        if (!$errorMsg) {
            if ($isEdit) {
                if ($imageFile) {
                    $pdo->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,base_price=?,has_sizes=?,is_active=?,image=? WHERE id=?")
                        ->execute([$catId,$name,$desc,$basePrice,$hasSizes,$isActive,$imageFile,$itemId]);
                } else {
                    $pdo->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,base_price=?,has_sizes=?,is_active=? WHERE id=?")
                        ->execute([$catId,$name,$desc,$basePrice,$hasSizes,$isActive,$itemId]);
                }
                $savedId = $itemId;
                $successMsg = 'Item updated successfully!';
            } else {
                if ($imageFile) {
                    $pdo->prepare("INSERT INTO menu_items (category_id,name,description,base_price,has_sizes,is_active,image) VALUES (?,?,?,?,?,?,?)")
                        ->execute([$catId,$name,$desc,$basePrice,$hasSizes,$isActive,$imageFile]);
                } else {
                    $pdo->prepare("INSERT INTO menu_items (category_id,name,description,base_price,has_sizes,is_active) VALUES (?,?,?,?,?,?)")
                        ->execute([$catId,$name,$desc,$basePrice,$hasSizes,$isActive]);
                }
                $savedId = $pdo->lastInsertId();
                $successMsg = 'Item added successfully!';
            }

            // Save sizes
            if ($hasSizes) {
                $pdo->prepare("DELETE FROM item_sizes WHERE item_id=?")->execute([$savedId]);
                $sizeLabels = $_POST['size_label'] ?? [];
                $sizePrices = $_POST['size_price'] ?? [];
                foreach ($sizeLabels as $i => $lbl) {
                    if (!$lbl) continue;
                    $pdo->prepare("INSERT INTO item_sizes (item_id,label,price,sort_order) VALUES (?,?,?,?)")
                        ->execute([$savedId, sanitize($lbl), floatval($sizePrices[$i] ?? 0), $i]);
                }
            }

            // Reload item & sizes after save
            $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id=?");
            $stmt->execute([$savedId]);
            $item = $stmt->fetch();
            $itemId = $savedId;
            $isEdit = true;
            $sStmt = $pdo->prepare("SELECT * FROM item_sizes WHERE item_id=? ORDER BY sort_order");
            $sStmt->execute([$savedId]);
            $sizes = $sStmt->fetchAll();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit Item' : 'Add Item' ?> — Admin | <?= SITE_NAME ?></title>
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
        <a href="<?= SITE_URL ?>/admin/categories.php" class="nav-link"><span class="nav-icon"><i class="bi bi-folder" aria-hidden="true"></i></span> Categories</a>
        <a href="<?= SITE_URL ?>/admin/coupons.php" class="nav-link"><span class="nav-icon"><i class="bi bi-tag" aria-hidden="true"></i></span> Coupons</a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="nav-link"><span class="nav-icon"><i class="bi bi-palette" aria-hidden="true"></i></span> Branding &amp; Logo</a>
        <div class="nav-section-label">Actions</div>
        <a href="<?= SITE_URL ?>/admin/item-edit.php" class="nav-link active"><span class="nav-icon"><i class="bi bi-plus-lg" aria-hidden="true"></i></span> Add New Item</a>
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
        <div class="topbar-title"><?= $isEdit ? '<i class="bi bi-pencil" aria-hidden="true"></i> Edit Item' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add New Item' ?></div>
        <div class="topbar-right">
            <a href="<?= SITE_URL ?>/admin/menu.php" class="topbar-btn btn-secondary">← Back to Menu</a>
        </div>
    </div>

    <div class="admin-content">

        <?php if ($successMsg): ?>
        <div class="admin-alert success">✓ <?= escHtml($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
        <div class="admin-alert error">✕ <?= escHtml($errorMsg) ?></div>
        <?php endif; ?>

        <form method="POST" action="?id=<?= $itemId ?>" enctype="multipart/form-data" onsubmit="showLoading(this)">
            <div class="item-edit-grid">

                <!-- Main Form -->
                <div>
                    <div class="form-card">
                        <div class="form-section">
                            <div class="form-section-title"><i class="bi bi-card-text" aria-hidden="true"></i> Basic Information</div>
                            <div class="form-grid-2">
                                <div class="admin-form-group">
                                    <label class="admin-label">Item Name *</label>
                                    <input type="text" name="name" class="admin-input" required
                                           placeholder="e.g. Pizza Margherita"
                                           value="<?= escHtml($item['name'] ?? '') ?>">
                                </div>
                                <div class="admin-form-group">
                                    <label class="admin-label">Category *</label>
                                    <select name="category_id" class="admin-select" required>
                                        <option value="">Select category...</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"
                                            <?= (($item['category_id'] ?? 0) == $cat['id']) ? 'selected' : '' ?>>
                                            <?= escHtml($cat['icon'] . ' ' . $cat['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-label">Description</label>
                                <textarea name="description" class="admin-textarea"
                                          placeholder="Short description of the dish..."><?= escHtml($item['description'] ?? '') ?></textarea>
                            </div>

                            <div class="form-grid-2">
                                <div class="admin-form-group">
                                    <label class="admin-label">Base Price (<?= APP_CURRENCY ?>)</label>
                                    <input type="number" name="base_price" class="admin-input"
                                           step="0.01" min="0" placeholder="0.00"
                                           value="<?= escHtml($item['base_price'] ?? '0.00') ?>">
                                    <small style="color:var(--text-muted);font-size:.73rem;">Set to 0 if item uses size pricing only</small>
                                </div>
                                <div class="admin-form-group">
                                    <label class="admin-label">Status</label>
                                    <select name="is_active" class="admin-select">
                                        <option value="1" <?= (($item['is_active'] ?? 1) == 1) ? 'selected' : '' ?>>Active</option>
                                        <option value="0" <?= (($item['is_active'] ?? 1) == 0) ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Sizes Section -->
                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="bi bi-rulers" aria-hidden="true"></i> Size Options
                                <label style="display:flex;align-items:center;gap:8px;font-weight:400;font-size:.875rem;cursor:pointer;">
                                    <label class="toggle-switch" style="margin:0;">
                                        <input type="checkbox" id="has-sizes-toggle" name="has_sizes" value="1"
                                               <?= ($item['has_sizes'] ?? 0) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                    This item has multiple sizes
                                </label>
                            </div>

                            <div id="sizes-wrap" style="<?= ($item['has_sizes'] ?? 0) ? '' : 'display:none;' ?>">
                                <div style="overflow-x:auto;">
                                <table class="sizes-table">
                                    <thead>
                                        <tr>
                                            <th>Size Label</th>
                                            <th>Price (<?= APP_CURRENCY ?>)</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="sizes-tbody">
                                        <?php if ($sizes): foreach ($sizes as $s): ?>
                                        <tr>
                                            <td><input type="text" name="size_label[]" value="<?= escHtml($s['label']) ?>" placeholder="e.g. 26cm" class="admin-input"></td>
                                            <td><input type="number" name="size_price[]" value="<?= escHtml($s['price']) ?>" step="0.01" min="0" placeholder="0.00" class="admin-input"></td>
                                            <td><button type="button" class="btn-remove-row" onclick="this.closest('tr').remove()">✕</button></td>
                                        </tr>
                                        <?php endforeach; else: ?>
                                        <tr>
                                            <td><input type="text" name="size_label[]" placeholder="e.g. 20cm" class="admin-input"></td>
                                            <td><input type="number" name="size_price[]" placeholder="0.00" step="0.01" min="0" class="admin-input"></td>
                                            <td><button type="button" class="btn-remove-row" onclick="this.closest('tr').remove()">✕</button></td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                                </div>
                                <button type="button" class="btn-add-row" id="add-size-row">
                                    + Add Size
                                </button>
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="<?= SITE_URL ?>/admin/menu.php" class="btn-cancel">Cancel</a>
                            <button type="submit" class="btn-save">
                                <?= $isEdit ? '<i class="bi bi-floppy" aria-hidden="true"></i> Update Item' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Item' ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Image Upload -->
                <div>
                    <div class="form-card">
                        <div class="form-section-title"><i class="bi bi-image" aria-hidden="true"></i> Item Image</div>
                        <div class="img-upload-area" id="image-upload-area">
                            <div class="img-upload-icon"><i class="bi bi-camera" aria-hidden="true"></i></div>
                            <div class="img-upload-text">Click or drag to upload<br><small>JPG, PNG, WebP — Max 5MB</small></div>
                            <input type="file" name="image" id="image-input" accept="image/*" style="display:none;">
                        </div>
                        <div class="img-preview-wrap">
                            <?php if ($item && $item['image']): ?>
                            <img id="image-preview" class="img-preview"
                                 src="<?= SITE_URL ?>/assets/images/menu/<?= escHtml($item['image']) ?>"
                                 style="width:100%;height:160px;object-fit:cover;border-radius:8px;margin-top:10px;">
                            <?php else: ?>
                            <img id="image-preview" class="img-preview" style="display:none;width:100%;height:160px;object-fit:cover;border-radius:8px;margin-top:10px;">
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($isEdit): ?>
                    <div class="form-card" style="margin-top:16px;">
                        <div class="form-section-title"><i class="bi bi-link-45deg" aria-hidden="true"></i> Quick Links</div>
                        <a href="<?= SITE_URL ?>/index.php" target="_blank"
                           style="display:block;padding:10px;background:var(--bg);border-radius:8px;font-size:.85rem;color:var(--navy);">
                           👁 View on Menu →
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </form>

    </div>
</main>

</div>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
<script>
function showLoading(form) {
    const btn = form.querySelector('.btn-save');
    if(btn) {
        btn.innerHTML = '<i class="bi bi-hourglass-split" aria-hidden="true"></i> Saving...';
        btn.style.opacity = '0.7';
        btn.style.pointerEvents = 'none';
    }
}
</script>
</body>
</html>
