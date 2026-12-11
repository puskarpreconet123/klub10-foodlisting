<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

// If already logged in, redirect
if (is_logged_in()) {
    $user = current_user();
    header('Location: ' . ($user['role'] === 'admin' ? SITE_URL . '/admin/' : SITE_URL . '/index.php'));
    exit;
}

// Set checkout redirect flag if needed
if (isset($_GET['redirect']) && $_GET['redirect'] === 'checkout') {
    $_SESSION['checkout_redirect'] = true;
}

$redirect_after = isset($_SESSION['checkout_redirect']) && $_SESSION['checkout_redirect'] ? 'checkout' : '';
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= SITE_FULL_NAME ?></title>
    <meta name="description" content="Login to your <?= SITE_FULL_NAME ?> account to place orders.">
    <link rel="stylesheet" href="<?= BOOTSTRAP_ICONS_CDN ?>">
    <?php include __DIR__ . '/includes/theme_head.php'; ?>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/design-system.css?v=<?= filemtime(__DIR__ . '/assets/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/auth.css?v=<?= filemtime(__DIR__ . '/assets/css/auth.css') ?>">
    <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png">
</head>
<body>

<div class="auth-container">
    <div class="auth-topbar">
        <a href="<?= SITE_URL ?>/index.php" class="auth-back-link">← Back to Menu</a>
        <button type="button" class="theme-toggle-btn" id="theme-toggle-btn" data-theme-toggle aria-label="Switch to light mode" aria-pressed="false" title="Switch to light mode">
            <span class="theme-toggle-icon theme-toggle-icon--sun" aria-hidden="true"><i class="bi bi-sun-fill"></i></span>
            <span class="theme-toggle-icon theme-toggle-icon--moon" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
        </button>
    </div>
    <div class="auth-card">

        <!-- Logo -->
        <div class="auth-logo">
            <div class="auth-logo-icon">
                <img src="<?= escHtml(get_site_logo()) ?>" alt="<?= escHtml(SITE_NAME) ?> Logo">
            </div>
            <p class="auth-subtitle">
                <?= $redirect_after === 'checkout' ? 'Please sign in to continue checkout' : 'Welcome back! Sign in to your account' ?>
            </p>
        </div>

        <div class="auth-switcher">
            <a href="<?= SITE_URL ?>/login.php<?= $redirect_after === 'checkout' ? '?redirect=checkout' : '' ?>" class="auth-switch-tab active">Sign In</a>
            <a href="<?= SITE_URL ?>/register.php<?= $redirect_after === 'checkout' ? '?redirect=checkout' : '' ?>" class="auth-switch-tab">Create Account</a>
        </div>

        <?php if ($redirect_after === 'checkout'): ?>
        <div class="auth-alert show" style="background:#FEF9E7;color:#7D6608;border-color:#F9CA24;margin-bottom:20px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            Login to complete your order
        </div>
        <?php endif; ?>

        <!-- Alert -->
        <div class="auth-alert error" id="login-alert"></div>

        <!-- Form -->
        <form class="auth-form" id="login-form" novalidate>

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <div class="input-group">
                    <span class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    </span>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="you@example.com" required autocomplete="email">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="input-group">
                    <span class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <input type="password" id="password" name="password" class="form-control has-toggle"
                           placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="toggle-password" onclick="togglePassword('password', this)" title="Show Password" id="toggle-login-pw">
                        <!-- eye icon -->
                        <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <!-- eye-off icon -->
                        <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-auth" id="login-btn">
                <span class="spinner"></span>
                <span class="btn-text">Sign In</span>
            </button>

        </form>

        <!-- Footer -->
        <div class="auth-footer">
            Don't have an account?
            <a href="<?= SITE_URL ?>/register.php<?= $redirect_after === 'checkout' ? '?redirect=checkout' : '' ?>">Create one</a>
        </div>

    </div>
</div>

<script>
const SITE_URL = '<?= SITE_URL ?>';

function togglePassword(inputId, btn) {
    const input  = document.getElementById(inputId);
    const eyeOn  = btn.querySelector('.icon-eye');
    const eyeOff = btn.querySelector('.icon-eye-off');
    if (input.type === 'password') {
        input.type = 'text';
        eyeOn.style.display  = 'none';
        eyeOff.style.display = '';
        btn.title = 'Hide Password';
    } else {
        input.type = 'password';
        eyeOn.style.display  = '';
        eyeOff.style.display = 'none';
        btn.title = 'Show Password';
    }
}
document.getElementById('login-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn   = document.getElementById('login-btn');
    const alert = document.getElementById('login-alert');
    btn.disabled = true;
    btn.classList.add('loading');
    alert.classList.remove('show');

    const body = new URLSearchParams({
        action:   'login',
        email:    document.getElementById('email').value,
        password: document.getElementById('password').value
    });

    try {
        const res  = await fetch(`${SITE_URL}/api/auth.php`, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body
        });
        const data = await res.json();
        if (data.success) {
            window.location.href = data.redirect;
        } else {
            alert.textContent = data.message;
            alert.classList.add('show', 'error');
            btn.disabled = false;
            btn.classList.remove('loading');
        }
    } catch {
        alert.textContent = 'Network error. Please try again.';
        alert.classList.add('show', 'error');
        btn.disabled = false;
        btn.classList.remove('loading');
    }
});
</script>
<script src="<?= SITE_URL ?>/assets/js/theme.js?v=<?= filemtime(__DIR__ . '/assets/js/theme.js') ?>"></script>
</body>
</html>
