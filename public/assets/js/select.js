/* Searchable lists for every <select> on the site.
   The real <select> stays on the page: its look, its form value, required checks and
   change events all work as before. Only the browser's own drop-down is replaced by a
   list with a search box (shown when there are SEARCH_FROM choices or more).
   Works for selects added later too (country/city, profile forms), because it listens
   on the document. Opt out with <select data-native>.
   <optgroup label> becomes a heading; <option data-count> shows a number on the right.
   <option data-keep> stays in the list whatever is typed (e.g. "Other city…"); after a
   pick, select.dataset.query holds what was typed. */
(() => {
  const SEARCH_FROM = 8;
  const NARROW = 640; // below this width the list opens as a sheet at the top of the screen
  const finePointer = window.matchMedia('(pointer: fine)');
  let open = null; // { select, panel, backdrop, input, list, empty, items, shown, active, query, sheet }
  let touch = null, touchOpenedAt = 0, typed = '', typedAt = 0;

  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const norm = (s) => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const usable = (el) => el instanceof HTMLSelectElement && !el.multiple && el.size <= 1 && !el.disabled && !('native' in el.dataset);
  const labelOf = (select) => {
    const label = select.labels?.[0]?.textContent || select.getAttribute('aria-label') || select.closest('fieldset')?.querySelector('legend')?.textContent || 'Choose';
    return label.replace(/\*/g, '').trim();
  };

  const itemsOf = (select) => [...select.options].filter((o) => !o.hidden).map((o) => {
    const label = o.text.trim();
    const hint = o.title && o.title !== label ? o.title.trim() : '';
    const words = norm(`${label} ${hint}`);
    return {
      index: o.index, label, hint, keep: 'keep' in o.dataset, disabled: o.disabled,
      group: o.parentElement.tagName === 'OPTGROUP' ? o.parentElement.label : '', count: o.dataset.count || '',
      words, initials: norm(hint || label).split(/[^a-z0-9]+/).filter(Boolean).map((w) => w[0]).join(''), // "uae", "uk"
    };
  });

  /* Best matches first: starts with the text, then a word starts with it, then anywhere. */
  const filter = (items, query) => {
    const q = norm(query);
    if (!q) return items;
    const ranked = [];
    items.forEach((item, order) => {
      let rank = -1;
      if (item.words.startsWith(q)) rank = 0;
      else if (item.words.split(/[^a-z0-9+]+/).some((w) => w.startsWith(q))) rank = 1;
      else if (q.length > 1 && item.initials.startsWith(q)) rank = 1;
      else if (item.words.includes(q)) rank = 2;
      else if (item.keep) rank = 3;
      if (rank >= 0) ranked.push({ item, rank, order });
    });
    return ranked.sort((a, b) => a.rank - b.rank || a.order - b.order).map((r) => r.item);
  };

  const mark = (text, query) => {
    const at = query ? text.toLowerCase().indexOf(query.toLowerCase().trim()) : -1;
    if (at < 0 || !query.trim()) return esc(text);
    const end = at + query.trim().length;
    return esc(text.slice(0, at)) + '<mark>' + esc(text.slice(at, end)) + '</mark>' + esc(text.slice(end));
  };

  const draw = () => {
    const { select, list, empty, items, query } = open;
    open.shown = filter(items, query);
    let group = '';
    list.innerHTML = open.shown.map((item) => {
      const head = item.group && item.group !== group && !query ? `<li class="fl-dd__group" role="presentation">${esc(item.group)}</li>` : '';
      group = item.group;
      const selected = item.index === select.selectedIndex;
      return `${head}<li class="fl-dd__opt${selected ? ' is-selected' : ''}" id="fl-dd-${item.index}" role="option" data-index="${item.index}"`
        + ` aria-selected="${selected}"${item.disabled ? ' aria-disabled="true"' : ''}>`
        + `<span class="fl-dd__text">${mark(item.label, query)}${item.hint ? ` <small>${mark(item.hint, query)}</small>` : ''}</span>`
        + `${item.count ? `<span class="fl-dd__count">${esc(item.count)}</span>` : ''}${selected ? '<i class="bi bi-check2" aria-hidden="true"></i>' : ''}</li>`;
    }).join('');
    empty.hidden = open.shown.length > 0;
    empty.textContent = `No matches for “${query.trim()}”`;
    open.list.scrollTop = 0;
    const current = open.shown.find((i) => i.index === select.selectedIndex && !i.disabled);
    setActive(query ? open.shown.find((i) => !i.disabled) : current || open.shown.find((i) => !i.disabled), query ? 'nearest' : 'center');
  };

  /* Scrolls only the list, never the page behind it. */
  const reveal = (li, how) => {
    const list = open.list, top = li.offsetTop, bottom = top + li.offsetHeight;
    if (how === 'center') list.scrollTop = top - (list.clientHeight - li.offsetHeight) / 2;
    else if (top < list.scrollTop) list.scrollTop = top;
    else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight;
  };

  const setActive = (item, scroll = 'nearest') => {
    if (!open) return;
    open.list.querySelector('.is-active')?.classList.remove('is-active');
    open.active = item || null;
    const target = open.input || open.list;
    if (!item) { target.removeAttribute('aria-activedescendant'); return; }
    const li = open.list.querySelector(`[data-index="${item.index}"]`);
    li.classList.add('is-active');
    target.setAttribute('aria-activedescendant', li.id);
    if (scroll) reveal(li, scroll);
  };

  const move = (step) => {
    const choices = open.shown.filter((i) => !i.disabled);
    if (!choices.length) return;
    const at = choices.indexOf(open.active);
    const next = at < 0 ? (step > 0 ? 0 : choices.length - 1) : Math.max(0, Math.min(choices.length - 1, at + step));
    setActive(choices[next]);
  };

  const place = () => {
    if (!open) return;
    const { select, panel, sheet } = open;
    if (sheet) {
      const view = window.visualViewport;
      const top = (view ? view.offsetTop : 0) + 12, height = (view ? view.height : window.innerHeight) - 24;
      Object.assign(panel.style, { top: `${top}px`, maxHeight: `${Math.max(200, height)}px` });
      return;
    }
    const r = select.getBoundingClientRect();
    if (r.bottom < 0 || r.top > window.innerHeight) { close(false); return; }
    const width = Math.min(Math.max(r.width, 240), window.innerWidth - 16);
    const left = Math.max(8, Math.min(r.left, window.innerWidth - width - 8));
    const below = window.innerHeight - r.bottom - 12, above = r.top - 12;
    const up = below < Math.min(380, open.need) && above > below;
    Object.assign(panel.style, {
      left: `${left}px`, width: `${width}px`, maxHeight: `${Math.min(380, up ? above : below)}px`,
      top: up ? '' : `${r.bottom + 4}px`, bottom: up ? `${window.innerHeight - r.top + 4}px` : '',
    });
  };

  const show = (select, { query = '', how = 'mouse' } = {}) => {
    close(false);
    const items = itemsOf(select);
    const search = items.length >= SEARCH_FROM;
    const sheet = window.innerWidth < NARROW;
    const panel = document.createElement('div');
    panel.className = `fl-dd${sheet ? ' fl-dd--sheet' : ''}`;
    panel.innerHTML = (sheet ? `<div class="fl-dd__head"><strong>${esc(labelOf(select))}</strong><button type="button" class="fl-dd__close" aria-label="Close"><i class="bi bi-x-lg"></i></button></div>` : '')
      + (search ? `<div class="fl-dd__search"><i class="bi bi-search" aria-hidden="true"></i><input type="text" placeholder="Search" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-autocomplete="list" aria-controls="fl-dd-list" aria-label="Search ${esc(labelOf(select))}"></div>` : '')
      + `<ul class="fl-dd__list" id="fl-dd-list" role="listbox" tabindex="-1" aria-label="${esc(labelOf(select))}"></ul><p class="fl-dd__empty" hidden></p>`;
    let backdrop = null;
    if (sheet) { backdrop = document.createElement('div'); backdrop.className = 'fl-dd-backdrop'; document.body.append(backdrop); }
    document.body.append(panel);
    open = { select, panel, backdrop, sheet, how, items, query, input: panel.querySelector('input'), list: panel.querySelector('.fl-dd__list'), empty: panel.querySelector('.fl-dd__empty') };
    select.classList.add('is-dd-open');
    select.setAttribute('aria-expanded', 'true');
    if (open.input) open.input.value = query;
    draw();
    open.need = panel.offsetHeight; // full height before any limit, to choose above or below
    place();
    if (open.active) setActive(open.active, query ? 'nearest' : 'center'); // again, now that the list has its height
    // A phone keyboard would cover the list, so on touch screens the search box is focused only when tapped.
    if (how !== 'touch' || !open.input) (open.input || open.list).focus({ preventScroll: true });
  };

  function close(focusSelect = true) {
    if (!open) return;
    const { select, panel, backdrop, how } = open;
    open = null;
    panel.remove(); backdrop?.remove();
    select.classList.remove('is-dd-open');
    select.removeAttribute('aria-expanded');
    if (focusSelect && how !== 'touch') select.focus({ preventScroll: true });
  }

  const pick = (index) => {
    const { select, query } = open;
    const item = open.items.find((i) => i.index === index);
    if (!item || item.disabled) return;
    const changed = select.selectedIndex !== index;
    select.dataset.query = query.trim();
    select.selectedIndex = index;
    close(true);
    if (changed) {
      select.dispatchEvent(new Event('input', { bubbles: true }));
      select.dispatchEvent(new Event('change', { bubbles: true }));
    }
  };

  const panelKeys = (e) => {
    if (!open) return;
    const typeAhead = !open.input && e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey;
    if (typeAhead) { // short lists: letters typed quickly add up, as in the browser's own list ("pak" → Pakistan)
      const now = Date.now();
      typed = (now - typedAt > 700 ? '' : typed) + norm(e.key);
      typedAt = now;
      const found = open.shown.find((i) => !i.disabled && norm(i.label).startsWith(typed));
      if (found) setActive(found);
      e.preventDefault();
      return;
    }
    switch (e.key) {
      case 'ArrowDown': move(1); break;
      case 'ArrowUp': move(-1); break;
      case 'PageDown': move(8); break;
      case 'PageUp': move(-8); break;
      case 'Enter': if (open.active) pick(open.active.index); break;
      case 'Escape': close(true); break;
      case 'Tab': close(true); return; // focus is back on the select, so Tab carries on from there
      default: return;
    }
    e.preventDefault();
    e.stopPropagation(); // Escape must not also close the modal around the field
  };

  /* ---------- Opening ---------- */
  document.addEventListener('mousedown', (e) => {
    const select = e.target;
    if (e.button !== 0 || !usable(select)) return;
    e.preventDefault(); // stops the browser's own list
    if (Date.now() - touchOpenedAt < 800) return;
    if (open?.select === select) { close(true); return; }
    select.focus({ preventScroll: true });
    show(select, { how: 'mouse' });
  }, true);

  document.addEventListener('touchstart', (e) => {
    const t = e.touches[0];
    touch = usable(e.target) && e.touches.length === 1 ? { select: e.target, x: t.clientX, y: t.clientY } : null;
  }, { capture: true, passive: true });
  document.addEventListener('touchend', (e) => {
    const start = touch; touch = null;
    if (!start || e.target !== start.select || !e.cancelable) return;
    const t = e.changedTouches[0];
    if (Math.abs(t.clientX - start.x) > 10 || Math.abs(t.clientY - start.y) > 10) return; // it was a scroll
    e.preventDefault(); // no phone picker
    touchOpenedAt = Date.now();
    if (open?.select === start.select) close(false); else show(start.select, { how: 'touch' });
  }, true);

  document.addEventListener('keydown', (e) => {
    const select = e.target;
    if (!usable(select) || open) return;
    const opener = ['ArrowDown', 'ArrowUp', 'Enter', ' ', 'F4'].includes(e.key);
    const letter = e.key.length === 1 && e.key !== ' ' && !e.ctrlKey && !e.metaKey && !e.altKey;
    if (opener && !e.ctrlKey && !e.metaKey) { e.preventDefault(); show(select, { how: 'keyboard' }); return; }
    if (letter && itemsOf(select).length >= SEARCH_FROM) { e.preventDefault(); show(select, { how: 'keyboard', query: e.key }); }
  }, true);

  /* ---------- Inside the list ---------- */
  document.addEventListener('keydown', (e) => { if (open && open.panel.contains(e.target)) panelKeys(e); }, true);
  document.addEventListener('input', (e) => {
    if (!open || e.target !== open.input) return;
    open.query = open.input.value;
    draw();
  });
  document.addEventListener('mousedown', (e) => {
    if (open && open.panel.contains(e.target) && e.target !== open.input) e.preventDefault(); // keep the typing where it is
  });
  document.addEventListener('mousemove', (e) => {
    const li = open && e.target.closest?.('.fl-dd__opt');
    if (!li || !open.panel.contains(li)) return;
    const item = open.shown.find((i) => i.index === Number(li.dataset.index));
    if (item && !item.disabled && item !== open.active) setActive(item);
  });
  document.addEventListener('click', (e) => {
    if (!open) return;
    // The sheet's backdrop closes on click, not on touch-down: otherwise the tap would land on the page under it.
    if (e.target === open.backdrop || e.target.closest('.fl-dd__close')) { close(true); return; }
    const li = e.target.closest('.fl-dd__opt');
    if (li && open.panel.contains(li)) pick(Number(li.dataset.index));
  });

  /* ---------- Closing ---------- */
  document.addEventListener('pointerdown', (e) => {
    if (open && !open.panel.contains(e.target) && e.target !== open.select && e.target !== open.backdrop) close(false);
  }, true);
  window.addEventListener('scroll', (e) => { if (open && !open.panel.contains(e.target)) place(); }, { capture: true, passive: true });
  window.addEventListener('resize', () => { if (open && (window.innerWidth < NARROW) !== open.sheet) close(false); else place(); });
  window.visualViewport?.addEventListener('resize', place);
  document.addEventListener('focusin', (e) => {
    if (open && !open.panel.contains(e.target) && e.target !== open.select) close(false);
  });
  finePointer.addEventListener?.('change', () => close(false));
})();
