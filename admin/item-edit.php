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
    <script>(function(){try{var t=localStorage.getItem('k10_admin_theme')||'light';document.documentElement.setAttribute('data-theme',t);if(localStorage.getItem('k10_admin_sidebar_collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed');}}catch(e){document.documentElement.setAttribute('data-theme','light');}})();</script>
</head>
<body>
<div class="admin-layout">

<?php
$activeAdminPage = 'item-edit';
$adminPageTitle = $isEdit ? 'Edit Item' : 'Add New Item';
$adminBreadcrumbs = [
    ['label' => 'KLUBB 10', 'url' => SITE_URL . '/admin/'],
    ['label' => 'Menu Items', 'url' => SITE_URL . '/admin/menu'],
    ['label' => $adminPageTitle],
];
$topbarSearchPlaceholder = 'Search menu items...';
require __DIR__ . '/../includes/admin_sidebar.php';
?>

<main class="admin-main">
    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="admin-content">
        <div class="page-hero-header">
            <div class="page-hero-left">
                <div class="page-hero-icon"><i class="bi <?= $isEdit ? 'bi-pencil' : 'bi-plus-lg' ?>" aria-hidden="true"></i></div>
                <div>
                    <h1 class="page-hero-title"><?= $isEdit ? 'Edit Item' : 'Add New Item' ?></h1>
                    <p class="page-hero-subtitle"><?= $isEdit ? 'Update dish details, pricing, and variants' : 'Create a new dish for your restaurant menu' ?></p>
                </div>
            </div>
            <div class="page-hero-right">
                <a href="<?= SITE_URL ?>/admin/menu" class="topbar-btn btn-secondary">← Back to Menu</a>
            </div>
        </div>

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
                            <a href="<?= SITE_URL ?>/admin/menu" class="btn-cancel">Cancel</a>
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
                        <a href="<?= SITE_URL ?>/" target="_blank"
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
