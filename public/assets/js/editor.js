/* Text editor for long text: <textarea data-editor> gets a toolbar for bold, italic, underline, headings, lists and quotes.
   The textarea stays in the form, hidden, and always holds the text as simple HTML, so forms send it as before.
   The server cleans it again (App\Support\RichText); this file only keeps it tidy and blocks pasted junk.
   Text areas added later (in dialogs) are picked up by themselves. FL.text(textarea) gives the words without formatting. */
(function () {
  if (!document.execCommand) return;
  const BLOCK = { P: 'p', DIV: 'p', H1: 'h3', H2: 'h3', H3: 'h3', H4: 'h4', H5: 'h4', H6: 'h4', BLOCKQUOTE: 'blockquote', PRE: 'p' };
  const INLINE = { STRONG: 'strong', B: 'strong', EM: 'em', I: 'em', U: 'u' };
  const DROP = new Set(['SCRIPT', 'STYLE', 'TEMPLATE', 'NOSCRIPT', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH', 'HEAD', 'TITLE', 'META', 'LINK',
    'IMG', 'PICTURE', 'VIDEO', 'AUDIO', 'CANVAS', 'INPUT', 'BUTTON', 'SELECT', 'TEXTAREA', 'FORM', 'IFRAME']);
  const LISTS = new Set(['UL', 'OL']);
  const esc = (s) => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const bare = (html) => html.replace(/<[^>]*>/g, '').trim();
  const trimBreaks = (html) => html.replace(/^(\s|<br>)+|(\s|<br>)+$/g, '');

  /* ---------- Clean HTML: the same rules as RichText::clean on the server ---------- */
  const inline = (node) => {
    if (node.nodeType === 3) return esc(node.nodeValue.replace(/[\u00a0\s]+/g, ' '));
    if (node.nodeType !== 1 || DROP.has(node.nodeName)) return '';
    if (node.nodeName === 'BR') return '<br>';
    const inner = [...node.childNodes].map(inline).join('');
    const to = INLINE[node.nodeName];
    if (to) return bare(inner) ? `<${to}>${inner}</${to}>` : inner;
    if (BLOCK[node.nodeName] || node.nodeName === 'LI') return inner ? `${inner}<br>` : '';
    return inner;
  };
  const hasBlock = (node) => [...node.children].some(c => BLOCK[c.nodeName] || LISTS.has(c.nodeName) || c.nodeName === 'LI');
  const list = (node) => {
    const tag = node.nodeName === 'OL' ? 'ol' : 'ul';
    let items = '';
    [...node.childNodes].forEach((li) => {
      if (li.nodeType !== 1) { if (li.textContent.trim()) items += `<li>${esc(li.textContent.trim())}</li>`; return; }
      if (DROP.has(li.nodeName)) return;
      if (LISTS.has(li.nodeName)) { items += list(li); return; }
      let text = '', nested = '';
      [...li.childNodes].forEach((c) => {
        if (c.nodeType === 1 && DROP.has(c.nodeName)) return;
        if (c.nodeType === 1 && LISTS.has(c.nodeName)) nested += list(c);
        else if (c.nodeType === 1 && BLOCK[c.nodeName]) text += (text ? '<br>' : '') + trimBreaks(inline(c));
        else text += inline(c);
      });
      text = trimBreaks(text);
      if (text || nested) items += `<li>${text}${nested}</li>`;
    });
    return items ? `<${tag}>${items}</${tag}>` : '';
  };
  const blocks = (parent, inQuote = false) => {
    let out = '', line = '';
    const flush = () => { if (bare(line.replace(/<br>/g, ''))) out += `<p>${trimBreaks(line)}</p>`; line = ''; };
    [...parent.childNodes].forEach((node) => {
      const name = node.nodeType === 1 ? node.nodeName : null;
      if (name && DROP.has(name)) return;
      if (name && BLOCK[name]) {
        flush();
        const to = BLOCK[name];
        if (to === 'blockquote' && !inQuote) { const inner = blocks(node, true); if (inner) out += `<blockquote>${inner}</blockquote>`; }
        else if (hasBlock(node)) out += blocks(node, inQuote);
        else { const inner = trimBreaks(inline(node)); out += to === 'blockquote' ? `<p>${inner}</p>` : `<${to}>${inner}</${to}>`; }
      } else if (name && LISTS.has(name)) { flush(); out += list(node); }
      else if (name === 'LI') { flush(); const ul = document.createElement('ul'); ul.append(node.cloneNode(true)); out += list(ul); }
      else line += inline(node);
    });
    flush();
    return out;
  };
  const tidy = (html) => html.replace(/^(<p>(\s|<br>)*<\/p>)+|(<p>(\s|<br>)*<\/p>)+$/g, '').replace(/(<p>(\s|<br>)*<\/p>)+/g, '<p><br></p>');
  const parse = (html) => new DOMParser().parseFromString(`<body>${html}</body>`, 'text/html').body; // inert: nothing runs or loads
  const fromPlain = (text) => text.replace(/\r\n?/g, '\n').split(/\n\s*\n/).map(p => p.trim()).filter(Boolean)
    .map(p => `<p>${esc(p).replace(/[ \t]*\n[ \t]*/g, '<br>')}</p>`).join('');
  const clean = (html) => tidy(blocks(parse(html)));
  const toHtml = (value) => { const v = String(value || '').trim(); return !v ? '' : v[0] === '<' ? clean(v) : fromPlain(v); };
  const words = (area) => area.innerText.replace(/\s+/g, ' ').trim();

  /* ---------- One editor ---------- */
  const BUTTONS = [
    ['bold', 'bi-type-bold', 'Bold (Ctrl+B)'], ['italic', 'bi-type-italic', 'Italic (Ctrl+I)'], ['underline', 'bi-type-underline', 'Underline (Ctrl+U)'], null,
    ['h3', 'bi-type-h2', 'Heading'], ['h4', 'bi-type-h3', 'Small heading'], null,
    ['insertUnorderedList', 'bi-list-ul', 'Bulleted list'], ['insertOrderedList', 'bi-list-ol', 'Numbered list'], ['blockquote', 'bi-quote', 'Quote'],
  ];
  const enhance = (textarea) => {
    if (textarea.dataset.editorReady) return;
    textarea.dataset.editorReady = '1';
    const max = Number(textarea.getAttribute('maxlength')) || 0;
    const label = textarea.id ? document.querySelector(`label[for="${CSS.escape(textarea.id)}"]`) : null;
    const box = document.createElement('div');
    box.className = 'rte';
    box.innerHTML = `<div class="rte__bar" role="toolbar" aria-label="Formatting">${BUTTONS.map(b => b ? `<button type="button" class="rte__btn" data-cmd="${b[0]}" title="${b[2]}" aria-label="${b[2]}" aria-pressed="false" tabindex="-1"><i class="bi ${b[1]}"></i></button>` : '<span class="rte__sep" aria-hidden="true"></span>').join('')}</div>
      <div class="rte__area" contenteditable="true" role="textbox" aria-multiline="true" spellcheck="true"></div>
      ${max ? '<div class="rte__foot"><span class="rte__count" aria-live="polite"></span></div>' : ''}`;
    const area = box.querySelector('.rte__area'), bar = box.querySelector('.rte__bar'), count = box.querySelector('.rte__count');
    if (label) { if (!label.id) label.id = `${textarea.id}Label`; area.setAttribute('aria-labelledby', label.id); }
    else if (textarea.getAttribute('aria-label')) area.setAttribute('aria-label', textarea.getAttribute('aria-label'));
    if (textarea.placeholder) area.dataset.placeholder = textarea.placeholder;
    area.style.minHeight = `${Math.max(3, Number(textarea.getAttribute('rows')) || 4) * 1.7 + 1.5}em`;
    area.innerHTML = toHtml(textarea.value) || '<p><br></p>';
    const required = textarea.required;
    textarea.required = false; // a hidden field cannot be focused, so the browser could not show its own message
    textarea.hidden = true;
    textarea.after(box);
    textarea.editor = area;

    const sync = (fire = true) => {
      const text = words(area);
      textarea.value = text ? clean(area.innerHTML) : '';
      area.classList.toggle('is-empty', !text && !area.querySelector('li'));
      if (count) {
        count.textContent = `${text.length.toLocaleString()} / ${max.toLocaleString()}`;
        count.classList.toggle('text-danger', text.length > max);
      }
      if (fire) textarea.dispatchEvent(new Event('input', { bubbles: true }));
    };
    const state = () => {
      const block = String(document.queryCommandValue('formatBlock') || '').toLowerCase().replace(/[<>]/g, '');
      bar.querySelectorAll('[data-cmd]').forEach((b) => {
        const cmd = b.dataset.cmd;
        let on = false;
        try { on = ['h3', 'h4', 'blockquote'].includes(cmd) ? block === cmd : document.queryCommandState(cmd); } catch (e) { on = false; }
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
    };
    // Where the caret was, so a tap on the toolbar (which can take the focus on phones) does not lose it
    let saved = null;
    document.addEventListener('selectionchange', () => {
      const s = getSelection();
      if (s.rangeCount && area.contains(s.anchorNode)) saved = s.getRangeAt(0).cloneRange();
    });
    const place = (points) => {
      if (!points.every(p => area.contains(p[0]))) return;
      try {
        const r = document.createRange(); r.setStart(...points[0]); r.setEnd(...points[1]);
        const s = getSelection(); s.removeAllRanges(); s.addRange(r);
      } catch (e) { /* the text moved; the browser's caret stays */ }
    };
    const points = () => { const s = getSelection(); if (!s.rangeCount) return null; const r = s.getRangeAt(0); return [[r.startContainer, r.startOffset], [r.endContainer, r.endOffset]]; };
    // The same caret counted in letters from the top, for when the browser rebuilt the line's text
    const letters = () => {
      const s = getSelection(); if (!s.rangeCount) return null;
      const r = s.getRangeAt(0);
      if (r.startContainer.nodeType !== 3 || !area.contains(r.startContainer)) return null; // an empty line: the browser's caret is right
      const pre = document.createRange(); pre.selectNodeContents(area); pre.setEnd(r.startContainer, r.startOffset);
      return { at: pre.toString().length, len: r.toString().length, edge: r.startOffset === 0 };
    };
    const toLetters = (p) => {
      const walk = document.createTreeWalker(area, NodeFilter.SHOW_TEXT);
      let pos = 0, n, start = null;
      while ((n = walk.nextNode())) {
        const len = n.nodeValue.length;
        if (!start && (p.edge ? p.at < pos + len : p.at <= pos + len)) start = [n, p.at - pos];
        if (start && p.at + p.len <= pos + len) { place([start, [n, p.at + p.len - pos]]); return; }
        pos += len;
      }
    };
    // Browsers put a new list inside the paragraph it came from (<p><ul>…</ul></p>): take it out, keeping the caret
    const unnest = () => {
      const nested = area.querySelectorAll(':is(p, h3, h4) > :is(ul, ol)');
      if (!nested.length) return;
      const keep = points();
      nested.forEach((list) => {
        const block = list.parentNode, tail = [];
        for (let n = list.nextSibling; n; n = n.nextSibling) tail.push(n);
        block.after(list);
        if (tail.length) { const rest = block.cloneNode(false); rest.append(...tail); list.after(rest); if (!rest.textContent.trim()) rest.remove(); }
        if (!block.textContent.trim()) block.remove();
      });
      if (keep) place(keep);
    };
    const run = (cmd) => {
      if (document.activeElement !== area) {
        area.focus();
        if (saved) { const s = getSelection(); s.removeAllRanges(); s.addRange(saved); }
      }
      const isBlock = !['bold', 'italic', 'underline'].includes(cmd);
      const before = isBlock ? points() : null, count = isBlock ? letters() : null;
      document.execCommand('styleWithCSS', false, false);
      if (['h3', 'h4', 'blockquote'].includes(cmd)) {
        const block = String(document.queryCommandValue('formatBlock') || '').toLowerCase().replace(/[<>]/g, '');
        document.execCommand('formatBlock', false, block === cmd ? '<p>' : `<${cmd}>`);
      } else document.execCommand(cmd, false, null);
      if (isBlock) { // lines changed, words did not: the caret stays where it was
        unnest();
        if (before && before.every(p => area.contains(p[0]))) place(before); else if (count) toLetters(count);
      }
      sync(); state();
    };

    bar.addEventListener('mousedown', (e) => { if (e.target.closest('[data-cmd]')) e.preventDefault(); }); // keep the selection
    bar.addEventListener('click', (e) => { const b = e.target.closest('[data-cmd]'); if (b) run(b.dataset.cmd); });
    area.addEventListener('focus', () => { document.execCommand('defaultParagraphSeparator', false, 'p'); box.classList.add('is-focus'); });
    area.addEventListener('blur', () => { box.classList.remove('is-focus'); sync(false); });
    area.addEventListener('input', () => {
      if (!area.firstElementChild && area.textContent.trim()) document.execCommand('formatBlock', false, '<p>'); // first line typed into an empty box
      unnest();
      sync();
    });
    area.addEventListener('keyup', state);
    area.addEventListener('mouseup', state);
    area.addEventListener('paste', (e) => {
      e.preventDefault();
      const html = e.clipboardData.getData('text/html'), text = e.clipboardData.getData('text/plain');
      const out = html ? clean(html) : fromPlain(text);
      if (out) document.execCommand('insertHTML', false, out);
      sync();
    });
    area.addEventListener('drop', (e) => { if (e.dataTransfer?.files?.length) e.preventDefault(); });
    label?.addEventListener('click', (e) => { e.preventDefault(); area.focus(); });

    const form = textarea.form;
    form?.addEventListener('submit', (e) => {
      sync(false);
      if (required && !textarea.value) {
        e.preventDefault();
        e.stopImmediatePropagation();
        area.focus();
        FL.toast?.(`Please fill in ${label ? label.textContent.replace('*', '').trim().toLowerCase() : 'this field'}.`, 'error');
      }
    }, true);
    form?.addEventListener('reset', () => setTimeout(() => { area.innerHTML = toHtml(textarea.defaultValue) || '<p><br></p>'; sync(false); }));
    sync(false);
  };

  window.FL = window.FL || {};
  /** The words of a text area, without the editor's formatting. */
  FL.text = (textarea) => (textarea?.editor ? words(textarea.editor) : String(textarea?.value || '').trim());
  /** Puts new text in an editor, e.g. when a script fills a form. */
  FL.setText = (textarea, value) => {
    textarea.value = value;
    if (textarea.editor) { textarea.editor.innerHTML = toHtml(value) || '<p><br></p>'; textarea.editor.dispatchEvent(new Event('input')); }
  };

  const scan = (root) => root.querySelectorAll?.('textarea[data-editor]').forEach(enhance);
  scan(document);
  new MutationObserver(records => records.forEach(r => r.addedNodes.forEach((n) => {
    if (n.nodeType !== 1) return;
    if (n.matches('textarea[data-editor]')) enhance(n); else scan(n);
  }))).observe(document.body, { childList: true, subtree: true });
})();
