<?php
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
$user = current_user();

$successMsg = '';
$errorMsg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload_logo') {
        if (!empty($_FILES['site_logo']['name'])) {
            $oldLogo = get_site_setting('site_logo');
            $uploaded = upload_brand_image($_FILES['site_logo'], 'logo');
            if ($uploaded) {
                if ($oldLogo && is_file(__DIR__ . '/../assets/images/brand/' . $oldLogo)) {
                    @unlink(__DIR__ . '/../assets/images/brand/' . $oldLogo);
                }
                set_site_setting('site_logo', $uploaded);
                $successMsg = 'Site logo updated successfully.';
            } else {
                $errorMsg = 'Invalid logo file. Please upload a PNG, JPG, WebP, or SVG image (max 5MB).';
            }
        } else {
            $errorMsg = 'Please choose a logo image file to upload.';
        }
    } elseif ($action === 'reset_logo') {
        $oldLogo = get_site_setting('site_logo');
        if ($oldLogo && is_file(__DIR__ . '/../assets/images/brand/' . $oldLogo)) {
            @unlink(__DIR__ . '/../assets/images/brand/' . $oldLogo);
        }
        set_site_setting('site_logo', null);
        $successMsg = 'Site logo reset to default.';
    } elseif ($action === 'upload_logo_light') {
        if (!empty($_FILES['site_logo_light']['name'])) {
            $oldLogo = get_site_setting('site_logo_light');
            $uploaded = upload_brand_image($_FILES['site_logo_light'], 'logo_light');
            if ($uploaded) {
                if ($oldLogo && is_file(__DIR__ . '/../assets/images/brand/' . $oldLogo)) {
                    @unlink(__DIR__ . '/../assets/images/brand/' . $oldLogo);
                }
                set_site_setting('site_logo_light', $uploaded);
                $successMsg = 'Light theme logo updated successfully.';
            } else {
                $errorMsg = 'Invalid light logo file. Please upload a PNG, JPG, WebP, or SVG image (max 5MB).';
            }
        } else {
            $errorMsg = 'Please choose a light theme logo image file to upload.';
        }
    } elseif ($action === 'reset_logo_light') {
        $oldLogo = get_site_setting('site_logo_light');
        if ($oldLogo && is_file(__DIR__ . '/../assets/images/brand/' . $oldLogo)) {
            @unlink(__DIR__ . '/../assets/images/brand/' . $oldLogo);
        }
        set_site_setting('site_logo_light', null);
        $successMsg = 'Light theme logo removed. Using adaptive burgundy plate in light mode.';
    } elseif ($action === 'upload_hero') {
        if (!empty($_FILES['hero_bg']['name'])) {
            $oldHero = get_site_setting('hero_bg');
            $uploaded = upload_brand_image($_FILES['hero_bg'], 'hero');
            if ($uploaded) {
                if ($oldHero && is_file(__DIR__ . '/../assets/images/brand/' . $oldHero)) {
                    @unlink(__DIR__ . '/../assets/images/brand/' . $oldHero);
                }
                set_site_setting('hero_bg', $uploaded);
                $successMsg = 'Hero background updated successfully.';
            } else {
                $errorMsg = 'Invalid background image. Please upload a PNG, JPG, or WebP image (max 5MB).';
            }
        } else {
            $errorMsg = 'Please choose a hero background image to upload.';
        }
    } elseif ($action === 'reset_hero') {
        $oldHero = get_site_setting('hero_bg');
        if ($oldHero && is_file(__DIR__ . '/../assets/images/brand/' . $oldHero)) {
            @unlink(__DIR__ . '/../assets/images/brand/' . $oldHero);
        }
        set_site_setting('hero_bg', null);
        $successMsg = 'Hero background reset to default.';
    }
}

