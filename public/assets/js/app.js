/**
 * assets/js/app.js
 * Shared UI interactions loaded across all pages:
 *  1. Light / Dark theme toggle with localStorage persistence & OS preference sync
 *  2. Accessible mobile hamburger navigation drawer
 *  3. Smooth scroll for same-page anchor links (e.g., Explore Roles)
 *  4. Back-to-top floating footer control
 *  5. Print / Save as PDF button triggers (Resume, Bio-Data, Confirmation)
 */

(function () {
    'use strict';

    var THEME_STORAGE_KEY = 'internlaunch-theme';
    var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---------- 1. Light / Dark Theme Manager ----------
    // WHY this script works alongside the inline <head> script:
    // The inline script sets data-theme BEFORE CSS paints to prevent a white flash.
    // This script attaches interactive toggle buttons, persists manual choices inside
    // try/catch (in case private mode blocks localStorage), and enables 200ms transitions
    // ONLY after initial paint so the page never fades awkwardly on load.

    var themeButtons = document.querySelectorAll('[data-theme-toggle]');
    var metaThemeColor = document.getElementById('metaThemeColor');

    function getSavedTheme() {
        try {
            var value = window.localStorage.getItem(THEME_STORAGE_KEY);
            return (value === 'dark' || value === 'light') ? value : null;
        } catch (err) {
            return null;
        }
    }

    function saveTheme(theme) {
        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, theme);
        } catch (err) {
            // Silently ignore storage quota / privacy errors
        }
    }

    function applyTheme(theme, persist) {
        var next = (theme === 'dark') ? 'dark' : 'light';
        var isDark = (next === 'dark');

        document.documentElement.setAttribute('data-theme', next);
        if (metaThemeColor) {
            metaThemeColor.setAttribute('content', isDark ? '#1F1E1D' : '#FAF9F5');
        }

        // Sync every toggle button (desktop navbar + mobile bar) for accessibility
        themeButtons.forEach(function (btn) {
            btn.setAttribute('aria-pressed', String(isDark));
            btn.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            var labelEl = btn.querySelector('[data-theme-label]');
            if (labelEl) {
                labelEl.textContent = isDark ? 'Light mode' : 'Dark mode';
            }
        });

        if (persist) {
            saveTheme(next);
        }
    }

    var currentTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    applyTheme(currentTheme, false);

    // Enable smooth 200ms color transitions only AFTER the first frame has painted
    window.requestAnimationFrame(function () {
        window.requestAnimationFrame(function () {
            document.documentElement.classList.add('theme-ready');
        });
    });

    themeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var active = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            applyTheme(active === 'dark' ? 'light' : 'dark', true);
        });
    });

    // Follow OS preference changes automatically ONLY if user hasn't picked manually
    if (window.matchMedia) {
        var osMedia = window.matchMedia('(prefers-color-scheme: dark)');
        var handleOsChange = function (event) {
            if (getSavedTheme() === null) {
                applyTheme(event.matches ? 'dark' : 'light', false);
            }
        };
        if (typeof osMedia.addEventListener === 'function') {
            osMedia.addEventListener('change', handleOsChange);
        } else if (typeof osMedia.addListener === 'function') {
            osMedia.addListener(handleOsChange);
        }
    }

    // ---------- 2. Mobile Navigation Drawer ----------
    var navToggle = document.getElementById('navToggle');
    var primaryNav = document.getElementById('primaryNav');

    if (navToggle && primaryNav) {
        var closeMenu = function () {
            primaryNav.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        };

        navToggle.addEventListener('click', function () {
            var willOpen = !primaryNav.classList.contains('is-open');
            primaryNav.classList.toggle('is-open', willOpen);
            navToggle.setAttribute('aria-expanded', String(willOpen));
        });

        document.addEventListener('click', function (event) {
            if (!primaryNav.classList.contains('is-open')) {
                return;
            }
            if (!primaryNav.contains(event.target) && !navToggle.contains(event.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && primaryNav.classList.contains('is-open')) {
                closeMenu();
                navToggle.focus();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 768 && primaryNav.classList.contains('is-open')) {
                closeMenu();
            }
        });
    }

    // ---------- 3. Smooth Scroll for In-Page Anchors ----------
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        var hash = anchor.getAttribute('href');
        if (!hash || hash === '#') {
            return;
        }
        anchor.addEventListener('click', function (event) {
            var target = document.querySelector(hash);
            if (!target) {
                return;
            }
            event.preventDefault();
            if (window.__internLaunchLenis && !prefersReducedMotion) {
                window.__internLaunchLenis.scrollTo(target, { offset: -72 });
            } else {
                target.scrollIntoView({
                    behavior: prefersReducedMotion ? 'auto' : 'smooth',
                    block: 'start'
                });
            }
            // Keep focusable targets accessible without jarring jumps
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', hash);
            }
        });
    });

    // ---------- 4. Back to Top Button ----------
    var backToTopBtn = document.getElementById('backToTopBtn');
    if (backToTopBtn) {
        var updateBackToTop = function () {
            backToTopBtn.hidden = (window.scrollY < 320);
        };
        window.addEventListener('scroll', updateBackToTop, { passive: true });
        updateBackToTop();

        backToTopBtn.addEventListener('click', function () {
            if (window.__internLaunchLenis && !prefersReducedMotion) {
                window.__internLaunchLenis.scrollTo(0);
            } else {
                window.scrollTo({
                    top: 0,
                    behavior: prefersReducedMotion ? 'auto' : 'smooth'
                });
            }
        });
    }

    // ---------- 5. Print Buttons ----------
    var printButtons = document.querySelectorAll('[data-print-page]');
    printButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });
})();
