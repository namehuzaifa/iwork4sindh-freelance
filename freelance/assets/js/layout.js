/* ==========================================================================
   iWork4Sindh — shared layout (header, mobile drawer, footer)
   Every page renders the same header/footer from here, so they never drift.
   In Laravel these become resources/views/partials/{header,footer}.blade.php
   ========================================================================== */
(function () {
  const NAV = [
    { key: 'home',       label: 'Home',             href: 'index.html',      icon: 'bi-house' },
    { key: 'freelance',  label: 'Freelancing',      href: 'freelancing/index.html', icon: 'bi-laptop', feature: true, badge: 'New' },
  ];

  const PHONE = '021-99336078';
  const WHATSAPP = 'https://wa.me/923268036829';
  const PLAY = 'https://play.google.com/store/apps/details?id=com.sindh.iworkforsindh';
  const APPSTORE = 'https://apps.apple.com/pk/app/iwork4sindh/id6745734134';

  const PINK_SCOOTY = 'https://smta.gos.pk/pink-scooty-registration';

  const current = document.body.dataset.page || '';

  const navLinks = (cls) => NAV.filter(n => cls === 'drawer' || n.key !== 'home').map(n =>
    `<a href="${n.href}" class="${n.key === current ? 'is-active' : ''}${n.feature ? ' nav-feature' : ''}" ${n.key === current ? 'aria-current="page"' : ''}>` +
    (cls === 'drawer' || n.feature ? `<i class="bi ${n.icon}"></i>` : '') +
    `${cls !== 'drawer' && n.short ? n.short : n.label}${n.badge ? `<span class="nav-new">${n.badge}</span>` : ''}</a>`
  ).join('');

  const header = `
    <div class="topbar">
      <div class="container">
        <div class="topbar__left">
          <div class="topbar__gov">
            <i class="bi bi-bank2"></i>
            Powered by <strong>Information Department, Government of Sindh</strong>
          </div>
          <div class="topbar__programs">
            <a class="prog-btn prog-btn--pink" href="${PINK_SCOOTY}" target="_blank" rel="noopener"><i class="bi bi-scooter"></i>Apply For Pink Scooty</a>
          </div>
        </div>
        <div class="topbar__links">
          <a href="tel:${PHONE}"><i class="bi bi-telephone"></i>${PHONE}</a>
          <div class="lang-switch" role="group" aria-label="Language">
            <button type="button" class="is-active" data-lang="en">EN</button>
            <button type="button" data-lang="sd" lang="sd">سنڌي</button>
            <button type="button" data-lang="ur" lang="ur">اردو</button>
          </div>
        </div>
      </div>
    </div>
    <header class="site-header" id="siteHeader">
      <div class="container">
        <a href="index.html" class="brand" aria-label="iWork4Sindh home">
          <img src="assets/images/logo-wordmark.png" alt="iWork4Sindh" width="234" height="26">
        </a>
        <nav class="nav" aria-label="Main">${navLinks()}</nav>
        <div class="header-actions">
          <a href="freelancing/login.html" class="btn btn-ghost btn-sm signin-btn" aria-label="Sign In"><i class="bi bi-person-circle"></i><span>Sign In</span></a>
          <a href="freelancing/post-project.html" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i>Post Project</a>
          <button class="btn btn-outline btn-sm btn-icon menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false" aria-controls="drawer">
            <i class="bi bi-list"></i>
          </button>
        </div>
      </div>
    </header>
    <div class="drawer" id="drawer" aria-hidden="true">
      <div class="drawer__scrim" data-close></div>
      <aside class="drawer__panel" role="dialog" aria-label="Menu">
        <div class="drawer__head">
          <img class="drawer__logo" src="assets/images/logo-wordmark.png" alt="iWork4Sindh">
          <button class="btn btn-ghost btn-sm btn-icon" data-close aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
        </div>
        <nav class="drawer__nav" aria-label="Mobile">${navLinks('drawer')}</nav>
        <div class="drawer__foot">
          <a href="freelancing/post-project.html" class="btn btn-primary btn-block"><i class="bi bi-plus-lg"></i>Post Project</a>
          <a href="freelancing/login.html" class="btn btn-outline btn-block">Sign In</a>
        </div>
      </aside>
    </div>`;

  const year = new Date().getFullYear();
  const footer = `
    <footer class="site-footer">
      <div class="container footer-top">
        <div class="footer-brand">
          <img src="assets/images/logo-wordmark.png" alt="iWork4Sindh">
          <p>iwork4sindh is the best job portal in Pakistan for finding career opportunities and government jobs.</p>
          <div class="footer-contact">
            <a href="tel:${PHONE}"><i class="bi bi-telephone"></i>Call Now: ${PHONE}</a>
          </div>
          <div class="socials">
            <a href="https://www.facebook.com/iwork4sindh" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
            <a href="https://www.instagram.com/iwork4sindh" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
            <a href="https://www.twitter.com/iwork4sindh" target="_blank" rel="noopener" aria-label="X / Twitter"><i class="bi bi-twitter-x"></i></a>
            <a href="${WHATSAPP}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
          </div>
        </div>
        <div class="footer-col">
          <h3>Company</h3>
          <ul><li><a href="contact.html">Contact</a></li></ul>
        </div>
        <div class="footer-col">
          <h3>For freelancers</h3>
          <ul>
            <li><a href="freelancing/find-work.html">Find Projects</a></li>
            <li><a href="freelancing/signup.html?role=freelancer">Create a Profile</a></li>
            <li><a href="freelancing/guide.html#freelancer">How to Find Work</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h3>For clients</h3>
          <ul>
            <li><a href="freelancing/find-talent.html">Find Talent</a></li>
            <li><a href="freelancing/post-project.html">Post a Project</a></li>
            <li><a href="freelancing/guide.html#client">How to Hire</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h3>Support</h3>
          <ul>
            <li><a href="faq.html">FAQ</a></li>
            <li><a href="privacy.html">Privacy Policy</a></li>
            <li><a href="terms.html">Terms &amp; Conditions</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <div class="container">
          <span>© ${year} All rights reserved | Information Department, Government of Sindh</span>
          <div class="store-badges">
            <a href="${PLAY}" target="_blank" rel="noopener"><img src="assets/images/google-play.png" alt="Get it on Google Play"></a>
            <a href="${APPSTORE}" target="_blank" rel="noopener"><img src="assets/images/app-store.png" alt="Download on the App Store"></a>
          </div>
        </div>
      </div>
    </footer>
    <a class="wa-float" href="${WHATSAPP}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><i class="bi bi-whatsapp"></i></a>`;

  const h = document.getElementById('layout-header');
  const f = document.getElementById('layout-footer');
  if (h) h.outerHTML = header;
  if (f) f.outerHTML = footer;

  /* Drawer */
  const drawer = document.getElementById('drawer');
  const toggle = document.getElementById('menuToggle');
  const setDrawer = (open) => {
    if (!drawer || !toggle) return;
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', String(!open));
    toggle.setAttribute('aria-expanded', String(open));
    document.body.style.overflow = open ? 'hidden' : '';
  };
  toggle && toggle.addEventListener('click', () => setDrawer(true));
  drawer && drawer.querySelectorAll('[data-close]').forEach(el => el.addEventListener('click', () => setDrawer(false)));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') setDrawer(false); });

  /* Language switch — in Laravel, hook these buttons to the existing translate script */
  document.querySelectorAll('[data-lang]').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('[data-lang]').forEach(x => x.classList.toggle('is-active', x === b));
  }));

  /* Password show/hide (shared) */
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-pw-toggle]'); if (!t) return;
    const inp = t.parentElement.querySelector('input');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    t.innerHTML = `<i class="bi ${show ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
    t.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });

  /* Modals (shared): [data-modal-open="id"], [data-modal-close] */
  document.addEventListener('click', (e) => {
    const o = e.target.closest('[data-modal-open]');
    if (o) { const m = document.getElementById(o.dataset.modalOpen); if (m) { m.hidden = false; document.body.style.overflow = 'hidden'; } }
    const c = e.target.closest('[data-modal-close]') || (e.target.classList && e.target.classList.contains('modal') ? e.target : null);
    if (c) { const m = c.closest('.modal'); if (m) { m.hidden = true; document.body.style.overflow = ''; } }
  });

  /* Header shadow on scroll */
  const sh = document.getElementById('siteHeader');
  const onScroll = () => sh && sh.classList.toggle('is-scrolled', window.scrollY > 40);
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  /* Reveal on scroll */
  window.IW = window.IW || {};
  window.IW.reveal = () => {
    const els = document.querySelectorAll('.reveal:not(.is-visible)');
    if (!('IntersectionObserver' in window)) { els.forEach(e => e.classList.add('is-visible')); return; }
    const io = new IntersectionObserver(entries => entries.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
    }), { rootMargin: '0px 0px -8% 0px' });
    els.forEach(e => io.observe(e));
  };
  document.addEventListener('DOMContentLoaded', () => window.IW.reveal());
})();
