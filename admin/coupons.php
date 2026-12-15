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
    <script>(function(){try{var t=localStorage.getItem('k10_admin_theme')||'light';document.documentElement.setAttribute('data-theme',t);if(localStorage.getItem('k10_admin_sidebar_collapsed')==='1'){document.documentElement.classList.add('sidebar-collapsed');}}catch(e){document.documentElement.setAttribute('data-theme','light');}})();</script>
</head>
<body>
<div class="admin-layout">

<?php
$activeAdminPage = 'coupons';
$adminPageTitle = 'Discount Coupons';
$topbarSearchPlaceholder = 'Search coupons...';
require __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- ─── Main Content ─────────────────────────────────────── -->
<main class="admin-main">
    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="admin-content">
        <div class="page-hero-header">
            <div class="page-hero-left">
                <div class="page-hero-icon"><i class="bi bi-tag" aria-hidden="true"></i></div>
                <div>
                    <h1 class="page-hero-title">Discount Coupons</h1>
                    <p class="page-hero-subtitle">Create and manage promotional offers</p>
                </div>
            </div>
        </div>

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
                <table class="data-table coupon-table" id="coupons-table">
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
                        <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted);">No coupons created yet.</td></tr>
                        <?php else: foreach ($coupons as $coupon): ?>
                        <tr class="coupon-row searchable-row">
                            <td class="col-coupon-code"><strong style="letter-spacing:0.5px;"><?= escHtml($coupon['code']) ?></strong></td>
                            <td class="col-coupon-type">
                                <span class="status-badge status-received">
                                    <?= $coupon['type'] === 'percent' ? 'Percentage' : 'Fixed' ?>
                                </span>
                            </td>
                            <td class="col-coupon-val price-cell">
                                <?= $coupon['type'] === 'percent' ? $coupon['value'] . '%' : APP_CURRENCY . number_format($coupon['value'], 2) ?>
                            </td>
                            <td class="col-coupon-min"><?= APP_CURRENCY . number_format($coupon['min_order'], 2) ?></td>
                            <td class="col-coupon-status">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $coupon['id'] ?>">
                                    <button type="submit" style="background:none;border:none;cursor:pointer;padding:0;outline:none;">
                                        <?php if ($coupon['active']): ?>
                                            <span class="status-badge status-active">Active</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">Inactive</span>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            </td>
                            <td class="col-coupon-actions">
                                <div class="actions-cell">
                                    <a href="?edit=<?= $coupon['id'] ?>#coupon-form-card"
                                       class="btn-icon-action btn-edit"
                                       title="Edit <?= escHtml($coupon['code']) ?>"
                                       aria-label="Edit <?= escHtml($coupon['code']) ?>">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" style="display:inline;"
                                          onsubmit="return confirm('Delete coupon <?= escHtml($coupon['code']) ?>?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $coupon['id'] ?>">
                                        <button type="submit"
                                                class="btn-icon-action btn-delete"
                                                title="Delete <?= escHtml($coupon['code']) ?>"
                                                aria-label="Delete <?= escHtml($coupon['code']) ?>">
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
                        <?php $couponTotal = count($coupons); ?>
                        <div class="pagination-summary" id="coupons-pagination-summary">
                            Showing <?= $couponTotal ? 1 : 0 ?> to <?= min(10, $couponTotal) ?> of <?= $couponTotal ?> coupons
                        </div>
                        <select class="page-size-select" id="coupons-page-size" aria-label="Coupons per page">
                            <option value="10" selected>10 / page</option>
                            <option value="20">20 / page</option>
                            <option value="50">50 / page</option>
                            <option value="all">Show All</option>
                        </select>
                    </div>
                    <div class="table-pagination" id="coupons-pagination-controls" aria-label="Coupons pagination"></div>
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
            <div class="form-card" id="coupon-form-card">
                <h3 class="form-section-title">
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
                        <div class="admin-toggle-row">
                            <div>
                                <div class="admin-toggle-title">Active / Redeemable</div>
                                <div class="admin-toggle-desc">Allow customers to apply this code</div>
                            </div>
                            <label class="toggle-switch" aria-label="Active / Redeemable">
                                <input type="checkbox" name="active" value="1"
                                       <?= (!isset($editCoupon) || $editCoupon['active']) ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <?= $editCoupon ? '<i class="bi bi-floppy" aria-hidden="true"></i> Update Coupon' : '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Coupon' ?>
                        </button>
                        <?php if ($editCoupon): ?>
                        <a href="<?= SITE_URL ?>/admin/coupons" class="btn-cancel">Cancel</a>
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
