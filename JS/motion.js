/**
 * PharmacyX Motion & Interaction Engine
 * Lightweight, zero-dependency, respects prefers-reduced-motion.
 */
(function () {
  'use strict';

  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Sticky Header Scroll Elevation
  const header = document.querySelector('.px-header');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // 2. Profile Dropdown
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-dropdown-toggle]');
    if (trigger) {
      e.preventDefault();
      const targetId = trigger.getAttribute('data-dropdown-toggle');
      const menu = document.getElementById(targetId);
      if (menu) menu.classList.toggle('is-open');
      return;
    }
    if (!e.target.closest('.px-profile-wrap')) {
      document.querySelectorAll('.px-dropdown.is-open').forEach((m) => m.classList.remove('is-open'));
    }
  });

  // 3. Mobile Navigation Drawer
  const drawer = document.getElementById('px-mobile-drawer');
  const drawerBackdrop = document.getElementById('px-drawer-backdrop');
  const setDrawer = (open) => {
    if (!drawer || !drawerBackdrop) return;
    drawer.classList.toggle('is-open', open);
    drawerBackdrop.classList.toggle('is-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  };
  document.querySelectorAll('[data-drawer-open]').forEach((btn) => btn.addEventListener('click', () => setDrawer(true)));
  document.querySelectorAll('[data-drawer-close]').forEach((btn) => btn.addEventListener('click', () => setDrawer(false)));
  if (drawerBackdrop) drawerBackdrop.addEventListener('click', () => setDrawer(false));

  // 4. Mobile Dashboard Sidebar Toggle
  const sidebar = document.getElementById('px-sidebar');
  const sideBackdrop = document.getElementById('px-side-backdrop');
  if (sidebar && sideBackdrop) {
    const setSide = (open) => {
      sidebar.classList.toggle('is-open', open);
      sideBackdrop.classList.toggle('is-open', open);
    };
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => btn.addEventListener('click', () => setSide(!sidebar.classList.contains('is-open'))));
    sideBackdrop.addEventListener('click', () => setSide(false));
  }

  // 5. Scroll-Triggered Reveals
  const reveals = document.querySelectorAll('.px-reveal');
  if (reveals.length) {
    if (prefersReduced || !('IntersectionObserver' in window)) {
      reveals.forEach((el) => el.classList.add('is-visible'));
    } else {
      const io = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
              io.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.12, rootMargin: '0px 0px -32px 0px' }
      );
      reveals.forEach((el) => io.observe(el));
    }
  }

  // 6. Subtle Hero Parallax
  if (!prefersReduced) {
    const parallaxEls = document.querySelectorAll('[data-parallax]');
    if (parallaxEls.length) {
      let ticking = false;
      window.addEventListener(
        'scroll',
        () => {
          if (ticking) return;
          ticking = true;
          requestAnimationFrame(() => {
            const y = window.scrollY;
            parallaxEls.forEach((el) => {
              const speed = parseFloat(el.getAttribute('data-parallax')) || 0.08;
              el.style.transform = `translate3d(0, ${(y * speed).toFixed(1)}px, 0)`;
            });
            ticking = false;
          });
        },
        { passive: true }
      );
    }
  }

  // 7. KPI Number Count-Up Animation
  const counters = document.querySelectorAll('[data-countup]');
  if (counters.length) {
    const animateCounter = (el) => {
      const target = parseFloat(el.getAttribute('data-countup')) || 0;
      const decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
      const prefix = el.getAttribute('data-prefix') || '';
      if (prefersReduced) {
        el.textContent = prefix + target.toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        return;
      }
      const duration = 900;
      const start = performance.now();
      const step = (now) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        const val = target * eased;
        el.textContent = prefix + val.toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };
    if ('IntersectionObserver' in window) {
      const cio = new IntersectionObserver(
        (entries) => {
          entries.forEach((e) => {
            if (e.isIntersecting) {
              animateCounter(e.target);
              cio.unobserve(e.target);
            }
          });
        },
        { threshold: 0.3 }
      );
      counters.forEach((c) => cio.observe(c));
    } else {
      counters.forEach(animateCounter);
    }
  }

  // 8. FAQ Smooth Accordion
  document.querySelectorAll('.px-faq-trigger').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.px-faq-item');
      const panel = item ? item.querySelector('.px-faq-panel') : null;
      if (!item || !panel) return;
      const isOpen = item.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      panel.style.maxHeight = isOpen ? panel.scrollHeight + 'px' : '0px';
    });
  });

  // 9. Password Visibility Toggle
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(id);
      if (!input) return;
      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
  });

  // 10. Drag-and-Drop File Upload Previews
  document.querySelectorAll('.px-dropzone').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const label = zone.querySelector('.px-dropzone-file');
    if (!input) return;
    const updateLabel = () => {
      if (!label) return;
      if (input.files && input.files.length > 0) {
        const f = input.files[0];
        const sizeMb = (f.size / 1048576).toFixed(2);
        label.textContent = `${f.name} (${sizeMb} MB)`;
      } else {
        label.textContent = '';
      }
    };
    input.addEventListener('change', updateLabel);
    ['dragenter', 'dragover'].forEach((ev) =>
      zone.addEventListener(ev, (e) => {
        e.preventDefault();
        zone.classList.add('is-dragover');
      })
    );
    ['dragleave', 'drop'].forEach((ev) =>
      zone.addEventListener(ev, () => zone.classList.remove('is-dragover'))
    );
  });

  // 11. Product Search & Availability Filter (products.php)
  const searchInput = document.getElementById('px-product-search');
  const productCards = document.querySelectorAll('[data-product-card]');
  const filterChips = document.querySelectorAll('[data-filter-stock]');
  if (productCards.length) {
    let activeStock = 'all';
    const applyFilter = () => {
      const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
      let visible = 0;
      productCards.forEach((card) => {
        const text = (card.getAttribute('data-search') || '').toLowerCase();
        const stock = card.getAttribute('data-stock') || 'in';
        const matchQ = !q || text.includes(q);
        const matchS = activeStock === 'all' || stock === activeStock;
        const show = matchQ && matchS;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      const empty = document.getElementById('px-no-results');
      if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
    };
    if (searchInput) searchInput.addEventListener('input', applyFilter);
    filterChips.forEach((chip) => {
      chip.addEventListener('click', () => {
        filterChips.forEach((c) => c.classList.remove('is-active'));
        chip.classList.add('is-active');
        activeStock = chip.getAttribute('data-filter-stock') || 'all';
        applyFilter();
      });
    });
  }
})();

