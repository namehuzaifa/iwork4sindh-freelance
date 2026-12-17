/* ==========================================================================
   iWork4Sindh Freelancing — shared page behaviour
   Data and permissions live on the server. This file only handles the interface:
   menus, dialogs, tabs, country/city pickers, uploads and small helpers.
   window.APP is printed by resources/views/layouts/base.blade.php.
   ========================================================================== */
window.FL = window.FL || {};
(function () {
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const APP = window.APP;

  /* ---------- Helpers ---------- */
  FL.esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  FL.initials = (name) => String(name).trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || '?';
  FL.money = (amount, currency) => {
    const value = Number(amount);
    const digits = Number.isInteger(value) ? 0 : 2;
    return `${APP.currencies[currency]}${currency === 'PKR' ? ' ' : ''}${value.toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits })}`;
  };
  FL.toast = (message) => {
    let toast = document.getElementById('flToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'flToast'; toast.className = 'fl-toast'; toast.setAttribute('role', 'status');
      document.body.appendChild(toast);
    }
    toast.innerHTML = `<i class="bi bi-check-circle-fill"></i>${FL.esc(message)}`;
    toast.classList.add('is-on');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => toast.classList.remove('is-on'), 3000);
  };

  /* ---------- Server calls ----------
     Resolves with the JSON answer. Throws an Error whose message is ready to show;
     error.fields holds the validation messages by field name. */
  FL.request = async (method, url, data = null) => {
    const body = data instanceof FormData ? data : FL.formData(data || {});
    if (method !== 'POST') body.append('_method', method);
    let response;
    try {
      response = await fetch(url, {
        method: 'POST', body, credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': APP.csrf, 'X-Requested-With': 'XMLHttpRequest' },
      });
    } catch (e) {
      throw new Error('No connection to the server. Please check your internet and try again.');
    }
    const json = await response.json().catch(() => ({}));
    if (response.ok) return json;
    const error = new Error(
      json.errors ? Object.values(json.errors)[0][0]
        : response.status === 419 || response.status === 401 ? 'Your session has ended. Please refresh the page and log in again.'
          : response.status === 413 ? 'This file is too large.'
            : response.status === 429 ? 'Too many tries. Please wait a minute.'
              : response.status < 500 && json.message ? json.message : 'Something went wrong. Please try again.');
    error.fields = json.errors || {};
    throw error;
  };
  /* Nested objects and arrays become PHP-style names: { a: [{ b: 1 }] } → a[0][b]=1 */
  FL.formData = (data, form = new FormData(), prefix = '') => {
    Object.entries(data).forEach(([key, value]) => {
      const name = prefix ? `${prefix}[${key}]` : key;
      if (value === null || value === undefined) return;
      if (value instanceof Blob) form.append(name, value, value.name || 'image.jpg');
      else if (typeof value === 'object') FL.formData(value, form, name);
      else form.append(name, value === true ? '1' : value === false ? '0' : value);
    });
    return form;
  };

  /* ---------- Pictures: make them smaller before uploading ---------- */
  FL.shrinkImage = (file, maxSide) => new Promise((resolve, reject) => {
    if (!file || !file.type.startsWith('image/')) { reject(new Error('Choose an image file.')); return; }
    if (file.size > 25 * 1024 * 1024) { reject(new Error('Choose an image smaller than 25 MB.')); return; }
    const url = URL.createObjectURL(file), image = new Image();
    image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('The selected image could not be opened.')); };
    image.onload = () => {
      URL.revokeObjectURL(url);
      const scale = Math.min(1, maxSide / Math.max(image.naturalWidth, image.naturalHeight));
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
      canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
      canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
      // PNG and WebP may be see-through (logos), so they stay PNG.
      const type = file.type === 'image/jpeg' ? 'image/jpeg' : 'image/png';
      canvas.toBlob(blob => blob
        ? resolve(new File([blob], type === 'image/png' ? 'image.png' : 'image.jpg', { type }))
        : reject(new Error('The selected image could not be read.')), type, 0.86);
    };
    image.src = url;
  });
  /* Shows a picture inside an avatar or logo circle; without one, the initials. */
  FL.paintAvatar = (el, url, name) => {
    el.textContent = url ? '' : FL.initials(name);
    el.style.backgroundImage = url ? `url("${url}")` : '';
    el.style.backgroundSize = url ? 'cover' : '';
    el.style.backgroundPosition = url ? 'center' : '';
  };
  /* <input type="file" data-image-preview="previewId" data-image-size="512" data-image-name="Ali Khan"> in a normal form */
  document.addEventListener('change', async (e) => {
    const input = e.target.closest('[data-image-preview]');
    if (!input || !input.files[0]) return;
    const note = document.getElementById(input.dataset.imageNote || '');
    try {
      const small = await FL.shrinkImage(input.files[0], Number(input.dataset.imageSize || 512));
      const transfer = new DataTransfer();
      transfer.items.add(small);
      input.files = transfer.files;
      FL.paintAvatar(document.getElementById(input.dataset.imagePreview), URL.createObjectURL(small), input.dataset.imageName);
      if (note) note.textContent = 'Ready. It will be uploaded when you save.';
    } catch (error) {
      input.value = '';
      if (note) note.textContent = error.message;
    }
  });

  /* ---------- Country → city ----------
     <select data-country id="x"> · <select data-city-for="x"> · <input data-city-other="x" hidden> · <input type="hidden" data-city-value="x">
     The hidden input is what gets submitted, whether the city was picked or typed. */
  const cityLists = {};
  const loadCities = (code) => cityLists[code] = cityLists[code] || fetch(APP.citiesUrl.replace('__', code), { headers: { Accept: 'application/json' } })
    .then(r => { if (!r.ok) throw new Error(`Cities could not be loaded (${r.status})`); return r.json(); })
    .catch(error => { delete cityLists[code]; throw error; });

  FL.wireLocation = (root = document) => $$('select[data-country]:not([data-wired])', root).forEach(country => {
    country.dataset.wired = '1';
    const select = $(`select[data-city-for="${country.id}"]`, root);
    const other = $(`input[data-city-other="${country.id}"]`, root);
    const value = $(`input[data-city-value="${country.id}"]`, root);
    if (!select) return;
    const showOther = (on) => { other.hidden = !on; };
    const fill = async () => {
      const code = country.value;
      if (!code) {
        select.innerHTML = '<option value="">Select a country first</option>';
        select.disabled = true; showOther(false);
        return;
      }
      select.disabled = true;
      select.innerHTML = '<option value="">Loading cities…</option>';
      let names = [];
      try { names = await loadCities(code); } catch (error) { console.error(error); }
      if (country.value !== code) return; // the person has already picked another country
      const wanted = value.value;
      const listed = names.includes(wanted);
      select.innerHTML = '<option value="">Select city</option>'
        + names.map(n => `<option${n === wanted ? ' selected' : ''}>${FL.esc(n)}</option>`).join('')
        + '<option value="__other">Other city…</option>';
      select.disabled = false;
      if ((wanted && !listed) || !names.length) { select.value = '__other'; other.value = wanted; showOther(true); } else showOther(false);
    };
    country.addEventListener('change', () => { value.value = ''; other.value = ''; fill(); });
    select.addEventListener('change', () => {
      const typing = select.value === '__other';
      showOther(typing);
      value.value = typing ? other.value.trim() : select.value;
      if (typing) other.focus();
    });
    other.addEventListener('input', () => { value.value = other.value.trim(); });
    // Phone code follows the country until the person picks a code of their own.
    const phone = $(`select[data-phone-for="${country.id}"]`, root);
    if (phone) {
      phone.addEventListener('change', () => { phone.dataset.touched = '1'; });
      country.addEventListener('change', () => { if (!phone.dataset.touched && country.value) phone.value = country.value; });
    }
    fill();
  });
  FL.countryOptions = (selected) => '<option value="">Select country</option>'
    + APP.countries.map(([code, name]) => `<option value="${code}"${code === selected ? ' selected' : ''}>${FL.esc(name)}</option>`).join('');
  /* The same fields as the <x-location> Blade component, for forms built in the browser. */
  FL.locationFields = (id, country, city) => `
    <div class="field"><label class="label" for="${id}">Country</label><select class="select" id="${id}" data-country>${FL.countryOptions(country)}</select></div>
    <div class="field"><label class="label" for="${id}City">City</label><select class="select" id="${id}City" data-city-for="${id}"></select>
      <input class="input mt-4" data-city-other="${id}" placeholder="Type your city" aria-label="Type your city" maxlength="120" hidden>
      <input type="hidden" data-city-value="${id}" value="${FL.esc(city)}"></div>`;
  FL.city = (id, root = document) => $(`input[data-city-value="${id}"]`, root).value;

  /* ---------- Header menus ---------- */
  const dropdowns = $$('[data-dd]');
  const menuOf = (b) => document.getElementById(b.getAttribute('aria-controls'));
  const setMenu = (b, open) => { b.setAttribute('aria-expanded', String(open)); menuOf(b).hidden = !open; };
  const closeMenus = (except) => dropdowns.forEach(b => { if (b !== except) setMenu(b, false); });
  const canHover = window.matchMedia('(hover: hover)').matches;
  dropdowns.forEach(b => {
    b.addEventListener('click', (e) => { e.stopPropagation(); const open = menuOf(b).hidden || canHover && !!b.closest('.flh__item'); closeMenus(b); setMenu(b, open); });
    const item = b.closest('.flh__item');
    if (item && canHover) {
      item.addEventListener('mouseenter', () => { closeMenus(b); setMenu(b, true); });
      item.addEventListener('mouseleave', () => setMenu(b, false));
    }
  });
  document.addEventListener('click', (e) => { if (!e.target.closest('.fl-menu-wrap, .flh__item')) closeMenus(); });
  const burger = document.getElementById('flBurger'), mobile = document.getElementById('flMobile');
  if (burger) burger.addEventListener('click', () => {
    const open = mobile.hidden;
    mobile.hidden = !open;
    burger.setAttribute('aria-expanded', String(open));
    burger.innerHTML = `<i class="bi ${open ? 'bi-x-lg' : 'bi-list'}"></i>`;
  });
  const searchIn = document.getElementById('flWhat');
  if (searchIn) searchIn.addEventListener('change', () => { searchIn.form.action = searchIn.value; });

  /* Side drawer and sticky header of the information pages */
  const drawer = document.getElementById('drawer'), drawerToggle = document.getElementById('menuToggle');
  const setDrawer = (open) => {
    if (!drawer) return;
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', String(!open));
    drawerToggle.setAttribute('aria-expanded', String(open));
    document.body.style.overflow = open ? 'hidden' : '';
  };
  if (drawer) {
    drawerToggle.addEventListener('click', () => setDrawer(true));
    $$('[data-close]', drawer).forEach(el => el.addEventListener('click', () => setDrawer(false)));
  }
  const siteHeader = document.getElementById('siteHeader');
  if (siteHeader) window.addEventListener('scroll', () => siteHeader.classList.toggle('is-scrolled', window.scrollY > 40), { passive: true });

  /* ---------- Dialogs: [data-modal-open="id"], [data-modal-close] ---------- */
  FL.openModal = (modal) => { modal.hidden = false; document.body.style.overflow = 'hidden'; $('input:not([type=hidden]), textarea, select', modal)?.focus(); };
  FL.closeModal = (modal) => { modal.hidden = true; document.body.style.overflow = ''; };
  document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-modal-open]');
    if (open) FL.openModal(document.getElementById(open.dataset.modalOpen));
    const close = e.target.closest('[data-modal-close]') || (e.target.classList?.contains('modal') ? e.target : null);
    if (close) FL.closeModal(close.closest('.modal'));
  });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    closeMenus(); setDrawer(false);
    $$('.modal:not([hidden])').forEach(FL.closeModal);
  });

  /* ---------- Tabs: [data-tabset] > [data-tab] + [data-panel] ---------- */
  document.addEventListener('click', (e) => {
    const tab = e.target.closest('[data-tab]'), set = tab?.closest('[data-tabset]');
    if (!set) return;
    if (tab.tagName === 'A') e.preventDefault();
    $$('[data-tab]', set).forEach(x => { x.classList.toggle('is-active', x === tab); x.setAttribute('aria-selected', String(x === tab)); });
    $$('[data-panel]', set).forEach(p => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
  });

  /* ---------- Forms ---------- */
  document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-pw-toggle]');
    if (!toggle) return;
    const input = $('input', toggle.parentElement), show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    toggle.innerHTML = `<i class="bi ${show ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { e.preventDefault(); return; }
    // Stop double submits. Forms handled by a script re-enable their own button.
    if (form.dataset.once !== undefined) setTimeout(() => $$('button[type=submit]', form).forEach(b => { b.disabled = true; }), 0);
  });
  window.addEventListener('pageshow', (e) => { if (e.persisted) $$('form[data-once] button[type=submit]').forEach(b => { b.disabled = false; }); });

  /* ---------- Fade-in on scroll ---------- */
  const revealed = $$('.reveal');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => entries.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
    }), { rootMargin: '0px 0px -8% 0px' });
    revealed.forEach(el => io.observe(el));
  } else revealed.forEach(el => el.classList.add('is-visible'));

  /* ---------- "Online now": tell the server every minute while the page is open ---------- */
  if (APP.presenceUrl) setInterval(() => {
    if (document.visibilityState === 'visible') FL.request('POST', APP.presenceUrl).catch(() => {});
  }, 60000);

  FL.wireLocation();
})();
