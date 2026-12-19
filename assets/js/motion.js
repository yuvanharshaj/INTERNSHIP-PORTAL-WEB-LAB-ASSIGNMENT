/**
 * assets/js/motion.js
 * Progressive-enhancement motion layer powered by Lenis (smooth scrolling)
 * and GSAP + ScrollTrigger (entrance & scroll-linked reveals).
 *
 * WHY keep this separate from app.js?
 * - Clean separation of concerns: app.js handles core accessibility/theme/nav;
 *   motion.js handles optional visual polish.
 * - If CDNs fail or the user enables prefers-reduced-motion, everything still
 *   renders at full opacity and remains 100% usable.
 */

(function () {
    'use strict';

    // Respect user's OS reduced-motion preference — skip Lenis & GSAP entirely
    var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) {
        return;
    }

    var hasLenis = (typeof window.Lenis === 'function');
    var hasGsap = (typeof window.gsap === 'object' && window.gsap !== null);
    var hasScrollTrigger = hasGsap && (typeof window.ScrollTrigger === 'function');

    // ---------- 1. Lenis Smooth Scrolling ----------
    var lenis = null;
    if (hasLenis) {
        lenis = new window.Lenis({
            duration: 1.05,
            easing: function (t) {
                return Math.min(1, 1.001 - Math.pow(2, -10 * t));
            },
            smoothWheel: true,
            syncTouch: false
        });

        // Expose globally so app.js anchor links & Back-to-top use Lenis cleanly
        window.__internLaunchLenis = lenis;
    }

    // ---------- 2. Sync Lenis + GSAP Ticker ----------
    // WHY use GSAP's ticker instead of a second requestAnimationFrame loop?
    // Driving both libraries from one clock prevents scroll/animation jitter.
    if (hasGsap && hasScrollTrigger) {
        window.gsap.registerPlugin(window.ScrollTrigger);

        if (lenis) {
            lenis.on('scroll', window.ScrollTrigger.update);
            window.gsap.ticker.add(function (time) {
                lenis.raf(time * 1000);
            });
            window.gsap.ticker.lagSmoothing(0);
        }
    } else if (lenis) {
        var raf = function (time) {
            lenis.raf(time);
            window.requestAnimationFrame(raf);
        };
        window.requestAnimationFrame(raf);
    }

    // ---------- 3. GSAP Entrance & Scroll-Triggered Reveals ----------
    if (!hasGsap) {
        return;
    }

    var gsap = window.gsap;
    var ScrollTrigger = hasScrollTrigger ? window.ScrollTrigger : null;

    // Tell CSS that GSAP owns entrance animations (prevents double-playing CSS keyframes)
    document.documentElement.classList.add('gsap-ready');

    // Helper: animate hero elements immediately on load
    var heroItems = document.querySelectorAll('.hero-copy .hero-anim');
    var heroVisual = document.querySelector('.hero-visual');
    if (heroItems.length > 0) {
        var heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
        heroTl.fromTo(
            heroItems,
            { y: 20, opacity: 0 },
            {
                y: 0,
                opacity: 1,
                duration: 0.65,
                stagger: 0.08,
                clearProps: 'transform'
            }
        );

        if (heroVisual) {
            heroTl.fromTo(
                heroVisual,
                { y: 24, opacity: 0, scale: 0.97 },
                {
                    y: 0,
                    opacity: 1,
                    scale: 1,
                    duration: 0.72,
                    clearProps: 'transform'
                },
                '-=0.42'
            );
        }
    }

    // Subtle scroll-linked parallax on the layered hero mock-up
    var mockupStack = document.querySelector('.mockup-stack');
    if (mockupStack && ScrollTrigger && window.innerWidth > 1024) {
        gsap.to(mockupStack, {
            y: -26,
            ease: 'none',
            scrollTrigger: {
                trigger: '.hero',
                start: 'top top',
                end: 'bottom top',
                scrub: 0.5
            }
        });
    }

    // Compact inner-page hero subtle entrance
    var pageHeroEls = document.querySelectorAll('.page-hero .breadcrumb, .page-hero .eyebrow, .page-hero .page-title, .page-hero .page-subtitle, .page-hero .action-bar');
    if (pageHeroEls.length > 0) {
        gsap.fromTo(
            pageHeroEls,
            { y: 12, opacity: 0 },
            {
                y: 0,
                opacity: 1,
                duration: 0.48,
                stagger: 0.05,
                ease: 'power2.out',
                clearProps: 'transform'
            }
        );
    }

    if (!ScrollTrigger) {
        return;
    }

    // Batch-reveal cards smoothly as they enter the viewport (runs once, clears transform for CSS hover)
    function revealBatch(selector, staggerDelay) {
        var nodes = document.querySelectorAll(selector);
        if (nodes.length === 0) {
            return;
        }
        gsap.set(nodes, { y: 22, opacity: 0 });
        ScrollTrigger.batch(nodes, {
            start: 'top 90%',
            once: true,
            onEnter: function (batch) {
                gsap.to(batch, {
                    y: 0,
                    opacity: 1,
                    duration: 0.55,
                    stagger: staggerDelay || 0.07,
                    ease: 'power2.out',
                    clearProps: 'transform'
                });
            }
        });
    }

    revealBatch('.stat-card', 0.07);
    revealBatch('.role-card', 0.08);
    revealBatch('.step-card', 0.07);

    // Subtle reveal for document sheets, pre-footer CTA card, and section headers
    var singleReveals = document.querySelectorAll('.section-header, .footer-cta-card, .doc-sheet, .admin-login-card');
    singleReveals.forEach(function (el) {
        gsap.fromTo(
            el,
            { y: 18, opacity: 0 },
            {
                y: 0,
                opacity: 1,
                duration: 0.55,
                ease: 'power2.out',
                clearProps: 'transform',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 92%',
                    once: true
                }
            }
        );
    });
})();
