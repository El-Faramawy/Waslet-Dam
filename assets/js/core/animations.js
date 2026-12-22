/* =========================================================
   وصلة دم | Waslet Dam — Shared motion & micro-interactions
   ========================================================= */
(function () {
  'use strict';

  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- 1. Scroll-Reveal Observer ---------- */
  function initReveal() {
    var els = document.querySelectorAll('.wd-reveal');
    if (!els.length) return;

    els.forEach(function (el) {
      var d = el.getAttribute('data-delay');
      if (d) el.style.setProperty('--wd-delay', d + 'ms');
    });

    if (reducedMotion || !('IntersectionObserver' in window)) {
      els.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      });
    }, { threshold: 0.12 });

    els.forEach(function (el) { io.observe(el); });
  }

  /* ---------- 2. Navbar Scroll State ---------- */
  function initNavbar() {
    var nav = document.querySelector('.wd-navbar');
    if (!nav) return;
    var onScroll = function () {
      if (window.scrollY > 18) nav.classList.add('is-scrolled');
      else nav.classList.remove('is-scrolled');
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- 3. Tactile Click Ripple ---------- */
  function initRipple() {
    if (reducedMotion) return;
    document.addEventListener('pointerdown', function (e) {
      var target = e.target.closest('.btn-wd, .btn-wd-outline, .wd-type-btn');
      if (!target || target.disabled) return;
      var rect = target.getBoundingClientRect();
      var size = Math.max(rect.width, rect.height) * 0.6;
      var span = document.createElement('span');
      span.className = 'wd-ripple';
      span.style.width = size + 'px';
      span.style.height = size + 'px';
      span.style.left = (e.clientX - rect.left - size / 2) + 'px';
      span.style.top = (e.clientY - rect.top - size / 2) + 'px';
      target.appendChild(span);
      setTimeout(function () { if (span.parentNode) span.parentNode.removeChild(span); }, 600);
    });
  }

  /* ---------- 4. Hero Showcase Subtle Mouse Parallax ---------- */
  function initHeroParallax() {
    if (reducedMotion) return;
    if (!window.matchMedia || !window.matchMedia('(hover: hover)').matches) return;
    var hero = document.querySelector('.wd-hero');
    var logo = document.querySelector('.wd-hero-logo-lg');
    if (!hero || !logo) return;

    var badges = hero.querySelectorAll('.wd-float-badge');
    var raf = null;

    hero.addEventListener('mousemove', function (e) {
      if (raf) return;
      var cx = e.clientX, cy = e.clientY;
      raf = requestAnimationFrame(function () {
        raf = null;
        var rect = hero.getBoundingClientRect();
        var nx = ((cx - rect.left) / rect.width) - 0.5;
        var ny = ((cy - rect.top) / rect.height) - 0.5;
        logo.style.transform = 'translate3d(' + (nx * 14).toFixed(1) + 'px, ' + (ny * 12).toFixed(1) + 'px, 0)';
        badges.forEach(function (b, idx) {
          var factor = idx === 0 ? -10 : 12;
          b.style.transform = 'translate3d(' + (nx * factor).toFixed(1) + 'px, ' + (ny * factor).toFixed(1) + 'px, 0)';
        });
      });
    });

    hero.addEventListener('mouseleave', function () {
      logo.style.transform = '';
      badges.forEach(function (b) { b.style.transform = ''; });
    });
  }

  function boot() {
    initReveal();
    initNavbar();
    initRipple();
    initHeroParallax();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
