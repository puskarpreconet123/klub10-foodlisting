<?php
/**
 * Shared KLUBB 10 Admin Sidebar
 * Expects:
 *   $activeAdminPage (string): 'orders' | 'menu' | 'categories' | 'coupons' | 'settings' | 'item-edit'
 *   $user (array): current admin user
 * Optional:
 *   $pendingOrdersCount (int)
 */
if (!isset($pendingOrdersCount) && isset($pdo)) {
    try {
        $pendingOrdersCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','received','preparing')")->fetchColumn();
    } catch (Throwable $e) {
        $pendingOrdersCount = 0;
    }
}
$pendingOrdersCount = (int) ($pendingOrdersCount ?? 0);
$activeAdminPage = $activeAdminPage ?? '';
$adminName = $user['name'] ?? 'Admin';
?>
<div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-brand">
        <a href="<?= SITE_URL ?>/admin/" class="sidebar-brand-lockup" aria-label="<?= escHtml(SITE_NAME) ?> Admin">
            <div class="brand-wordmark-row">
                <span class="brand-klubb">KLUBB</span>
                <span class="brand-coin">10</span>
            </div>
            <span class="brand-subtitle">ROOFTOP RESTOBAR</span>
        </a>
        <button type="button"
                class="sidebar-collapse-btn"
                id="sidebar-collapse-toggle"
                aria-label="Toggle sidebar"
                title="Collapse sidebar">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="sidebar-nav" aria-label="Admin navigation">
        <div class="nav-section-label">MANAGEMENT</div>
        <a href="<?= SITE_URL ?>/admin/"
           class="nav-link <?= $activeAdminPage === 'orders' ? 'active' : '' ?>"
           title="Orders">
            <span class="nav-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span>
            <span class="nav-text">Orders</span>
            <?php if ($pendingOrdersCount > 0): ?>
                <span class="nav-badge"><?= $pendingOrdersCount ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/menu"
           class="nav-link <?= $activeAdminPage === 'menu' ? 'active' : '' ?>"
           title="Menu Items">
            <span class="nav-icon"><i class="bi bi-journal-richtext" aria-hidden="true"></i></span>
            <span class="nav-text">Menu Items</span>
        </a>
        <a href="<?= SITE_URL ?>/admin/categories"
           class="nav-link <?= $activeAdminPage === 'categories' ? 'active' : '' ?>"
           title="Categories">
            <span class="nav-icon"><i class="bi bi-grid" aria-hidden="true"></i></span>
            <span class="nav-text">Categories</span>
        </a>
        <a href="<?= SITE_URL ?>/admin/coupons"
           class="nav-link <?= $activeAdminPage === 'coupons' ? 'active' : '' ?>"
           title="Coupons">
            <span class="nav-icon"><i class="bi bi-tag" aria-hidden="true"></i></span>
            <span class="nav-text">Coupons</span>
        </a>
        <a href="<?= SITE_URL ?>/admin/settings"
           class="nav-link <?= $activeAdminPage === 'settings' ? 'active' : '' ?>"
           title="Branding &amp; Logo">
            <span class="nav-icon"><i class="bi bi-palette" aria-hidden="true"></i></span>
            <span class="nav-text">Branding &amp; Logo</span>
        </a>

        <div class="nav-section-label">QUICK ACTIONS</div>
        <a href="<?= SITE_URL ?>/admin/item-edit"
           class="nav-link <?= $activeAdminPage === 'item-edit' ? 'active' : '' ?>"
           title="Add New Item">
            <span class="nav-icon"><i class="bi bi-plus-circle" aria-hidden="true"></i></span>
            <span class="nav-text">Add New Item</span>
        </a>
        <a href="<?= SITE_URL ?>/"
           class="nav-link"
           target="_blank"
           rel="noopener"
           title="View Site">
            <span class="nav-icon"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></span>
            <span class="nav-text">View Site</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user-card" title="<?= escHtml($adminName) ?> — Administrator">
            <div class="sidebar-user-avatar" aria-hidden="true">
                <i class="bi bi-person"></i>
            </div>
            <div class="sidebar-user-meta">
                <div class="sidebar-user-name"><?= escHtml($adminName) ?></div>
                <div class="sidebar-user-role">Administrator</div>
            </div>
        </div>
        <a href="<?= SITE_URL ?>/logout" class="sidebar-logout" title="Logout">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
