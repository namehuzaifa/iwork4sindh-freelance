/* Messages page: draws the chat, sends messages and fetches new ones.
   With Pusher keys the page is told at once when a message arrives; without them it checks every few seconds. */
(() => {
  const C = window.CHAT;
  if (!C) return;
  const $ = (id) => document.getElementById(id);
  const box = $('msgs'), form = $('compose'), input = $('msgIn'), fileIn = $('msgFile'), chip = $('msgFileName');
  const sendBtn = form.querySelector('[type=submit]');
  const otherAvatar = $('otherAvatar').innerHTML.trim();
  const seen = new Set();
  let last = 0, lastDay = null;

  /* ---------- Drawing ---------- */
  const fileHtml = (f) => `<a class="fl-msg__file" href="${FL.esc(f.url)}" target="_blank" rel="noopener"><i class="bi ${FL.esc(f.icon)}"></i><span>${FL.esc(f.name)} <small>· ${FL.esc(f.size)}</small></span></a>`;
  const html = (m) => m.kind === 'note'
    ? `<div class="fl-system"><i class="bi bi-flag-fill"></i><span>${FL.esc(m.body)}</span></div>`
    : `<div class="fl-msg ${m.kind === 'me' ? 'fl-msg--me' : ''}">${m.kind === 'me' ? '' : otherAvatar}<div class="fl-msg__bubble">${m.body ? `<div class="fl-msg__text">${FL.esc(m.body)}</div>` : ''}${m.file ? fileHtml(m.file) : ''}<time>${FL.esc(m.time)}</time></div></div>`;

  const add = (messages, toBottom = false) => {
    const nearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 150;
    let out = '';
    messages.forEach((m) => {
      if (seen.has(m.id)) return;
      seen.add(m.id);
      if (m.day !== lastDay) { out += `<span class="fl-day">${FL.esc(m.day)}</span>`; lastDay = m.day; }
      out += html(m);
    });
    if (!out) return;
    box.insertAdjacentHTML('beforeend', out);
    if (toBottom || nearBottom) box.scrollTop = box.scrollHeight;
  };

  /* The conversation list: new snippets, times, unread dots and order. */
  const nav = $('convs'), none = $('convNone'), search = $('convSearch');
  const filter = () => {
    const q = search.value.trim().toLowerCase();
    let shown = 0;
    nav.querySelectorAll('.fl-conv').forEach((a) => {
      const match = !q || a.textContent.toLowerCase().includes(q);
      a.hidden = !match;
      shown += match ? 1 : 0;
    });
    none.hidden = shown > 0;
  };
  const drawList = (items) => {
    let unreadTotal = 0;
    items.forEach((item) => {
      const a = nav.querySelector(`.fl-conv[data-id="${item.id}"]`);
      const unread = item.id === C.id && visible() ? 0 : item.unread;
      unreadTotal += unread;
      if (!a) return; // a conversation that started after this page opened shows on the next visit
      a.querySelector('[data-time]').textContent = item.time;
      a.querySelector('[data-snippet]').textContent = item.snippet;
      a.classList.toggle('is-unread', unread > 0);
      const dot = a.querySelector('.fl-conv__unread');
      if (unread && !dot) a.insertAdjacentHTML('beforeend', `<span class="fl-conv__unread"><span class="sr-only">${unread} unread</span></span>`);
      else if (unread) dot.firstElementChild.textContent = `${unread} unread`;
      else if (dot) dot.remove();
      nav.insertBefore(a, none); // moving each one to the end puts them in the server's order
    });
    document.querySelectorAll('[data-msg-count]').forEach((badge) => {
      badge.textContent = unreadTotal > 99 ? '99+' : unreadTotal;
      badge.hidden = unreadTotal === 0;
    });
    filter();
  };
  search.addEventListener('input', filter);

  /* ---------- Fetching new messages ---------- */
  // On a phone the list and the chat are separate screens: messages count as read only while the chat is on screen.
  const visible = () => box.offsetParent !== null;
  let busy = false, again = false;
  const check = async () => {
    if (busy) { again = true; return; }
    busy = true;
    try {
      const url = `${C.updates}?after=${last}${visible() ? '' : '&read=0'}`;
      const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      if (response.ok) {
        const json = await response.json();
        add(json.messages);
        json.messages.forEach((m) => { last = Math.max(last, m.id); });
        drawList(json.list);
      }
    } catch (e) {
      // offline for a moment: the next check catches up
    } finally {
      busy = false;
      if (again) { again = false; check(); }
    }
  };

  let timer;
  const schedule = () => {
    clearTimeout(timer);
    timer = setTimeout(async () => { if (!document.hidden) await check(); schedule(); }, C.pusher ? 30000 : 5000);
  };
  document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });

  if (C.pusher && window.Pusher) {
    try {
      const pusher = new Pusher(C.pusher.key, {
        cluster: C.pusher.cluster,
        channelAuthorization: { endpoint: C.auth, transport: 'ajax', headers: { 'X-CSRF-TOKEN': APP.csrf } },
      });
      pusher.subscribe(`private-user.${C.me}`).bind('message', () => check());
    } catch (e) {
      C.pusher = null; // fall back to checking every few seconds
    }
  }

  /* ---------- Writing ---------- */
  const autosize = () => { input.style.height = 'auto'; input.style.height = `${Math.min(input.scrollHeight, 140)}px`; };
  input.addEventListener('input', autosize);
  input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); }
  });

  const clearFile = () => { if (fileIn) fileIn.value = ''; chip.hidden = true; chip.innerHTML = ''; };
  fileIn?.addEventListener('change', () => {
    const file = fileIn.files[0];
    if (!file) return clearFile();
    if (file.size > APP.limits.files_mb * 1024 * 1024) {
      clearFile();
      return FL.toast(`A file can be up to ${APP.limits.files_mb} MB.`, 'error');
    }
    chip.innerHTML = `<i class="bi bi-paperclip"></i><span>${FL.esc(file.name)}</span><button type="button" aria-label="Remove ${FL.esc(file.name)}"><i class="bi bi-x-lg"></i></button>`;
    chip.hidden = false;
    input.focus();
  });
  chip.addEventListener('click', (e) => { if (e.target.closest('button')) { clearFile(); input.focus(); } });

  let sending = false;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = input.value.trim();
    const file = fileIn?.files[0];
    if (sending || (!body && !file)) { input.focus(); return; }
    const data = new FormData();
    if (body) data.append('body', body);
    if (file) data.append('file', file);
    sending = true;
    sendBtn.disabled = true;
    try {
      const json = await FL.request('POST', C.store, data);
      input.value = '';
      autosize();
      clearFile();
      // Fetch rather than add, so a message the other person sent a moment earlier comes first
      await check();
      add([json.message], true);
      box.scrollTop = box.scrollHeight;
    } catch (error) {
      FL.toast(error.message, 'error');
    } finally {
      sending = false;
      sendBtn.disabled = false;
      input.focus();
    }
  });

  /* ---------- Start ---------- */
  add(C.messages, true);
  C.messages.forEach((m) => { last = Math.max(last, m.id); });
  if (visible() && !C.read) check();
  schedule();
})();
