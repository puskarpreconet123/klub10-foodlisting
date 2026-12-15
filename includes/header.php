<?php
/**
 * Shared customer-facing sticky deep-burgundy header.
 *
 * Optional $headerOptions:
 *   - minimal (bool): Minimal distraction-free header (used on checkout.php)
 *   - user (array|null): Logged-in user row from current_user()
 */
$opts = $headerOptions ?? [];
$minimal = !empty($opts['minimal']);
$headerUser = $opts['user'] ?? (isset($user) ? $user : null);
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$isHome = ($currentPage === 'index.php');
?>
<header class="site-header<?= $minimal ? ' site-header--minimal' : '' ?>" id="site-header">
    <?php if (!$minimal): ?>
    <div class="pwa-install-strip" id="pwa-install-strip" role="region" aria-label="Install app">
        <div class="pwa-strip-inner k10-container">
            <div class="pwa-strip-info">
                <span class="pwa-strip-icon"><i class="bi bi-phone" aria-hidden="true"></i></span>
                <div class="pwa-strip-text">
                    <strong>Download to use as an app</strong>
                    <span>Full-screen ordering &amp; quick shortcut</span>
                </div>
            </div>
            <div class="pwa-strip-actions">
                <button type="button" class="pwa-strip-btn" id="pwa-install-btn">
                    <i class="bi bi-download" aria-hidden="true"></i> Install
                </button>
                <button type="button" class="pwa-strip-close" id="pwa-strip-close" aria-label="Dismiss install banner">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <div class="header-inner k10-container">
        <?php $lightLogoUrl = get_site_logo_light(); ?>
        <a href="<?= SITE_URL ?>/" class="logo" aria-label="<?= escHtml(SITE_NAME) ?> Home">
            <span class="logo-badge<?= $lightLogoUrl ? ' has-light-logo' : '' ?>">
                <img src="<?= escHtml(get_site_logo()) ?>" alt="<?= escHtml(SITE_NAME) ?> Logo" class="logo-img--dark">
                <?php if ($lightLogoUrl): ?>
                    <img src="<?= escHtml($lightLogoUrl) ?>" alt="<?= escHtml(SITE_NAME) ?> Logo" class="logo-img--light">
                <?php endif; ?>
            </span>
        </a>

        <?php if (!$minimal): ?>
        <nav class="header-nav" aria-label="Main navigation">
            <a href="<?= SITE_URL ?>/#hero-top" class="header-nav-link<?= $isHome ? ' active' : '' ?>" data-nav="home">Home</a>
            <a href="<?= SITE_URL ?>/#hero-offers" class="header-nav-link" data-nav="offers">Offers</a>

            <div class="nav-dropdown" id="header-menu-dropdown-wrap">
                <a href="<?= SITE_URL ?>/#menu-sections" class="header-nav-link nav-dropdown-trigger" data-nav="menu" aria-haspopup="true" aria-expanded="false">
                    Menu <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </a>
                <div class="nav-dropdown-menu" id="header-menu-dropdown" role="menu">
                    <a href="<?= SITE_URL ?>/#menu-sections" class="nav-dropdown-item" role="menuitem">
                        <i class="bi bi-grid" aria-hidden="true"></i> All Menu Items
                    </a>
                </div>
            </div>
        
            <a href="<?= SITE_URL ?>/#contact-section" class="header-nav-link" data-nav="contact">Contact</a>
        </nav>

        <div class="header-search-wrap">
            <div class="k10-search header-search">
                <span class="k10-search__icon"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="search" id="header-search-input" class="k10-search__input" placeholder="Search dishes..." aria-label="Search dishes">
            </div>
        </div>
        <?php endif; ?>

        <div class="header-right">
            <button type="button" class="theme-toggle-btn" id="theme-toggle-btn" data-theme-toggle aria-label="Switch to light mode" aria-pressed="false" title="Switch to light mode">
                <span class="theme-toggle-icon theme-toggle-icon--sun" aria-hidden="true"><i class="bi bi-sun-fill"></i></span>
                <span class="theme-toggle-icon theme-toggle-icon--moon" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
            </button>
            <?php if ($minimal): ?>
                <a href="<?= SITE_URL ?>/" class="k10-btn k10-btn--ghost k10-btn--sm">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Menu
                </a>
            <?php else: ?>
                <button type="button" class="header-cart-btn" id="header-cart-btn" aria-label="View Cart">
                    <i class="bi bi-cart3" aria-hidden="true"></i>
                    <span class="header-cart-badge" id="header-cart-badge">0</span>
                </button>

                <?php if ($headerUser): ?>
                    <div class="user-menu">
                        <?php if (($headerUser['role'] ?? '') === 'admin'): ?>
                            <a href="<?= SITE_URL ?>/admin/" class="btn-header btn-ghost" title="Admin Panel">
                                <i class="bi bi-gear" aria-hidden="true"></i> <span class="btn-text">Admin</span>
                            </a>
                        <?php endif; ?>
                        <a href="<?= SITE_URL ?>/my-orders" class="btn-header btn-ghost<?= $currentPage === 'my-orders.php' ? ' active' : '' ?>">
                            <i class="bi bi-box-seam" aria-hidden="true"></i> <span class="btn-text">My Orders</span>
                        </a>
                        <span class="user-pill">
                            <i class="bi bi-person" aria-hidden="true"></i>
                            <span class="user-name-text"><?= escHtml($headerUser['name']) ?></span>
                        </span>
                        <button type="button" class="btn-header btn-logout" onclick="logoutUser()">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i> <span class="btn-text">Logout</span>
                        </button>
                    </div>
                <?php else: ?>
                    <a href="<?= SITE_URL ?>/login" class="k10-btn k10-btn--gold k10-btn--sm header-auth-btn">
                        <i class="bi bi-person" aria-hidden="true"></i>
                        <span>Login / Sign Up</span>
                    </a>
                <?php endif; ?>

                <button type="button" class="mobile-nav-toggle" id="mobile-nav-toggle" aria-label="Toggle navigation" aria-expanded="false" aria-controls="mobile-nav-drawer">
                    <span class="hamburger-box" aria-hidden="true">
                        <span class="hamburger-line"></span>
                        <span class="hamburger-line"></span>
                        <span class="hamburger-line"></span>
                    </span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$minimal): ?>
    <!-- Mobile Navigation Drawer -->
    <div class="mobile-nav-drawer" id="mobile-nav-drawer" aria-hidden="true">
        <div class="mobile-nav-links">
            <a href="<?= SITE_URL ?>/#hero-top" class="mobile-nav-link<?= $isHome ? ' active' : '' ?>" data-nav="home">
                <i class="bi bi-house-door" aria-hidden="true"></i> Home
            </a>
            <a href="<?= SITE_URL ?>/#hero-offers" class="mobile-nav-link" data-nav="offers">
                <i class="bi bi-tag" aria-hidden="true"></i> Offers
            </a>
            <a href="<?= SITE_URL ?>/#menu-sections" class="mobile-nav-link" data-nav="menu">
                <i class="bi bi-book" aria-hidden="true"></i> Menu
            </a>
            <a href="<?= SITE_URL ?>/#contact-section" class="mobile-nav-link" data-nav="contact">
                <i class="bi bi-telephone" aria-hidden="true"></i> Contact
            </a>
        </div>
        <div class="mobile-nav-actions">
            <?php if ($headerUser): ?>
                <a href="<?= SITE_URL ?>/my-orders" class="k10-btn k10-btn--ghost k10-btn--block">
                    <i class="bi bi-box-seam" aria-hidden="true"></i> My Orders
                </a>
                <?php if (($headerUser['role'] ?? '') === 'admin'): ?>
                    <a href="<?= SITE_URL ?>/admin/" class="k10-btn k10-btn--outline-gold k10-btn--block">
                        <i class="bi bi-gear" aria-hidden="true"></i> Admin Panel
                    </a>
                <?php endif; ?>
                <button type="button" class="k10-btn k10-btn--burgundy k10-btn--block" onclick="logoutUser()">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Logout (<?= escHtml($headerUser['name']) ?>)
                </button>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/login" class="k10-btn k10-btn--gold k10-btn--block">
                    <i class="bi bi-person" aria-hidden="true"></i> Login / Sign Up
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</header>
<script src="<?= SITE_URL ?>/assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
<?php if (!$minimal): ?>
<script>
if (typeof logoutUser !== 'function') {
    function logoutUser() {
        fetch('<?= SITE_URL ?>/api/auth.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=logout'
        }).then(function(r) { return r.json(); }).then(function(d) {
            if (d.success) window.location.href = d.redirect;
        });
    }
}
(function() {
    var toggle = document.getElementById('mobile-nav-toggle');
    var drawer = document.getElementById('mobile-nav-drawer');
    if (toggle && drawer) {
        var setDrawerState = function(open) {
            drawer.classList.toggle('is-open', open);
            toggle.classList.toggle('is-open', open);
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            setDrawerState(!drawer.classList.contains('is-open'));
        });
        drawer.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() { setDrawerState(false); });
        });
        document.addEventListener('click', function(e) {
            if (drawer.classList.contains('is-open') && !drawer.contains(e.target) && !toggle.contains(e.target)) {
                setDrawerState(false);
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
                setDrawerState(false);
            }
        });
    }

    var menuDropdownWrap = document.getElementById('header-menu-dropdown-wrap');
    var menuDropdown = document.getElementById('header-menu-dropdown');
    if (menuDropdownWrap && menuDropdown) {
        menuDropdown.addEventListener('click', function(e) {
            var item = e.target.closest('.nav-dropdown-item');
            if (!item) return;
            menuDropdownWrap.classList.add('is-closed');
            if (document.activeElement && menuDropdownWrap.contains(document.activeElement)) {
                document.activeElement.blur();
            }
        });
        menuDropdownWrap.addEventListener('mouseleave', function() {
            menuDropdownWrap.classList.remove('is-closed');
        });
    }

    var headerCartBtn = document.getElementById('header-cart-btn');
    if (headerCartBtn) {
        headerCartBtn.addEventListener('click', function() {
            var sidebar = document.querySelector('.cart-sidebar');
            var backdrop = document.getElementById('cart-backdrop');
            if (!sidebar) {
                window.location.href = '<?= SITE_URL ?>/#menu-sections';
                return;
            }
            if (window.innerWidth <= 1024) {
                sidebar.classList.add('mobile-open');
                if (backdrop) backdrop.classList.add('open');
            } else {
                sidebar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                sidebar.classList.add('cart-bump');
                setTimeout(function() { sidebar.classList.remove('cart-bump'); }, 450);
            }
        });
    }

    var headerSearch = document.getElementById('header-search-input');
    if (headerSearch && !document.getElementById('menu-sections')) {
        headerSearch.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && headerSearch.value.trim()) {
                window.location.href = '<?= SITE_URL ?>/?q=' + encodeURIComponent(headerSearch.value.trim());
            }
        });
    }

    var headerBadge = document.getElementById('header-cart-badge');
    if (headerBadge && !document.getElementById('menu-sections')) {
        try {
            var savedCart = JSON.parse(sessionStorage.getItem('fh_cart') || '[]');
            var totalQty = savedCart.reduce(function(sum, item) { return sum + (parseInt(item.qty, 10) || 0); }, 0);
            headerBadge.textContent = totalQty;
        } catch (_) {}
    }

    // Active nav state tracking for single-page sections on index.php
    var initNavSpy = function() {
        var navLinks = document.querySelectorAll('.header-nav-link[data-nav], .mobile-nav-link[data-nav]');
        if (!navLinks.length || !document.getElementById('menu-sections')) return;
        var pendingKey = null;
        var pendingTimer = null;

        var getActiveKey = function() {
            var activeEl = document.querySelector('.header-nav-link.active[data-nav], .mobile-nav-link.active[data-nav]');
            return activeEl ? activeEl.getAttribute('data-nav') : '';
        };

        var clearPendingNav = function() {
            pendingKey = null;
            if (pendingTimer) {
                clearTimeout(pendingTimer);
                pendingTimer = null;
            }
            navLinks.forEach(function(el) {
                el.classList.remove('nav-pending');
            });
        };

        var setPendingNav = function(key) {
            if (!key || getActiveKey() === key) {
                clearPendingNav();
                return;
            }
            pendingKey = key;
            navLinks.forEach(function(el) {
                el.classList.toggle('nav-pending', el.getAttribute('data-nav') === key);
            });
            if (pendingTimer) clearTimeout(pendingTimer);
            pendingTimer = setTimeout(clearPendingNav, 1800);
        };

        var setActiveNav = function(key) {
            navLinks.forEach(function(el) {
                el.classList.toggle('active', el.getAttribute('data-nav') === key);
            });
            if (pendingKey && key === pendingKey) {
                clearPendingNav();
            }
        };

        var hashToKey = function(hash) {
            if (hash === '#menu-sections' || hash.indexOf('#cat-') === 0) return 'menu';
            if (hash === '#about-section') return 'about';
            if (hash === '#hero-offers' || hash === '#hero-offers-wrap') return 'offers';
            if (hash === '#contact-section' || hash === '#site-footer') return 'contact';
            return 'home';
        };

        if (window.location.hash) {
            setPendingNav(hashToKey(window.location.hash));
        }

        navLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                var key = link.getAttribute('data-nav');
                if (key) {
                    setPendingNav(key);
                    if (key === 'home' && document.getElementById('hero-top')) {
                        e.preventDefault();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        if (window.location.hash) {
                            history.replaceState(null, '', window.location.pathname + window.location.search);
                        }
                    }
                }
            });
        });

        window.addEventListener('hashchange', function() {
            setPendingNav(hashToKey(window.location.hash));
        });

        window.addEventListener('scroll', function() {
            if (pendingKey) {
                if (pendingTimer) clearTimeout(pendingTimer);
                pendingTimer = setTimeout(clearPendingNav, 300);
            }
            var scrollY = window.scrollY;
            var winH = window.innerHeight;
            var docH = document.documentElement.scrollHeight;
            var footerEl = document.getElementById('site-footer');
            var menuEl = document.getElementById('menu-sections');
            var offersEl = document.getElementById('hero-offers') || document.getElementById('hero-offers-wrap');
            var headerH = (document.getElementById('site-header') || {}).offsetHeight || 74;

            if (footerEl && (scrollY + winH >= docH - 60 || footerEl.getBoundingClientRect().top <= winH * 0.55)) {
                var curKey = getActiveKey();
                if (pendingKey === 'about') {
                    setActiveNav('about');
                } else if (curKey !== 'about' && curKey !== 'contact') {
                    setActiveNav('contact');
                }
                return;
            }
            if (menuEl && menuEl.getBoundingClientRect().top <= headerH + 140) {
                setActiveNav('menu');
                return;
            }
            if (offersEl && offersEl.getBoundingClientRect().top <= headerH + 160 && scrollY > 120) {
                setActiveNav('offers');
                return;
            }
            setActiveNav('home');
        }, { passive: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNavSpy);
    } else {
        initNavSpy();
    }

    // PWA Install & Shortcut Support
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('<?= SITE_URL ?>/sw.js').catch(function() {});
        });
    }

    var installStrip = document.getElementById('pwa-install-strip');
    var installBtn = document.getElementById('pwa-install-btn');
    var stripCloseBtn = document.getElementById('pwa-strip-close');
    var deferredPrompt = null;
    var isStandalone = window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        window.matchMedia('(display-mode: minimal-ui)').matches ||
        window.navigator.standalone === true ||
        document.referrer.indexOf('android-app://') === 0;
    var isInstalledOrDismissed = false;
    try {
        isInstalledOrDismissed = localStorage.getItem('k10_pwa_installed') === '1' ||
            sessionStorage.getItem('k10_pwa_strip_dismissed') === '1';
    } catch (_) {}

    var hideInstallStrip = function() {
        if (installStrip) installStrip.style.display = 'none';
    };

    if (installStrip && (isStandalone || isInstalledOrDismissed)) {
        hideInstallStrip();
    }

    if (navigator.getInstalledRelatedApps) {
        navigator.getInstalledRelatedApps().then(function(apps) {
            if (apps && apps.length > 0) {
                hideInstallStrip();
                try { localStorage.setItem('k10_pwa_installed', '1'); } catch (_) {}
            }
        }).catch(function() {});
    }

    if (stripCloseBtn && installStrip) {
        stripCloseBtn.addEventListener('click', function() {
            hideInstallStrip();
            try { sessionStorage.setItem('k10_pwa_strip_dismissed', '1'); } catch (_) {}
        });
    }

    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        deferredPrompt = e;
        if (installStrip && !isStandalone && !isInstalledOrDismissed) {
            installStrip.classList.add('can-install');
        }
    });

    window.addEventListener('appinstalled', function() {
        deferredPrompt = null;
        isInstalledOrDismissed = true;
        hideInstallStrip();
        try { localStorage.setItem('k10_pwa_installed', '1'); } catch (_) {}
        if (typeof showToast === 'function') {
            showToast('KLUBB 10 app installed!', 'success');
        }
    });

    if (installBtn) {
        installBtn.addEventListener('click', function() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function(choice) {
                    if (choice && choice.outcome === 'accepted') {
                        isInstalledOrDismissed = true;
                        hideInstallStrip();
                        try { localStorage.setItem('k10_pwa_installed', '1'); } catch (_) {}
                    }
                    deferredPrompt = null;
                });
                return;
            }
            var ua = navigator.userAgent || '';
            var isIOS = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
            var msg = isIOS
                ? 'Tap the Share button at the bottom and choose "Add to Home Screen".'
                : 'Open browser menu (⋮) and tap "Install app" or "Add to Home screen".';
            if (typeof showToast === 'function') {
                showToast(msg, 'info');
            } else {
                alert(msg);
            }
        });
    }
})();
</script>
<?php endif; ?>
