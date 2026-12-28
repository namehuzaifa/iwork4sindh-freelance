/* Admin panel: side menu, dialogs that fill themselves, chart tooltip. Loaded after app.js. */
(function () {
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];

  /* ---------- Side menu on small screens ---------- */
  const side = $('#admSide'), scrim = $('#admScrim'), burger = $('#admBurger');
  const setSide = (open) => { side.classList.toggle('is-open', open); scrim.hidden = !open; burger.setAttribute('aria-expanded', String(open)); };
  if (burger) {
    burger.addEventListener('click', () => setSide(!side.classList.contains('is-open')));
    scrim.addEventListener('click', () => setSide(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setSide(false); });
  }

  /* ---------- Light or dark ----------
     A cookie, so the server sends the next page in the right colours at once */
  const theme = $('#admTheme');
  if (theme) {
    theme.addEventListener('click', () => {
      const dark = document.documentElement.dataset.theme !== 'dark';
      if (dark) document.documentElement.dataset.theme = 'dark'; else delete document.documentElement.dataset.theme;
      theme.setAttribute('aria-pressed', String(dark));
      document.cookie = `admin_theme=${dark ? 'dark' : 'light'}; path=/admin; max-age=31536000; samesite=lax${location.protocol === 'https:' ? '; secure' : ''}`;
    });
  }

  /* ---------- Dialogs ----------
     values: { field: value, _action: form address, $text: { key: "shown text" } } */
  const fill = (modal, values) => {
    const form = $('form', modal);
    if (values._action) form.action = values._action;
    Object.entries(values).forEach(([name, value]) => {
      if (name === '$text') { Object.entries(value).forEach(([key, text]) => $$(`[data-text="${key}"]`, modal).forEach(el => { el.textContent = text; })); return; }
      if (['_token', '_modal'].includes(name)) return;
      if (Array.isArray(value)) { $$(`[name="${name}[]"]`, form).forEach(box => { box.checked = value.map(String).includes(box.value); }); return; }
      const input = form.elements[name];
      if (input) input.value = value ?? '';
    });
  };
  document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-fill]');
    if (button) {
      const modal = document.getElementById(button.dataset.modalOpen);
      $$('.adm-alert', modal).forEach(el => el.remove()); // an old error belongs to another row
      fill(modal, JSON.parse(button.dataset.fill));
    }
  });
  // After a validation error: open the same dialog again with what was typed.
  const reopen = $('#reopen');
  if (reopen) {
    const { modal: id, values } = JSON.parse(reopen.textContent), modal = document.getElementById(id);
    if (modal) { $$('[type=checkbox]', modal).forEach(box => { box.checked = false; }); fill(modal, values); FL.openModal(modal); }
  }

  /* ---------- Filters apply as soon as they change ---------- */
  $$('form[data-auto] select').forEach(select => select.addEventListener('change', () => select.form.requestSubmit()));

  /* ---------- Chart tooltip: shows every series of the hovered or focused day ---------- */
  $$('.chart').forEach(chart => {
    const tip = $('.chart__tip', chart);
    const show = (col) => {
      tip.replaceChildren();
      const title = document.createElement('small');
      title.textContent = col.dataset.label;
      tip.append(title);
      JSON.parse(col.dataset.values).forEach(([name, value, key]) => {
        const row = document.createElement('div'), mark = document.createElement('i'), number = document.createElement('b'), label = document.createElement('span');
        mark.className = `chart__key chart__key--${key}`; number.textContent = value; label.textContent = name;
        row.append(mark, number, label); tip.append(row);
      });
      tip.hidden = false;
      const box = chart.getBoundingClientRect(), c = col.getBoundingClientRect();
      const left = c.left - box.left + c.width / 2 - tip.offsetWidth / 2;
      tip.style.left = `${Math.max(0, Math.min(left, box.width - tip.offsetWidth))}px`;
    };
    $$('.chart__col', chart).forEach(col => {
      col.addEventListener('pointerenter', () => show(col));
      col.addEventListener('focus', () => show(col));
      col.addEventListener('blur', () => { tip.hidden = true; });
    });
    $('.chart__plot', chart).addEventListener('pointerleave', () => { tip.hidden = true; });
  });
})();
