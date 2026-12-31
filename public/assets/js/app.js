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

  /* ---------- Light or dark ----------
     A cookie, so the server sends the next page in the right colours at once (App\Support\Theme::isDark) */
  const setTheme = (dark) => {
    document.documentElement.toggleAttribute('data-theme', dark);
    if (dark) document.documentElement.dataset.theme = 'dark';
    $$('[data-theme-toggle]').forEach(button => button.setAttribute('aria-pressed', String(dark)));
  };
  $$('[data-theme-toggle]').forEach(button => button.addEventListener('click', () => {
    const dark = document.documentElement.dataset.theme !== 'dark';
    setTheme(dark);
    document.cookie = `fl_theme=${dark ? 'dark' : 'light'}; path=/; max-age=31536000; samesite=lax${location.protocol === 'https:' ? '; secure' : ''}`;
  }));
  /* After "Back", and in other open tabs, the browser shows a copy of the page from before the click */
  const keepTheme = () => {
    const saved = document.cookie.match(/(?:^|; )fl_theme=(dark|light)/)?.[1];
    if (saved && $('link[href*="/css/dark.css"]')) setTheme(saved === 'dark');
  };
  keepTheme();
  window.addEventListener('pageshow', keepTheme);
  document.addEventListener('visibilitychange', keepTheme);

  /* ---------- Helpers ---------- */
  FL.esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  FL.initials = (name) => String(name).trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || '?';
  FL.money = (amount, currency) => {
    const value = Number(amount);
    const digits = Number.isInteger(value) ? 0 : 2;
    return `${APP.currencies[currency]}${currency === 'PKR' ? ' ' : ''}${value.toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits })}`;
  };
  FL.toast = (message, type = 'ok') => {
    let toast = document.getElementById('flToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'flToast'; toast.className = 'fl-toast'; toast.setAttribute('role', 'status');
      document.body.appendChild(toast);
    }
    toast.innerHTML = `<i class="bi ${type === 'ok' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill'}"></i>${FL.esc(message)}`;
    toast.classList.toggle('is-error', type !== 'ok');
    toast.classList.add('is-on');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => toast.classList.remove('is-on'), type === 'ok' ? 3000 : 6000);
  };

  /* ---------- Server calls ----------
     Resolves with the JSON answer. Throws an Error whose message is ready to show;
     error.fields holds the validation messages by field name. */
  FL.request = async (method, url, data = null, headers = {}) => {
    const body = data instanceof FormData ? data : FL.formData(data || {});
    if (method !== 'POST') body.append('_method', method);
    let response;
    try {
      response = await fetch(url, {
        method: 'POST', body, credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': APP.csrf, 'X-Requested-With': 'XMLHttpRequest', ...headers },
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

  /* ---------- Pictures: make them smaller before uploading ----------
     screenshot: tall pictures may be up to 4000 high so their text stays readable, and all become JPG, which is much smaller. */
  FL.shrinkImage = (file, maxSide, { screenshot = false } = {}) => new Promise((resolve, reject) => {
    if (!file || !file.type.startsWith('image/')) { reject(new Error('Choose an image file.')); return; }
    if (file.size > 25 * 1024 * 1024) { reject(new Error('Choose an image smaller than 25 MB.')); return; }
    const url = URL.createObjectURL(file), image = new Image();
    image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('The selected image could not be opened.')); };
    image.onload = () => {
      URL.revokeObjectURL(url);
      const scale = Math.min(1, maxSide / image.naturalWidth, (screenshot ? 4000 : maxSide) / image.naturalHeight);
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
      canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
      const context = canvas.getContext('2d');
      if (screenshot) { context.fillStyle = '#fff'; context.fillRect(0, 0, canvas.width, canvas.height); }
      context.drawImage(image, 0, 0, canvas.width, canvas.height);
      // PNG and WebP may be see-through (logos), so they stay PNG.
      const type = screenshot || file.type === 'image/jpeg' ? 'image/jpeg' : 'image/png';
      canvas.toBlob(blob => blob
        ? resolve(new File([blob], type === 'image/png' ? 'image.png' : 'image.jpg', { type }))
        : reject(new Error('The selected image could not be read.')), type, screenshot ? 0.9 : 0.86);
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
    const showOther = (on) => { other.hidden = !on; other.required = on && select.required; };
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
        + '<option value="__other" data-keep>Other city…</option>';
      select.disabled = false;
      if ((wanted && !listed) || !names.length) { select.value = '__other'; other.value = wanted; showOther(true); } else showOther(false);
    };
    country.addEventListener('change', () => { value.value = ''; other.value = ''; fill(); });
    select.addEventListener('change', () => {
      const typing = select.value === '__other';
      showOther(typing);
      // Searched for a city that is not listed, then chose "Other city…": keep what was typed.
      if (typing && !other.value && select.dataset.query) other.value = select.dataset.query;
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

  /* ---------- Skill tags with suggestions ----------
     Returns { values(), refresh() }. refresh() redraws the suggestions after the category changed. */
  FL.skillPicker = (root, { skills: initial = [], max, suggestions, onChange = () => {} }) => {
    const skills = [...initial];
    root.innerHTML = `<div class="fl-tags-input"><input type="text" placeholder="Type any skill" aria-label="Add a skill" maxlength="60"></div>
      <button class="btn btn-outline btn-sm mt-4" type="button" data-add-typed><i class="bi bi-plus-lg"></i>Add skill</button>
      <p class="help mb-0 mt-2" aria-live="polite"></p><div class="fl-suggest"></div>`;
    const box = $('.fl-tags-input', root), input = $('input', root), hint = $('.help', root), suggest = $('.fl-suggest', root);
    const has = (name) => skills.some(s => s.toLowerCase() === name.toLowerCase());
    const draw = () => {
      $$('.fl-tag', box).forEach(t => t.remove());
      input.insertAdjacentHTML('beforebegin', skills.map((s, i) => `<span class="fl-tag">${FL.esc(s)}<button type="button" data-remove="${i}" aria-label="Remove ${FL.esc(s)}"><i class="bi bi-x"></i></button></span>`).join(''));
      suggest.innerHTML = suggestions().filter(s => !has(s)).slice(0, 10).map(s => `<button type="button" data-suggest="${FL.esc(s)}"><i class="bi bi-plus"></i> ${FL.esc(s)}</button>`).join('');
    };
    const add = (value) => {
      const name = value.replace(/\s+/g, ' ').trim();
      if (!name) return;
      if (has(name)) hint.textContent = 'That skill is already added.';
      else if (skills.length >= max) hint.textContent = `You can add up to ${max} skills. Remove one to add another.`;
      else { skills.push(name); hint.textContent = ''; onChange(); }
      draw();
    };
    const addTyped = () => { input.value.split(',').forEach(add); input.value = ''; };
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addTyped(); } });
    $('[data-add-typed]', root).addEventListener('click', () => { addTyped(); input.focus(); });
    box.addEventListener('click', (e) => { const r = e.target.closest('[data-remove]'); if (r) { skills.splice(Number(r.dataset.remove), 1); hint.textContent = ''; onChange(); draw(); } else input.focus(); });
    suggest.addEventListener('click', (e) => { const s = e.target.closest('[data-suggest]'); if (s) add(s.dataset.suggest); });
    draw();
    return { refresh: draw, values: () => { addTyped(); return [...skills]; } };
  };

  /* ---------- Attachments: <x-file-box>. New files stay here until the form is sent with append(). ---------- */
  FL.fileBox = (root, onChange = () => {}) => {
    const list = $('[data-file-list]', root), error = $('[data-file-error]', root), drop = $('[data-file-drop]', root);
    const maxFiles = Number(root.dataset.maxFiles), maxMb = Number(root.dataset.maxMb), extensions = root.dataset.extensions.split(',');
    const files = new Map(), removed = [];
    const size = (bytes) => bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    const add = (picked) => {
      error.textContent = '';
      [...picked].forEach(file => {
        const total = [...files.values()].reduce((sum, f) => sum + f.size, file.size);
        if (!extensions.includes(file.name.split('.').pop().toLowerCase())) { error.textContent = `“${file.name}” has a type we do not accept. Use PDF, Word, Excel, PowerPoint, text, image or ZIP files.`; return; }
        if (list.children.length >= maxFiles) { error.textContent = `You can attach up to ${maxFiles} files.`; return; }
        if (total > maxMb * 1048576) { error.textContent = `The files are too large. Together they can be up to ${maxMb} MB.`; return; }
        const row = document.createElement('div');
        row.className = 'fl-file';
        row.innerHTML = `<i class="bi bi-file-earmark-plus"></i><div class="break-anywhere"><strong>${FL.esc(file.name)}</strong><small>${size(file.size)} · new</small></div><button class="btn btn-ghost btn-sm" type="button" data-remove-file aria-label="Remove ${FL.esc(file.name)}"><i class="bi bi-trash3"></i></button>`;
        files.set(row, file);
        list.append(row);
        onChange();
      });
    };
    list.addEventListener('click', (e) => {
      const row = e.target.closest('[data-remove-file]')?.closest('.fl-file');
      if (!row) return;
      if (row.dataset.existing) removed.push(row.dataset.existing);
      files.delete(row);
      row.remove();
      error.textContent = '';
      onChange();
    });
    $('input[type=file]', drop).addEventListener('change', (e) => { add(e.target.files); e.target.value = ''; });
    ['dragenter', 'dragover'].forEach(name => drop.addEventListener(name, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach(name => drop.addEventListener(name, (e) => { e.preventDefault(); drop.classList.remove('is-over'); }));
    drop.addEventListener('drop', (e) => add(e.dataTransfer.files));
    return {
      names: () => [...files.values()].map(f => f.name),
      append: (data) => {
        files.forEach(file => data.append('files[]', file, file.name));
        removed.forEach(id => data.append('remove_files[]', id));
      },
    };
  };

  /* ---------- Filters that update the list without reloading the page ----------
     <form data-live="resultsId">. Without JavaScript the form still works as a normal search. */
  $$('form[data-live]').forEach(form => {
    const target = form.dataset.live, panel = $('.filters', form) || form, scrim = $('.filters-scrim');
    let running = null;
    // On small screens the filters slide in over the page. "filters--panel" opens under the search bar on large ones.
    const inPage = () => panel.classList.contains('filters--panel') && !window.matchMedia('(max-width: 1024px)').matches;
    const setPanel = (open) => {
      panel.classList.toggle('is-open', open);
      if (scrim) scrim.hidden = !open || inPage();
      document.body.style.overflow = open && !inPage() ? 'hidden' : '';
      $$('[data-filter-open]', form).forEach(b => b.setAttribute('aria-expanded', String(open)));
    };
    const load = async () => {
      const query = new URLSearchParams([...new FormData(form)].filter(([, value]) => value !== ''));
      const url = `${form.action}${query.size ? `?${query}` : ''}`;
      running?.abort();
      const request = running = new AbortController();
      const list = document.getElementById(target);
      list.setAttribute('aria-busy', 'true');
      try {
        const response = await fetch(url, { signal: request.signal, headers: { Accept: 'text/html' } });
        if (!response.ok) throw new Error(`Search failed (${response.status})`);
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const focused = form.contains(document.activeElement) ? document.activeElement : null; // e.g. the sort order
        list.innerHTML = page.getElementById(target).innerHTML;
        $$('[data-live-part][id]', form).forEach(part => part.replaceWith(page.getElementById(part.id) || part)); // e.g. the number of filters in use
        if (focused?.id && !focused.isConnected) document.getElementById(focused.id)?.focus({ preventScroll: true });
        history.replaceState(null, '', url);
      } catch (error) {
        if (error.name === 'AbortError') return;
        console.error(error);
        FL.toast('The list could not be updated. Please try again.', 'error');
      }
      if (running === request) list.removeAttribute('aria-busy');
    };
    form.addEventListener('change', (e) => { if (e.target.type !== 'search' && e.target.type !== 'text') load(); });
    form.addEventListener('submit', (e) => { e.preventDefault(); setPanel(false); load(); });
    $$('[data-filter-open]').forEach(b => b.addEventListener('click', () => setPanel(!(inPage() && panel.classList.contains('is-open')))));
    $$('[data-filter-close]').forEach(b => b.addEventListener('click', () => setPanel(false)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && panel.classList.contains('is-open')) setPanel(false); });
  });

  /* ---------- Heart buttons: <button data-save="address" aria-pressed="false"> ---------- */
  document.addEventListener('click', async (e) => {
    const button = e.target.closest('[data-save]');
    if (!button || button.disabled) return;
    const saved = button.getAttribute('aria-pressed') !== 'true';
    button.disabled = true;
    try {
      await FL.request(saved ? 'PUT' : 'DELETE', button.dataset.save);
      button.setAttribute('aria-pressed', String(saved));
      button.classList.toggle('is-on', saved);
      $('i', button).className = `bi ${saved ? 'bi-heart-fill' : 'bi-heart'}`;
      const text = $('[data-save-text]', button), list = button.dataset.saveKind === 'freelancer' ? 'Saved talent' : 'Saved projects';
      if (text) text.textContent = saved ? 'Saved' : 'Save project';
      else button.setAttribute('aria-label', (button.getAttribute('aria-label') || '').replace(saved ? 'Save' : 'Remove from saved', saved ? 'Remove from saved' : 'Save'));
      FL.toast(saved ? `Saved. Find it under “${list}”.` : `Removed from your ${list.toLowerCase()}.`);
    } catch (error) { FL.toast(error.message, 'error'); }
    button.disabled = false;
  });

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
    if (open) {
      const modal = document.getElementById(open.dataset.modalOpen);
      if (open.dataset.action) $('form', modal).action = open.dataset.action; // one dialog for every row of a list
      FL.openModal(modal);
    }
    const close = e.target.closest('[data-modal-close]') || (e.target.classList?.contains('modal') ? e.target : null);
    if (close) FL.closeModal(close.closest('.modal'));
  });
  $$('.modal:not([hidden])').forEach(FL.openModal); // opened by the server, e.g. to show an error
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    closeMenus(); setDrawer(false);
    $$('.modal:not([hidden])').forEach(FL.closeModal);
  });

  /* ---------- Tabs: [data-tabset] > [data-tab] + [data-panel]. A link with data-tab-show="ms" opens that tab, then goes to its #address ---------- */
  document.addEventListener('click', (e) => {
    const link = e.target.closest('[data-tab-show]');
    if (link) $(`[data-tab="${link.dataset.tabShow}"]`)?.click();
    const tab = e.target.closest('[data-tab]'), set = tab?.closest('[data-tabset]');
    if (!set) return;
    if (tab.tagName === 'A') e.preventDefault();
    $$('[data-tab]', set).forEach(x => { x.classList.toggle('is-active', x === tab); x.setAttribute('aria-selected', String(x === tab)); });
    $$('[data-panel]', set).forEach(p => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
  });

  /* ---------- Pictures: [data-gallery] > a > img, and buttons with data-picture="address" ---------- */
  document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-gallery] [data-picture]');
    if (!button) return;
    const gallery = button.closest('[data-gallery]'), link = $('a', gallery);
    link.href = $('img', link).src = button.dataset.picture;
    $$('[data-picture]', gallery).forEach(b => b.setAttribute('aria-pressed', String(b === button)));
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
  /* ---------- Messages under the fields ----------
     Used instead of the browser's own bubbles, which show one field at a time and go away: for empty and wrong fields,
     and for the server's answers to <form data-keep>. data-required marks inputs the browser cannot check itself
     (text editors, star ratings, signatures) or does not (forms with novalidate); its value can hold the message. */
  let messageId = 0;
  const boxOf = (el) => el.closest('.field') || el.closest('.check') || el.parentElement;
  const nameOf = (el) => {
    const label = el.labels?.[0]?.cloneNode(true);
    label?.querySelectorAll('.req, .help').forEach(part => part.remove());
    return el.dataset.name || label?.textContent.trim() || el.getAttribute('aria-label') || 'This field';
  };
  const missing = (el) => el.dataset.required || (el.type === 'checkbox' ? 'Please tick this box to continue.' : el.type === 'radio' ? 'Please choose one of these.' : `${nameOf(el)} is required.`);
  const problemWith = (el) => {
    const v = el.validity;
    if (v.valueMissing) return missing(el);
    if (v.typeMismatch && el.type === 'email') return 'Please enter a full email address, for example name@example.com.';
    if (v.typeMismatch && el.type === 'url') return 'Please enter a full address that starts with https://';
    if (v.tooShort) return `Please use at least ${el.minLength} characters.`;
    if (v.rangeUnderflow && el.dataset.tooLow) return el.dataset.tooLow;
    return el.validationMessage;
  };
  FL.clearError = (el) => {
    const box = boxOf(el);
    (box.matches('.check') ? [box.nextElementSibling] : $$('[role=alert]', box)).forEach(note => { if (note?.matches('span.text-danger[role=alert]:not([data-file-error])')) note.remove(); });
    $$('[aria-invalid]', box).forEach(input => { input.removeAttribute('aria-invalid'); input.removeAttribute('aria-describedby'); });
  };
  FL.setError = (el, message) => {
    FL.clearError(el);
    const box = boxOf(el), note = document.createElement('span');
    note.className = 'help text-danger';
    note.id = `fieldError${++messageId}`;
    note.setAttribute('role', 'alert');
    note.textContent = message;
    if (box.matches('.check')) box.after(note); else box.append(note);
    el.setAttribute('aria-invalid', 'true');
    el.setAttribute('aria-describedby', note.id);
  };
  /* errors: [[input, message], …]. Shows them all and goes to the first one. */
  FL.showErrors = (errors) => {
    errors.sort(([a], [b]) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
    errors.forEach(([el, message]) => {
      for (let part = el.closest('details:not([open])'); part; part = part.parentElement.closest('details:not([open])')) part.open = true;
      FL.setError(el, message);
    });
    const first = errors.find(([el]) => boxOf(el).offsetParent);
    if (!first) { FL.toast(errors[0][1], 'error'); return; } // in a part of the form that is not open
    const [el] = first;
    (el.editor || (el.type === 'hidden' ? $('button, select, input:not([type=hidden])', boxOf(el)) : el))?.focus({ preventScroll: true });
    boxOf(el).scrollIntoView({ block: 'center', behavior: 'smooth' });
  };
  const emptyOnes = (form) => $$('[data-required]', form).filter(el => (el.type === 'checkbox' ? !el.checked : !el.value.trim()));
  let invalid = [];
  document.addEventListener('invalid', (e) => {
    e.preventDefault(); // no browser bubble
    invalid.push(e.target);
    if (invalid.length > 1) return; // the browser reports every field, one after another
    setTimeout(() => {
      const list = [...new Set([...invalid, ...(invalid[0].form ? emptyOnes(invalid[0].form) : [])])];
      invalid = [];
      FL.showErrors(list.map(el => [el, el.validity.valid || el.type === 'hidden' ? missing(el) : problemWith(el)]));
    }, 0);
  }, true);
  document.addEventListener('submit', (e) => {
    const empty = emptyOnes(e.target);
    if (!empty.length) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    FL.showErrors(empty.map(el => [el, missing(el)]));
  }, true);
  ['input', 'change'].forEach(name => document.addEventListener(name, (e) => { if (e.target.closest?.('.field, .check')) FL.clearError(e.target); }));

  /* <form data-keep> is sent in the background: a mistake does not reload the page, so passwords and chosen files stay.
     App\Http\Middleware\AnswerKeptForm answers with the page to open next. */
  const sendKept = async (form) => {
    const buttons = $$('button[type=submit]', form);
    $('[data-form-error]', form)?.remove();
    buttons.forEach(b => { b.disabled = true; });
    try {
      const { redirect } = await FL.request('POST', form.action, new FormData(form), { 'X-Keep-Form': '1' });
      const to = new URL(redirect, location.href);
      location.href = to.href;
      if (to.hash && to.pathname + to.search === location.pathname + location.search) location.reload(); // only the #part changed
    } catch (error) {
      setTimeout(() => buttons.forEach(b => { b.disabled = false; }), 0);
      const found = Object.entries(error.fields || {}).map(([key, messages]) => {
        const [name, ...parts] = key.split('.'); // "faq.2.q" belongs to the field faq[2][q]
        return [$(`[name="${name}${parts.map(part => `[${part}]`).join('')}"]`, form) || $(`[name="${name}"], [name="${name}[]"]`, form), messages[0]];
      }).filter(([el]) => el);
      if (found.length) { FL.showErrors(found); return; }
      const last = buttons[buttons.length - 1];
      (last.closest('.form-actions') || last).insertAdjacentHTML('beforebegin', `<p class="help text-danger" role="alert" data-form-error>${FL.esc(error.message)}</p>`);
    }
  };
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { e.preventDefault(); return; }
    if (form.dataset.keep !== undefined && !e.defaultPrevented) { e.preventDefault(); sendKept(form); return; }
    // Stop double submits. Forms handled by a script re-enable their own button.
    if (form.dataset.once !== undefined) setTimeout(() => $$('button[type=submit]', form).forEach(b => { b.disabled = true; }), 0);
  });
  window.addEventListener('pageshow', (e) => { if (e.persisted) $$('form[data-once] button[type=submit]').forEach(b => { b.disabled = false; }); });

  /* ---------- Star rating: <x-rating-input> ---------- */
  document.addEventListener('click', (e) => {
    const star = e.target.closest('[data-rating] [data-r]');
    if (!star) return;
    const group = star.closest('[data-rating]'), value = Number(star.dataset.r);
    $('input', group).value = value;
    $('input', group).dispatchEvent(new Event('change', { bubbles: true }));
    $$('[data-r]', group).forEach(b => {
      b.classList.toggle('is-on', Number(b.dataset.r) <= value);
      b.setAttribute('aria-checked', String(Number(b.dataset.r) === value));
    });
  });

  /* ---------- File pickers in normal forms: <x-file-drop> lists the chosen files ---------- */
  document.addEventListener('change', (e) => {
    const input = e.target.closest('input[type=file][data-file-names]');
    if (!input) return;
    const out = document.getElementById(input.dataset.fileNames), files = [...input.files];
    const mb = files.reduce((sum, f) => sum + f.size, 0) / 1024 / 1024, { files: max, files_mb: maxMb } = APP.limits;
    const size = (bytes) => bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    const problem = mb > maxMb ? `Too large: the files can be up to ${maxMb} MB together.` : files.length > max ? `You can attach up to ${max} files.` : '';
    out.hidden = !files.length;
    out.classList.toggle('is-error', !!problem);
    input.closest('.fl-drop')?.classList.toggle('has-files', files.length > 0 && !problem);
    out.innerHTML = problem ? FL.esc(problem) : files.map(f => `<div class="fl-file"><i class="bi bi-file-earmark-check"></i><div class="break-anywhere"><strong>${FL.esc(f.name)}</strong><small>${size(f.size)} · will be sent with this form</small></div></div>`).join('');
  });

  /* ---------- A long list that starts with six: data-show-all="list id" ---------- */
  $$('[data-show-all]').forEach(button => button.addEventListener('click', () => {
    const list = document.getElementById(button.dataset.showAll);
    const next = list.children[6];
    list.classList.remove('fl-few');
    button.remove();
    next?.querySelector('a')?.focus();
  }));

  /* ---------- Long text: data-more="260" shows that many pixels and a "Read more" button when there is clearly more ---------- */
  $$('[data-more]').forEach(text => {
    const height = Number(text.dataset.more);
    if (text.scrollHeight < height * 1.35) return;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'fl-more-btn';
    const set = (open) => {
      text.classList.toggle('is-cut', !open);
      text.style.maxHeight = open ? '' : `${height}px`;
      button.setAttribute('aria-expanded', String(open));
      button.innerHTML = open ? 'Read less <i class="bi bi-chevron-up"></i>' : 'Read more <i class="bi bi-chevron-down"></i>';
    };
    button.addEventListener('click', () => {
      const open = button.getAttribute('aria-expanded') !== 'true';
      set(open);
      if (!open && text.getBoundingClientRect().top < 0) text.scrollIntoView({ block: 'center' });
    });
    text.after(button);
    set(false);
  });

  /* ---------- Copy a link: <button data-copy="address"> · YouTube: the player loads after a click on the picture ---------- */
  document.addEventListener('click', async (e) => {
    const copy = e.target.closest('[data-copy]'), video = e.target.closest('[data-video]');
    if (copy) {
      try { await navigator.clipboard.writeText(copy.dataset.copy); }
      catch (error) { // no permission, or the page is not on https
        const input = copy.parentElement.querySelector('input');
        input?.select();
        if (!input || !document.execCommand('copy')) { FL.toast('Select the link and copy it.', 'error'); return; }
      }
      FL.toast('Link copied.');
    }
    if (video && !e.ctrlKey && !e.metaKey) {
      e.preventDefault();
      const player = document.createElement('iframe');
      player.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(video.dataset.video)}?autoplay=1&rel=0`;
      player.title = video.getAttribute('aria-label') || 'Video';
      player.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      player.allowFullscreen = true;
      player.referrerPolicy = 'strict-origin-when-cross-origin';
      const box = document.createElement('div');
      box.className = 'fl-video';
      box.append(player);
      video.replaceWith(box);
    }
  });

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
