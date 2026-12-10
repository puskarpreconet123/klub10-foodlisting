<?php
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

$successMsg = '';
$errorMsg   = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = intval($_POST['id'] ?? 0);
    $code = strtoupper(sanitize($_POST['code'] ?? ''));
    $type = $_POST['type'] ?? 'percent';
    $value = floatval($_POST['value'] ?? 0);
    $minOrder = floatval($_POST['min_order'] ?? 0);
    $active = isset($_POST['active']) ? 1 : 0;

    if ($action === 'add') {
        if (!empty($code) && $value > 0) {
            try {
                $stmt = $pdo->prepare("INSERT INTO coupons (code, type, value, min_order, active) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$code, $type, $value, $minOrder, $active]);
                $successMsg = 'Coupon added successfully!';
            } catch (Exception $e) {
                $errorMsg = 'Error: Coupon code already exists or database error occurred.';
            }
        } else {
            $errorMsg = 'Coupon code and value are required and must be valid.';
        }
    } elseif ($action === 'edit' && $id) {
        if (!empty($code) && $value > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE coupons SET code = ?, type = ?, value = ?, min_order = ?, active = ? WHERE id = ?");
                $stmt->execute([$code, $type, $value, $minOrder, $active, $id]);
                $successMsg = 'Coupon updated successfully!';
            } catch (Exception $e) {
                $errorMsg = 'Error updating coupon.';
            }
        } else {
            $errorMsg = 'Coupon code and value are required.';
        }
    } elseif ($action === 'delete' && $id) {
        $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
        $successMsg = 'Coupon deleted.';
    } elseif ($action === 'toggle_status' && $id) {
        $pdo->prepare("UPDATE coupons SET active = NOT active WHERE id = ?")->execute([$id]);
        $successMsg = 'Coupon status updated.';
    }
}

// Fetch all coupons
$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupons — Admin | <?= SITE_NAME ?></title>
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
        <a href="<?= SITE_URL ?>/admin/index.php" class="nav-link"><span class="nav-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span> Orders</a>
        <a href="<?= SITE_URL ?>/admin/menu.php" class="nav-link"><span class="nav-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></span> Menu Items</a>
        <a href="<?= SITE_URL ?>/admin/categories.php" class="nav-link"><span class="nav-icon"><i class="bi bi-folder" aria-hidden="true"></i></span> Categories</a>
        <a href="<?= SITE_URL ?>/admin/coupons.php" class="nav-link active"><span class="nav-icon"><i class="bi bi-tag" aria-hidden="true"></i></span> Coupons</a>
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

<!-- ─── Main Content ─────────────────────────────────────── -->
<main class="admin-main">
    <div class="admin-topbar">
        <div class="topbar-title"><i class="bi bi-tag" aria-hidden="true"></i> Discount Coupons</div>
    </div>

    <div class="admin-content">

        <?php if ($successMsg): ?>
        <div class="admin-alert success">✓ <?= escHtml($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
        <div class="admin-alert error">✕ <?= escHtml($errorMsg) ?></div>
        <?php endif; ?>

        <div class="admin-grid-layout">

            <!-- Coupons Table -->
            <div class="table-card">
                <div class="table-card-header">
                    <div class="table-card-title">All Coupons (<?= count($coupons) ?>)</div>
                </div>
                <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Type</th>
                            <th>Value</th>
                            <th>Min. Order</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($coupons)): ?>
                        <tr><td colspan="6" style="text-align:center;padding:40px;color:#6B7280;">No coupons created yet.</td></tr>
                        <?php else: foreach ($coupons as $coupon): ?>
                        <tr>
                            <td><strong style="letter-spacing:0.5px;"><?= escHtml($coupon['code']) ?></strong></td>
                            <td>
                                <span class="status-badge status-received">
                                    <?= $coupon['type'] === 'percent' ? 'Percentage' : 'Fixed' ?>
                                </span>
                            </td>
                            <td>
                                <strong>
                                    <?= $coupon['type'] === 'percent' ? $coupon['value'] . '%' : APP_CURRENCY . number_format($coupon['value'], 2) ?>
                                </strong>
                            </td>
                            <td><?= APP_CURRENCY . number_format($coupon['min_order'], 2) ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $coupon['id'] ?>">
                                    <button type="submit" style="background:none;border:none;cursor:pointer;padding:0;outline:none;">
                                        <?php if ($coupon['active']): ?>
                                            <span class="status-badge" style="background:rgba(16,185,129,0.1);color:#10B981;">Active</span>
                                        <?php else: ?>
                                            <span class="status-badge" style="background:rgba(239,68,68,0.1);color:#EF4444;">Inactive</span>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <a href="?edit=<?= $coupon['id'] ?>" class="action-btn btn-edit"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('Delete coupon <?= escHtml($coupon['code']) ?>?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $coupon['id'] ?>">
                                    <button type="submit" class="action-btn btn-delete"><i class="bi bi-trash" aria-hidden="true"></i> Del</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- Add / Edit Form -->
            <?php
            $editCoupon = null;
            if (isset($_GET['edit'])) {
                $editStmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
                $editStmt->execute([intval($_GET['edit'])]);
                $editCoupon = $editStmt->fetch();
            }
            ?>
            <div class="form-card">
                <h3 style="font-family:'Outfit',sans-serif;font-weight:700;color:var(--navy);margin-bottom:20px;">
                    <?= $editCoupon ? '<i class="bi bi-pencil" aria-hidden="true"></i> Edit Coupon' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Coupon' ?>
                </h3>
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editCoupon ? 'edit' : 'add' ?>">
                    <?php if ($editCoupon): ?>
                    <input type="hidden" name="id" value="<?= $editCoupon['id'] ?>">
                    <?php endif; ?>

                    <div class="admin-form-group">
                        <label class="admin-label">Coupon Code *</label>
                        <input type="text" name="code" class="admin-input" required style="text-transform:uppercase;"
                               placeholder="e.g. SAVE15" value="<?= escHtml($editCoupon['code'] ?? '') ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-label">Discount Type *</label>
                        <select name="type" class="admin-input" required>
                            <option value="percent" <?= (isset($editCoupon['type']) && $editCoupon['type'] === 'percent') ? 'selected' : '' ?>>Percentage (%)</option>
                            <option value="fixed" <?= (isset($editCoupon['type']) && $editCoupon['type'] === 'fixed') ? 'selected' : '' ?>>Fixed Value (<?= APP_CURRENCY ?>)</option>
                        </select>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-label">Discount Value *</label>
                        <input type="number" step="0.01" name="value" class="admin-input" required
                               placeholder="e.g. 10" value="<?= escHtml($editCoupon['value'] ?? '') ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-label">Minimum Order Amount (<?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" name="min_order" class="admin-input"
                               placeholder="e.g. 15.00" value="<?= escHtml($editCoupon['min_order'] ?? '0.00') ?>">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-label" style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" name="active" value="1" 
                                 <?= (!isset($editCoupon) || $editCoupon['active']) ? 'checked' : '' ?>>
                            Active / Redeemable
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <?= $editCoupon ? '<i class="bi bi-floppy" aria-hidden="true"></i> Update Coupon' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Coupon' ?>
                        </button>
                        <?php if ($editCoupon): ?>
                        <a href="<?= SITE_URL ?>/admin/coupons.php" class="btn-cancel">Cancel</a>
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
