<?php
/**
 * Shared KLUBB 10 Admin Topbar
 * Expects:
 *   $user (array): current admin user
 * Optional:
 *   $activeAdminPage (string)
 *   $adminPageTitle (string)
 *   $adminBreadcrumbs (array of ['label' => string, 'url' => ?string])
 *   $pendingOrdersCount (int)
 *   $topbarSearchPlaceholder (string)
 */
$pendingOrdersCount = (int) ($pendingOrdersCount ?? 0);
$topbarSearchPlaceholder = $topbarSearchPlaceholder ?? 'Search menu items...';
$adminName = $user['name'] ?? 'Admin';
$adminInitial = strtoupper(substr($adminName, 0, 1)) ?: 'A';

$defaultTitles = [
    'orders'     => 'Orders',
    'menu'       => 'Menu Items',
    'categories' => 'Categories',
    'coupons'    => 'Discount Coupons',
    'settings'   => 'Branding & Logo',
    'item-edit'  => 'Menu Item',
];
$activeAdminPage = $activeAdminPage ?? '';
$adminPageTitle = $adminPageTitle ?? ($defaultTitles[$activeAdminPage] ?? 'Dashboard');

if (empty($adminBreadcrumbs)) {
    $adminBreadcrumbs = [
        ['label' => 'KLUBB 10', 'url' => SITE_URL . '/admin/'],
        ['label' => $adminPageTitle],
    ];
}
?>
<header class="admin-topbar">
    <button type="button" class="admin-hamburger" id="admin-mobile-toggle" aria-label="Toggle navigation menu">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>

    <div class="topbar-title-group">
        <nav class="topbar-breadcrumbs" aria-label="Breadcrumb">
            <?php foreach ($adminBreadcrumbs as $i => $crumb): ?>
                <?php if ($i > 0): ?>
                    <i class="bi bi-chevron-right topbar-breadcrumb-sep" aria-hidden="true"></i>
                <?php endif; ?>
                <?php if (!empty($crumb['url']) && $i < count($adminBreadcrumbs) - 1): ?>
                    <a href="<?= escHtml($crumb['url']) ?>"><?= escHtml($crumb['label']) ?></a>
                <?php else: ?>
                    <span class="topbar-breadcrumb-current"><?= escHtml($crumb['label']) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>


    <div class="topbar-actions">
        <a href="<?= SITE_URL ?>/admin/" class="topbar-notif-btn" id="admin-notif-btn" title="Pending Orders" aria-label="Pending Orders">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <?php if ($pendingOrdersCount > 0): ?>
                <span class="notif-badge"><?= $pendingOrdersCount ?></span>
            <?php endif; ?>
        </a>

        <div class="topbar-theme-pill" id="admin-theme-toggle" role="group" aria-label="Color theme">
            <button type="button" class="theme-seg-btn" data-admin-theme="light" title="Light theme" aria-label="Light theme">
                <i class="bi bi-sun-fill" aria-hidden="true"></i>
            </button>
            <button type="button" class="theme-seg-btn" data-admin-theme="dark" title="Dark theme" aria-label="Dark theme">
                <i class="bi bi-moon-fill" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</header>
