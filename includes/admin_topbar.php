<?php
/**
 * Shared KLUBB 10 Admin Topbar
 * Expects:
 *   $user (array): current admin user
 * Optional:
 *   $pendingOrdersCount (int)
 *   $topbarSearchPlaceholder (string)
 */
$pendingOrdersCount = (int) ($pendingOrdersCount ?? 0);
$topbarSearchPlaceholder = $topbarSearchPlaceholder ?? 'Search menu items...';
$adminName = $user['name'] ?? 'Admin';
$adminInitial = strtoupper(substr($adminName, 0, 1)) ?: 'A';
?>
<header class="admin-topbar">
    <button type="button" class="admin-hamburger" id="admin-mobile-toggle" aria-label="Toggle navigation menu">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>

    <div class="topbar-search-wrap">
        <i class="bi bi-search topbar-search-icon" aria-hidden="true"></i>
        <input type="text"
               class="topbar-search-input"
               id="table-search"
               placeholder="<?= escHtml($topbarSearchPlaceholder) ?>"
               aria-label="<?= escHtml($topbarSearchPlaceholder) ?>">
    </div>

    <div class="topbar-actions">
        <a href="<?= SITE_URL ?>/admin/" class="topbar-notif-btn" id="admin-notif-btn" title="Pending Orders" aria-label="Pending Orders">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <?php if ($pendingOrdersCount > 0): ?>
                <span class="notif-badge"><?= $pendingOrdersCount ?></span>
            <?php endif; ?>
        </a>

        <div class="topbar-user-dropdown">
            <button type="button" class="topbar-user-btn" id="admin-user-menu-btn" aria-expanded="false" aria-haspopup="true">
                <span class="topbar-user-avatar"><?= escHtml($adminInitial) ?></span>
                <span class="topbar-user-name"><?= escHtml($adminName) ?></span>
                <i class="bi bi-chevron-down topbar-user-chevron" aria-hidden="true"></i>
            </button>
            <div class="topbar-user-menu" id="admin-user-menu" role="menu">
                <a href="<?= SITE_URL ?>/" target="_blank" rel="noopener" class="user-menu-item" role="menuitem">
                    <i class="bi bi-globe" aria-hidden="true"></i> View Site
                </a>
                <a href="<?= SITE_URL ?>/admin/settings" class="user-menu-item" role="menuitem">
                    <i class="bi bi-palette" aria-hidden="true"></i> Branding &amp; Logo
                </a>
                <div class="user-menu-divider"></div>
                <a href="<?= SITE_URL ?>/logout" class="user-menu-item danger" role="menuitem">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Logout
                </a>
            </div>
        </div>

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
