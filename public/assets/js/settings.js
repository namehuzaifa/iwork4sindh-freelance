/* Website settings in the admin panel: pictures, colours, questions, preview of the look, preview of search results. */
(function () {
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const preview = $('#setPreview');

  /* ---------- Pictures: show the chosen file ---------- */
  $$('[data-image]').forEach((box) => {
    const file = $('input[type=file]', box), img = $('img', box), none = $('.set-img__box span', box), remove = $('.set-img__remove input', box), saved = img.getAttribute('src');
    const show = (src) => { img.hidden = !src; none.hidden = !!src; if (src) img.src = src; box.dispatchEvent(new CustomEvent('picture', { bubbles: true, detail: src })); };
    file.addEventListener('change', () => { if (remove) remove.checked = false; show(file.files[0] ? URL.createObjectURL(file.files[0]) : saved); });
    if (remove) remove.addEventListener('change', () => { file.value = ''; show(remove.checked ? img.dataset.original : saved); });
  });

  /* ---------- Colours ---------- */
  const rgb = (hex) => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));
  const mix = (hex, other, share) => { const a = rgb(hex), b = rgb(other); return `#${a.map((x, i) => Math.round(x * share + b[i] * (1 - share)).toString(16).padStart(2, '0')).join('')}`; };
  const contrast = (hex) => { // of white text on the colour, as App\Support\Theme does it
    const [r, g, b] = rgb(hex).map(v => ((v /= 255) <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4));
    return 1.05 / (.2126 * r + .7152 * g + .0722 * b + .05);
  };
  $$('[data-color]').forEach((box) => {
    const pick = $('input[type=color]', box), text = $('.input', box), note = $('[data-color-note]', box.parentElement);
    const check = () => {
      if (!/^#[0-9a-f]{6}$/i.test(text.value)) { note.textContent = 'Write the colour as # and six letters or digits, for example #0A65CC.'; note.className = 'help text-danger'; return; }
      pick.value = text.value.toLowerCase();
      const value = contrast(text.value);
      note.className = `help${value < 3 ? ' text-danger' : ''}`;
      note.textContent = value < 3 ? 'Too light: white text on it cannot be read.' : value < 4.5 && box.dataset.color !== 'color_accent' ? 'White text on it is a little hard to read. A darker colour is better.' : box.dataset.color === 'color_accent' ? '' : 'White text on it is easy to read.';
      look();
    };
    pick.addEventListener('input', () => { text.value = pick.value.toUpperCase(); check(); });
    text.addEventListener('input', check);
    $('[data-color-reset]', box).addEventListener('click', () => { text.value = box.dataset.default; check(); });
    box.check = check;
  });

  /* ---------- Preview of logo, colours and fonts ---------- */
  function look() {
    if (!preview) return;
    const form = $('#setForm').elements, page = $('.set-preview__page', preview), set = (name, value) => page.style.setProperty(name, value);
    const main = form.color_primary.value, second = form.color_accent.value;
    if (/^#[0-9a-f]{6}$/i.test(main)) { set('--p-main', main); set('--p-dark', mix(main, '#000000', .46)); set('--p-soft', mix(main, '#ffffff', .11)); }
    if (/^#[0-9a-f]{6}$/i.test(second)) set('--p-second', second);
    const font = (select, name, other) => {
      const option = select.selectedOptions[0];
      if (option?.dataset.css && !$(`link[href="${option.dataset.css}"]`)) document.head.insertAdjacentHTML('beforeend', `<link rel="stylesheet" href="${option.dataset.css}">`);
      set(name, select.value ? `"${select.value}", sans-serif` : other);
    };
    font(form.font_body, '--p-font', 'inherit');
    font(form.font_heading, '--p-heading', 'var(--p-font)');
    set('--p-size', `${form.font_size.value / 100}`);
    set('--p-round', { square: '4px', round: '10px', soft: '18px' }[form.corners.value]);
    set('--p-logo', `${Math.min(44, Math.max(14, form.logo_height.value || 20))}px`);
  }
  if (preview) {
    $('#setForm').addEventListener('input', look);
    $('#setForm').addEventListener('change', look);
    $('#setForm').addEventListener('picture', (e) => {
      const key = e.target.closest('[data-setting]').dataset.setting, head = $('.set-preview__head img', preview), foot = $('.set-preview__foot img', preview);
      if (key === 'logo') { head.src = e.detail; if (foot.classList.contains('is-white')) foot.src = e.detail; }
      if (key === 'logo_dark') { foot.classList.toggle('is-white', !e.detail); foot.src = e.detail || head.src; }
    });
  }
  $$('[data-color]').forEach(box => box.check());
  look();

  /* ---------- Questions and answers: add, sort, delete ---------- */
  $$('[data-faq]').forEach((box) => {
    const rows = $('[data-faq-rows]', box);
    const number = () => $$('.set-faq__row', rows).forEach((row, i) => $$('[name]', row).forEach((el) => { el.name = el.name.replace(/\[\d+\]/, `[${i}]`); }));
    $('[data-faq-add]', box).addEventListener('click', () => {
      rows.append($('template', box).content.cloneNode(true));
      number();
      $('input', rows.lastElementChild).focus();
    });
    rows.addEventListener('input', (e) => { if (e.target.name?.endsWith('[q]')) $('[data-faq-title]', e.target.closest('.set-faq__row')).textContent = e.target.value || 'New question'; });
    rows.addEventListener('click', (e) => {
      const button = e.target.closest('button'), row = e.target.closest('.set-faq__row');
      if (!button || !button.closest('.set-faq__tools')) return;
      e.preventDefault(); // it is inside <summary>
      if ('faqUp' in button.dataset) row.previousElementSibling?.before(row);
      if ('faqDown' in button.dataset) row.nextElementSibling?.after(row);
      if ('faqRemove' in button.dataset) { if (!$('input', row).value || window.confirm('Delete this question?')) row.remove(); } else button.focus();
      number();
    });
  });

  /* ---------- Search results ---------- */
  const seo = $('[data-seo]');
  if (seo) {
    const short = (text, max) => (text.length > max ? `${text.slice(0, max).trimEnd()} …` : text);
    const draw = (page) => {
      const title = $('[data-seo-title]', page), text = $('[data-seo-text]', page), ending = seo.elements.seo_ending.value.trim() || seo.dataset.ending;
      const shown = title.value.trim() || title.dataset.original, about = text.value.trim() || text.dataset.original;
      const full = shown.endsWith(ending) ? shown : `${shown} | ${ending}`;
      $('[data-seo-look-title]', page).textContent = short(full, 62);
      $('[data-seo-look-text]', page).textContent = short(about, 160);
      $('[data-seo-shown]', page).textContent = shown;
      $('[data-seo-hidden]', page).hidden = $('[data-seo-index]', page).checked;
      [[title, full], [text, about]].forEach(([el, value]) => {
        const count = $('[data-seo-count]', el.parentElement), max = Number(count.dataset.seoCount), words = /\{\w+\}/.test(value);
        count.textContent = words ? `Google shows about ${max} characters.` : `${value.length} characters${el === title ? ' with the end of the title' : ''}. Google shows about ${max}.`;
      });
    };
    const all = () => $$('[data-seo-page]', seo).forEach(draw);
    let last = null;
    seo.addEventListener('focusin', (e) => { if (e.target.matches('[data-seo-title], [data-seo-text]')) last = e.target; });
    seo.addEventListener('input', (e) => { const page = e.target.closest('[data-seo-page]'); if (page) draw(page); else if (e.target.name === 'seo_ending') all(); });
    seo.addEventListener('click', (e) => {
      const word = e.target.closest('[data-seo-word]');
      if (!word) return;
      const page = word.closest('[data-seo-page]'), field = last && page.contains(last) ? last : $('[data-seo-title]', page);
      field.setRangeText(word.textContent, field.selectionStart, field.selectionEnd, 'end');
      field.focus();
      draw(page);
    });
    all();
  }

  /* ---------- Code: the Tab key writes spaces (Escape first, then Tab leaves the field) ---------- */
  $$('[data-code]').forEach((area) => {
    let leave = false;
    area.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') { leave = true; return; }
      if (e.key === 'Tab' && !e.shiftKey && !leave) { e.preventDefault(); area.setRangeText('  ', area.selectionStart, area.selectionEnd, 'end'); area.dispatchEvent(new Event('input', { bubbles: true })); }
      leave = false;
    });
  });
})();
