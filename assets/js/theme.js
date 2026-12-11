(function () {
    'use strict';

    var THEME_KEY = 'k10_theme';
    var TRANSITION_MS = 900;
    var isTransitioning = false;

    function getTheme() {
        var attr = document.documentElement.getAttribute('data-theme');
        return attr === 'light' ? 'light' : 'dark';
    }

    function updateToggleButtons(theme) {
        var isLight = theme === 'light';
        var label = isLight ? 'Switch to dark mode' : 'Switch to light mode';
        var buttons = document.querySelectorAll('[data-theme-toggle]');
        buttons.forEach(function (btn) {
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
            btn.setAttribute('aria-pressed', isLight ? 'true' : 'false');
        });
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        try {
            localStorage.setItem(THEME_KEY, theme);
        } catch (e) {}
        updateToggleButtons(theme);
    }

    function prefersReducedMotion() {
        return typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function getOriginFromButton(btn) {
        if (!btn || typeof btn.getBoundingClientRect !== 'function') {
            return { x: window.innerWidth / 2, y: 0 };
        }
        var rect = btn.getBoundingClientRect();
        return {
            x: rect.left + rect.width / 2,
            y: rect.top + rect.height / 2
        };
    }

    function toggleTheme(triggerBtn) {
        if (isTransitioning) return;

        var current = getTheme();
        var next = current === 'dark' ? 'light' : 'dark';
        var direction = next === 'dark' ? 'to-dark' : 'to-light';

        var supportsVT = typeof document.startViewTransition === 'function';
        if (!supportsVT || prefersReducedMotion()) {
            if (!prefersReducedMotion()) {
                document.documentElement.classList.add('theme-fallback-transition');
                window.setTimeout(function () {
                    document.documentElement.classList.remove('theme-fallback-transition');
                }, 280);
            }
            applyTheme(next);
            return;
        }

        isTransitioning = true;

        var origin = getOriginFromButton(triggerBtn);
        var maxX = Math.max(origin.x, window.innerWidth - origin.x);
        var maxY = Math.max(origin.y, window.innerHeight - origin.y);
        var radius = Math.hypot(maxX, maxY);

        var root = document.documentElement;
        root.style.setProperty('--theme-x', origin.x + 'px');
        root.style.setProperty('--theme-y', origin.y + 'px');
        root.style.setProperty('--theme-r', radius + 'px');
        root.setAttribute('data-theme-transition', direction);

        var fallbackTimer = window.setTimeout(function () {
            root.removeAttribute('data-theme-transition');
            isTransitioning = false;
        }, TRANSITION_MS + 150);

        try {
            var transition = document.startViewTransition(function () {
                applyTheme(next);
            });

            transition.finished.then(function () {
                window.clearTimeout(fallbackTimer);
                root.removeAttribute('data-theme-transition');
                isTransitioning = false;
            }, function () {
                window.clearTimeout(fallbackTimer);
                root.removeAttribute('data-theme-transition');
                isTransitioning = false;
            });
        } catch (err) {
            window.clearTimeout(fallbackTimer);
            root.removeAttribute('data-theme-transition');
            isTransitioning = false;
            applyTheme(next);
        }
    }

    function initThemeToggles() {
        updateToggleButtons(getTheme());

        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            if (btn.dataset.themeBound === '1') return;
            btn.dataset.themeBound = '1';
            btn.addEventListener('click', function () {
                toggleTheme(btn);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initThemeToggles);
    } else {
        initThemeToggles();
    }

    window.K10Theme = {
        get: getTheme,
        set: applyTheme,
        toggle: toggleTheme
    };
})();
