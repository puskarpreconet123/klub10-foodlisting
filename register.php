<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

if (is_logged_in()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}
if (isset($_GET['redirect']) && $_GET['redirect'] === 'checkout') {
    $_SESSION['checkout_redirect'] = true;
}
$redirect_after = isset($_SESSION['checkout_redirect']) ? 'checkout' : '';
?>
<!DOCTYPE html>
<html lang="en" data-site-url="<?= SITE_URL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — <?= SITE_FULL_NAME ?></title>
    <meta name="description" content="Register for a <?= SITE_FULL_NAME ?> account to enjoy gourmet food delivery &amp; takeaway in Kolkata.">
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

        <div class="auth-logo">
            <div class="auth-logo-icon">
                <img src="<?= escHtml(get_site_logo()) ?>" alt="<?= escHtml(SITE_NAME) ?> Logo">
            </div>
            <p class="auth-subtitle">Create your account in seconds</p>
        </div>

        <div class="auth-switcher">
            <a href="<?= SITE_URL ?>/login.php<?= $redirect_after === 'checkout' ? '?redirect=checkout' : '' ?>" class="auth-switch-tab">Sign In</a>
            <a href="<?= SITE_URL ?>/register.php<?= $redirect_after === 'checkout' ? '?redirect=checkout' : '' ?>" class="auth-switch-tab active">Create Account</a>
        </div>

        <div class="auth-alert error"   id="reg-alert"></div>
        <div class="auth-alert success" id="reg-success"></div>

        <form class="auth-form" id="reg-form" novalidate>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="name">Full Name</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <input type="text" id="name" name="name" class="form-control"
                               placeholder="Rahul Sharma" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Phone</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.07 13a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3 2.18h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21 16h1z"/></svg>
                        </span>
                        <input type="tel" id="phone" name="phone" class="form-control"
                               placeholder="+91 98303 91144">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <div class="input-group">
                    <span class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    </span>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="you@example.com" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input type="password" id="password" name="password" class="form-control has-toggle"
                               placeholder="Min 6 characters" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password', this)" title="Show Password">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input type="password" id="confirm" name="confirm_password" class="form-control has-toggle"
                               placeholder="Repeat password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm', this)" title="Show Password">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-auth" id="reg-btn">
                <span class="spinner"></span>
                <span class="btn-text">Create Account</span>
            </button>

        </form>

        <div class="auth-footer">
            Already have an account? <a href="<?= SITE_URL ?>/login.php<?= $redirect_after === 'checkout' ? '?redirect=checkout' : '' ?>">Sign In</a>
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
document.getElementById('reg-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn       = document.getElementById('reg-btn');
    const alertEl   = document.getElementById('reg-alert');
    const successEl = document.getElementById('reg-success');
    btn.disabled  = true;
    btn.classList.add('loading');
    alertEl.classList.remove('show');
    successEl.classList.remove('show');

    const body = new URLSearchParams({
        action:           'register',
        name:             document.getElementById('name').value,
        email:            document.getElementById('email').value,
        phone:            document.getElementById('phone').value,
        password:         document.getElementById('password').value,
        confirm_password: document.getElementById('confirm').value
    });

    try {
        const res  = await fetch(`${SITE_URL}/api/auth.php`, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body
        });
        const data = await res.json();
        if (data.success) {
            successEl.textContent = '✓ Account created! Redirecting...';
            successEl.classList.add('show');
            setTimeout(() => { window.location.href = data.redirect; }, 800);
        } else {
            alertEl.textContent = data.message;
            alertEl.classList.add('show');
            btn.disabled = false;
            btn.classList.remove('loading');
        }
    } catch {
        alertEl.textContent = 'Network error. Please try again.';
        alertEl.classList.add('show');
        btn.disabled = false;
        btn.classList.remove('loading');
    }
});
</script>
<script src="<?= SITE_URL ?>/assets/js/theme.js?v=<?= filemtime(__DIR__ . '/assets/js/theme.js') ?>"></script>
</body>
</html>