$currentLogoUrl      = get_site_logo();
$currentLightLogoUrl = get_site_logo_light();
$currentHeroUrl      = get_hero_bg();
$hasCustomLogo       = (bool)get_site_setting('site_logo');
$hasCustomLightLogo  = (bool)get_site_setting('site_logo_light');
$hasCustomHero       = (bool)get_site_setting('hero_bg');
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branding &amp; Logo — Admin | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BOOTSTRAP_ICONS_CDN ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
</head>
<body>
<div class="admin-layout">

<aside class="admin-sidebar">
    <div class="sidebar-logo">
        <img src="<?= escHtml($currentLogoUrl) ?>" alt="<?= SITE_NAME ?> Logo" class="sidebar-logo-img">
        <span class="sidebar-badge">Admin</span>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Management</div>
        <a href="<?= SITE_URL ?>/admin/index.php" class="nav-link"><span class="nav-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span> Orders</a>
        <a href="<?= SITE_URL ?>/admin/menu.php" class="nav-link"><span class="nav-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></span> Menu Items</a>
        <a href="<?= SITE_URL ?>/admin/categories.php" class="nav-link"><span class="nav-icon"><i class="bi bi-folder" aria-hidden="true"></i></span> Categories</a>
        <a href="<?= SITE_URL ?>/admin/coupons.php" class="nav-link"><span class="nav-icon"><i class="bi bi-tag" aria-hidden="true"></i></span> Coupons</a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="nav-link active"><span class="nav-icon"><i class="bi bi-palette" aria-hidden="true"></i></span> Branding &amp; Logo</a>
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
        <div class="topbar-title"><i class="bi bi-palette" aria-hidden="true"></i> Branding &amp; Logo</div>
        <div class="topbar-right">
            <a href="<?= SITE_URL ?>/index.php" target="_blank" class="topbar-btn btn-secondary"><i class="bi bi-globe" aria-hidden="true"></i> View Site</a>
        </div>
    </div>

    <div class="admin-content">
        <?php if ($successMsg): ?>
            <div class="admin-alert success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?= escHtml($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="admin-alert error"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> <?= escHtml($errorMsg) ?></div>
        <?php endif; ?>

        <div class="form-grid-2">
            <!-- Site Logo Card -->
            <div class="form-card">
                <div class="form-section-title"><i class="bi bi-tag" aria-hidden="true"></i> Site Logo</div>
                <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:16px;">
                    Displayed in the site header, hero banner, footer, login/register pages, and admin sidebar.
                </p>

                <div style="background:var(--navy);border-radius:var(--radius);padding:24px;text-align:center;margin-bottom:20px;">
                    <img src="<?= escHtml($currentLogoUrl) ?>" alt="Current Logo" style="height:64px;width:auto;max-width:100%;object-fit:contain;margin:0 auto;">
                    <div style="font-size:.75rem;color:rgba(255,255,255,.6);margin-top:10px;">
                        <?= $hasCustomLogo ? 'Custom uploaded logo active' : 'Default KLUBB 10 logo active' ?>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_logo">
                    <div class="admin-form-group">
                        <label class="admin-label" for="site_logo">Upload New Logo (PNG, JPG, WebP, SVG)</label>
                        <input type="file" id="site_logo" name="site_logo" accept="image/*" class="admin-input" required>
                    </div>
                    <div class="form-actions" style="justify-content:flex-start;">
                        <button type="submit" class="btn-save"><i class="bi bi-floppy" aria-hidden="true"></i> Upload Logo</button>
                    </div>
                </form>

                <?php if ($hasCustomLogo): ?>
                <form method="POST" style="margin-top:12px;">
                    <input type="hidden" name="action" value="reset_logo">
                    <button type="submit" class="btn-cancel" onclick="return confirm('Reset site logo to default?')"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset to Default Logo</button>
                </form>
                <?php endif; ?>

                <hr style="border:none;border-top:1px solid var(--border);margin:24px 0 20px;">

                <div class="form-section-title" style="font-size:.98rem;"><i class="bi bi-sun" aria-hidden="true"></i> Light Theme Logo (Optional)</div>
                <p style="font-size:.82rem;color:var(--text-muted);margin-bottom:14px;">
                    Upload a dark-text / transparent logo for Light Mode. If not set, the default logo is shown on a compact burgundy plate.
                </p>

                <div style="background:#FFF8F2;border:1px solid #EAD5D0;border-radius:var(--radius);padding:20px;text-align:center;margin-bottom:16px;">
                    <?php if ($currentLightLogoUrl): ?>
                        <img src="<?= escHtml($currentLightLogoUrl) ?>" alt="Light Theme Logo" style="height:56px;width:auto;max-width:100%;object-fit:contain;margin:0 auto;">
                        <div style="font-size:.75rem;color:#795F64;margin-top:8px;">Custom light-theme logo active</div>
                    <?php else: ?>
                        <span style="display:inline-flex;padding:6px 14px;border-radius:10px;background:linear-gradient(135deg,#6E1324 0%,#570D1B 50%,#300711 100%);">
                            <img src="<?= escHtml($currentLogoUrl) ?>" alt="Fallback Light Preview" style="height:44px;width:auto;max-width:100%;object-fit:contain;">
                        </span>
                        <div style="font-size:.75rem;color:#795F64;margin-top:8px;">No light logo uploaded — using adaptive burgundy plate</div>
                    <?php endif; ?>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_logo_light">
                    <div class="admin-form-group">
                        <label class="admin-label" for="site_logo_light">Upload Light Theme Logo (PNG, JPG, WebP, SVG)</label>
                        <input type="file" id="site_logo_light" name="site_logo_light" accept="image/*" class="admin-input" required>
                    </div>
                    <div class="form-actions" style="justify-content:flex-start;">
                        <button type="submit" class="btn-save"><i class="bi bi-floppy" aria-hidden="true"></i> Upload Light Logo</button>
                    </div>
                </form>

                <?php if ($hasCustomLightLogo): ?>
                <form method="POST" style="margin-top:12px;">
                    <input type="hidden" name="action" value="reset_logo_light">
                    <button type="submit" class="btn-cancel" onclick="return confirm('Remove light theme logo and use adaptive burgundy plate?')"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Remove Light Logo</button>
                </form>
                <?php endif; ?>
            </div>

            <!-- Hero Background Card -->
            <div class="form-card">
                <div class="form-section-title"><i class="bi bi-image" aria-hidden="true"></i> Hero Background</div>
                <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:16px;">
                    Displayed as the full-width hero banner background on the storefront homepage.
                </p>

                <div style="border-radius:var(--radius);overflow:hidden;border:1px solid var(--border);margin-bottom:20px;position:relative;height:140px;">
                    <img src="<?= escHtml($currentHeroUrl) ?>" alt="Current Hero Background" style="width:100%;height:100%;object-fit:cover;">
                    <div style="position:absolute;bottom:8px;left:8px;background:rgba(17,19,48,.8);color:#fff;font-size:.72rem;padding:4px 10px;border-radius:999px;">
                        <?= $hasCustomHero ? 'Custom hero background' : 'Default gallery background' ?>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_hero">
                    <div class="admin-form-group">
                        <label class="admin-label" for="hero_bg">Upload New Hero Background (JPG, PNG, WebP)</label>
                        <input type="file" id="hero_bg" name="hero_bg" accept="image/*" class="admin-input" required>
                    </div>
                    <div class="form-actions" style="justify-content:flex-start;">
                        <button type="submit" class="btn-save"><i class="bi bi-floppy" aria-hidden="true"></i> Upload Background</button>
                    </div>
                </form>

                <?php if ($hasCustomHero): ?>
                <form method="POST" style="margin-top:12px;">
                    <input type="hidden" name="action" value="reset_hero">
                    <button type="submit" class="btn-cancel" onclick="return confirm('Reset hero background to default?')"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset to Default Background</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

</div>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
